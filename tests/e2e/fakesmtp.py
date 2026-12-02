#!/usr/bin/env python3
"""Server SMTP minimal pentru teste (fără TLS, acceptă orice). Salvează mesajele în directorul dat.
python3 fakesmtp.py 2525 /path/to/outdir"""
import socketserver, sys, os, time

PORT = int(sys.argv[1]) if len(sys.argv) > 1 else 2525
OUT = sys.argv[2] if len(sys.argv) > 2 else '.'
os.makedirs(OUT, exist_ok=True)

class H(socketserver.StreamRequestHandler):
    def w(self, s):
        self.wfile.write((s + '\r\n').encode())
    def handle(self):
        self.w('220 fake ESMTP')
        rcpt = []
        while True:
            line = self.rfile.readline()
            if not line:
                return
            cmd = line.decode(errors='replace').strip()
            up = cmd.upper()
            if up.startswith('EHLO') or up.startswith('HELO'):
                self.w('250-fake'); self.w('250-AUTH PLAIN LOGIN'); self.w('250 8BITMIME')
            elif up.startswith('AUTH PLAIN'):
                self.w('235 ok')
            elif up.startswith('MAIL FROM'):
                rcpt = []; self.w('250 ok')
            elif up.startswith('RCPT TO'):
                rcpt.append(cmd[8:]); self.w('250 ok')
            elif up == 'DATA':
                self.w('354 go')
                data = []
                while True:
                    l = self.rfile.readline()
                    if not l or l in (b'.\r\n', b'.\n'):
                        break
                    data.append(l)
                fn = os.path.join(OUT, '%d-%s.eml' % (time.time() * 1000, len(os.listdir(OUT))))
                with open(fn, 'wb') as f:
                    f.write(b''.join(data))
                self.w('250 2.0.0 queued as FAKE%d' % len(os.listdir(OUT)))
            elif up == 'QUIT':
                self.w('221 bye'); return
            elif up == 'RSET' or up == 'NOOP':
                self.w('250 ok')
            else:
                self.w('502 not implemented')

class S(socketserver.ThreadingMixIn, socketserver.TCPServer):
    allow_reuse_address = True
    daemon_threads = True

S(('127.0.0.1', PORT), H).serve_forever()
