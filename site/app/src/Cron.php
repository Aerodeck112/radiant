<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Mail\Mailer;
use Radiant\Marketing\Campaigns;

/**
 * Sarcini programate (cron cPanel la 5 minute):
 *  - campaniile programate devin mesaje în coadă;
 *  - coada se trimite în loturi, cu limită configurabilă;
 *  - curățenie și politici de retenție (o dată pe zi).
 * Protecție la execuții suprapuse: flock pe fișier + GET_LOCK în MySQL.
 */
final class Cron
{
    public static function run(string $trigger = 'cli'): string
    {
        $app = App::instance();
        $lockFile = $app->ensureDir('locks') . '/cron.lock';
        $fh = @fopen($lockFile, 'c');
        if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) {
            return 'Altă execuție cron rulează deja. Ieșire.';
        }
        $db = $app->db();
        $got = (int) $db->value('SELECT GET_LOCK(:n, 0)', ['n' => $db->prefix . 'cron']);
        if ($got !== 1) {
            flock($fh, LOCK_UN);
            return 'Altă execuție cron rulează deja (DB). Ieșire.';
        }
        $runId = $db->insert('cron_runs', ['started_at' => now_utc(), 'status' => 'running', 'summary' => $trigger]);
        $parts = [];
        $status = 'ok';
        try {
            if ($app->isMaintenance()) {
                $parts[] = 'mentenanță activă: trimiterile sunt amânate';
            } else {
                $n = Campaigns::dueAndEnqueue();
                if ($n) {
                    $parts[] = "campanii: $n mesaje puse în coadă";
                }
                $limit = max(1, min(1000, (int) $app->settings()->group('mail', 'batch_limit', 40)));
                $st = Mailer::processBatch($limit);
                $parts[] = sprintf('e-mail: %d trimise, %d reîncercări, %d eșuate, %d omise', $st['sent'], $st['retried'], $st['failed'], $st['skipped']);
                Campaigns::dueAndEnqueue();
            }
            $last = (string) $app->settings()->get('retention_last_run', '');
            if ($last === '' || strtotime($last . ' UTC') < time() - 86000) {
                $parts[] = Retention::run();
                $app->settings()->set('retention_last_run', now_utc());
            }
        } catch (\Throwable $e) {
            $status = 'error';
            $parts[] = 'eroare: ' . $e->getMessage();
            $app->log('cron', 'Eroare cron', ['err' => $e->getMessage()]);
        } finally {
            $db->update('cron_runs', ['finished_at' => now_utc(), 'status' => $status, 'summary' => mb_substr($trigger . ' · ' . implode('; ', $parts), 0, 500)],
                'id = :id', ['id' => $runId]);
            $db->value('SELECT RELEASE_LOCK(:n)', ['n' => $db->prefix . 'cron']);
            flock($fh, LOCK_UN);
            fclose($fh);
        }
        return implode("\n", $parts);
    }
}
