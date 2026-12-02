<?php
declare(strict_types=1);

namespace Radiant\Mail;

use RuntimeException;

/**
 * Client SMTP minimal, fără dependențe: SSL implicit (465), STARTTLS (587) sau necriptat,
 * AUTH LOGIN/PLAIN, mesaje multipart/alternative UTF-8.
 */
final class Smtp
{
    /** @var resource|null */
    private $sock = null;
    private array $log = [];

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $encryption, // ssl | tls | none
        private readonly string $user = '',
        private readonly string $pass = '',
        private readonly int $timeout = 15,
        private readonly bool $verifyPeer = true,
    ) {
    }

    /**
     * @return array{message_id: string, response: string}
     */
    public function send(string $fromEmail, string $fromName, string $toEmail, string $toName, string $subject,
                         string $html, string $text, array $headers = []): array
    {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresă de e-mail invalidă.');
        }
        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $messageId = bin2hex(random_bytes(12)) . '@' . $domain;
        $data = self::buildMessage($fromEmail, $fromName, $toEmail, $toName, $subject, $html, $text, $headers, $messageId);
        try {
            $this->connect();
            $this->cmd('MAIL FROM:<' . $fromEmail . '>', [250]);
            $this->cmd('RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->cmd('DATA', [354]);
            $resp = $this->cmd(self::dotStuff($data) . "\r\n.", [250]);
            $this->cmd('QUIT', [221], false);
            return ['message_id' => $messageId, 'response' => mb_substr($resp, 0, 250)];
        } finally {
            $this->close();
        }
    }

    public function connect(): void
    {
        $ctx = stream_context_create(['ssl' => [
            'verify_peer' => $this->verifyPeer, 'verify_peer_name' => $this->verifyPeer,
            'allow_self_signed' => !$this->verifyPeer, 'SNI_enabled' => true, 'peer_name' => $this->host,
        ]]);
        $remote = ($this->encryption === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;
        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client($remote, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$sock) {
            throw new RuntimeException('Conexiunea SMTP a eșuat: ' . ($errstr ?: 'server indisponibil') . " ($errno)");
        }
        stream_set_timeout($sock, $this->timeout);
        $this->sock = $sock;
        $this->expect([220]);
        $ehloHost = preg_replace('~[^a-z0-9.-]~i', '', (string) ($_SERVER['SERVER_NAME'] ?? gethostname() ?: 'localhost')) ?: 'localhost';
        $ehlo = $this->cmd('EHLO ' . $ehloHost, [250]);
        if ($this->encryption === 'tls') {
            if (stripos($ehlo, 'STARTTLS') === false) {
                throw new RuntimeException('Serverul SMTP nu oferă STARTTLS.');
            }
            $this->cmd('STARTTLS', [220]);
            $crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0);
            if (!@stream_socket_enable_crypto($this->sock, true, $crypto)) {
                throw new RuntimeException('Negocierea TLS a eșuat.');
            }
            $ehlo = $this->cmd('EHLO ' . $ehloHost, [250]);
        }
        if ($this->user !== '') {
            if (stripos($ehlo, 'AUTH') === false) {
                throw new RuntimeException('Serverul SMTP nu acceptă autentificare pe această conexiune.');
            }
            if (preg_match('~AUTH[ =][^\r\n]*PLAIN~i', $ehlo)) {
                $this->cmd('AUTH PLAIN ' . base64_encode("\0" . $this->user . "\0" . $this->pass), [235], true, 'AUTH PLAIN ***');
            } else {
                $this->cmd('AUTH LOGIN', [334]);
                $this->cmd(base64_encode($this->user), [334], true, '***');
                $this->cmd(base64_encode($this->pass), [235], true, '***');
            }
        }
    }

    private function cmd(string $line, array $okCodes, bool $strict = true, ?string $logAs = null): string
    {
        if (!$this->sock) {
            throw new RuntimeException('Conexiune SMTP închisă.');
        }
        fwrite($this->sock, $line . "\r\n");
        $this->log[] = 'C: ' . ($logAs ?? (strlen($line) > 80 ? substr($line, 0, 20) . '…' : $line));
        return $this->expect($okCodes, $strict);
    }

    private function expect(array $okCodes, bool $strict = true): string
    {
        $resp = '';
        while (($l = fgets($this->sock, 1024)) !== false) {
            $resp .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') {
                break;
            }
        }
        $this->log[] = 'S: ' . trim($resp);
        $code = (int) substr($resp, 0, 3);
        if ($strict && !in_array($code, $okCodes, true)) {
            throw new RuntimeException('SMTP a răspuns: ' . mb_substr(trim($resp), 0, 200));
        }
        return trim($resp);
    }

    private function close(): void
    {
        if ($this->sock) {
            @fclose($this->sock);
            $this->sock = null;
        }
    }

    public function transcript(): array
    {
        return $this->log;
    }

    public static function encodeHeader(string $s): string
    {
        $s = str_replace(["\r", "\n"], '', $s);
        if (preg_match('~^[\x20-\x7E]*$~', $s)) {
            return $s;
        }
        return mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n");
    }

    public static function address(string $email, string $name): string
    {
        $email = str_replace(["\r", "\n", '<', '>'], '', $email);
        if ($name === '') {
            return $email;
        }
        $n = preg_match('~^[\x20-\x7E]*$~', $name) ? '"' . addcslashes(str_replace(["\r", "\n"], '', $name), '"\\') . '"' : self::encodeHeader($name);
        return $n . ' <' . $email . '>';
    }

    public static function buildMessage(string $fromEmail, string $fromName, string $toEmail, string $toName, string $subject,
                                        string $html, string $text, array $headers, string $messageId): string
    {
        $boundary = 'rac_' . bin2hex(random_bytes(12));
        $h = [
            'Date' => date('r'),
            'From' => self::address($fromEmail, $fromName),
            'To' => self::address($toEmail, $toName),
            'Subject' => self::encodeHeader($subject),
            'Message-ID' => '<' . $messageId . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"',
        ];
        foreach ($headers as $k => $v) {
            if (preg_match('~^[A-Za-z0-9-]+$~', (string) $k)) {
                $h[$k] = str_replace(["\r", "\n"], '', (string) $v);
            }
        }
        $out = '';
        foreach ($h as $k => $v) {
            $out .= $k . ': ' . $v . "\r\n";
        }
        $out .= "\r\n--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text), 76, "\r\n")
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . "--$boundary--\r\n";
        return $out;
    }

    private static function dotStuff(string $data): string
    {
        $data = preg_replace("~(?<!\r)\n~", "\r\n", $data) ?? $data;
        return preg_replace('~^\.~m', '..', $data) ?? $data;
    }
}
