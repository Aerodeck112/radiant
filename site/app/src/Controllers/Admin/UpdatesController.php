<?php
declare(strict_types=1);

namespace Radiant\Controllers\Admin;

use Radiant\Http\Response;
use Radiant\Security\Session;
use Radiant\Update\Package;
use Radiant\Update\Updater;
use Throwable;

/**
 * Actualizări semnate: încărcare → verificare → confirmare → aplicare cu backup și restaurare automată.
 * Doar administratorii (permisiunea „updates”).
 */
final class UpdatesController extends AdminController
{
    private function updater(): Updater
    {
        return new Updater($this->app);
    }

    public function index(): Response
    {
        $u = $this->guard('updates');
        $up = $this->updater();
        if ($this->req->isPost()) {
            $action = $this->in('action', 20);
            if ($action === 'keep') {
                $keep = max(1, min(20, $this->req->int('keep_backups', 3)));
                $this->app->settings()->merge('updates', ['keep_backups' => $keep]);
                $this->audit('updates.settings', 'settings', 'updates', ['keep_backups' => $keep]);
                return $this->back('/admin/actualizari', 'Se vor păstra ultimele ' . $keep . ' backupuri.');
            }
            return $this->upload($up);
        }
        $pending = Session::get('upd_pending');
        if (is_array($pending) && !$up->incomingPath((string) ($pending['token'] ?? ''))) {
            Session::forget('upd_pending');
            $pending = null;
        }
        $result = Session::get('upd_result');
        Session::forget('upd_result');
        $history = $this->app->db()->all('SELECT h.*, u.name user_name FROM {p}update_history h LEFT JOIN {p}users u ON u.id = h.user_id
            ORDER BY h.id DESC LIMIT 20');
        $notes = is_file(RADIANT_APP . '/release-notes.php') ? (array) (static fn() => require RADIANT_APP . '/release-notes.php')() : [];
        return $this->view('admin/updates/index', [
            'version' => $up->currentVersion(), 'pending' => is_array($pending) ? $pending : null, 'result' => is_array($result) ? $result : null,
            'history' => $history, 'backups' => $up->backups(), 'keep' => $up->keepBackups(),
            'limits' => $this->limits(), 'recoveryCode' => Updater::recoveryCode($this->app->storage),
            'storage' => $this->app->storage, 'maintenance' => $this->app->isMaintenance(), 'notes' => $notes,
            'keyOk' => $this->keyOk(),
        ], 'Actualizări', 'updates', ['scripts' => ['admin-updates.js']]);
    }

    private function upload(Updater $up): Response
    {
        $f = $_FILES['package'] ?? null;
        $err = is_array($f) ? (int) $f['error'] : UPLOAD_ERR_NO_FILE;
        if ($err !== UPLOAD_ERR_OK) {
            $msg = match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Arhiva depășește limita de încărcare a serverului (' . $this->limits()['effective'] . '). Mărește upload_max_filesize și post_max_size din cPanel → MultiPHP INI Editor.',
                UPLOAD_ERR_NO_FILE => 'Alege fișierul ZIP primit de la dezvoltator.',
                default => 'Încărcarea a eșuat (cod ' . $err . '). Încearcă din nou.',
            };
            return $this->back('/admin/actualizari', $msg, 'err');
        }
        if (!preg_match('~\.zip$~i', (string) $f['name'])) {
            return $this->back('/admin/actualizari', 'Pachetul trebuie să fie o arhivă .zip.', 'err');
        }
        $old = Session::get('upd_pending');
        if (is_array($old)) {
            $up->discard((string) ($old['token'] ?? ''));
        }
        try {
            $res = $up->receive((string) $f['tmp_name']);
        } catch (Throwable $e) {
            Session::forget('upd_pending');
            $this->audit('update.rejected', 'update', null, ['file' => mb_substr((string) $f['name'], 0, 120), 'reason' => $e->getMessage()]);
            return $this->back('/admin/actualizari', 'Pachet respins: ' . $e->getMessage(), 'err');
        }
        Session::set('upd_pending', $res + ['file' => mb_substr((string) $f['name'], 0, 120)]);
        $this->audit('update.verified', 'update', $res['summary']['version'], ['sha256' => $res['summary']['sha256']]);
        return $this->back('/admin/actualizari#verificare', 'Pachetul a trecut verificarea. Citește detaliile și confirmă aplicarea.');
    }

    public function apply(): Response
    {
        $u = $this->guard('updates');
        $up = $this->updater();
        $pending = Session::get('upd_pending');
        $token = $this->in('token', 40);
        if (!is_array($pending) || !hash_equals((string) ($pending['token'] ?? ''), $token) || !($zip = $up->incomingPath($token))) {
            return $this->back('/admin/actualizari', 'Pachetul nu mai este disponibil. Încarcă-l din nou.', 'err');
        }
        if (!$this->req->bool('confirm_backup')) {
            return $this->back('/admin/actualizari#verificare', 'Bifează confirmarea înainte de a aplica actualizarea.', 'err');
        }
        Session::forget('upd_pending');
        session_write_close(); // nu bloca alte cereri ale aceluiași utilizator în timpul actualizării
        $res = $up->apply($zip, (int) $u['id']);
        $up->discard($token);
        \Radiant\Security\Session::start();
        $this->audit($res['ok'] ? 'update.applied' : 'update.failed', 'update', $res['to'], ['from' => $res['from'], 'message' => mb_substr($res['message'], 0, 300)]);
        Session::set('upd_result', $res);
        return $this->back('/admin/actualizari#rezultat', $res['message'], $res['ok'] ? 'ok' : 'err');
    }

    public function discard(): Response
    {
        $this->guard('updates');
        $pending = Session::get('upd_pending');
        if (is_array($pending)) {
            $this->updater()->discard((string) ($pending['token'] ?? ''));
        }
        Session::forget('upd_pending');
        return $this->back('/admin/actualizari', 'Pachetul a fost eliminat.', 'info');
    }

    public function restore(): Response
    {
        $u = $this->guard('updates');
        $name = $this->in('backup', 120);
        $withDb = $this->req->bool('with_db');
        try {
            $res = $this->updater()->restoreBackup($name, $withDb, (int) $u['id']);
        } catch (Throwable $e) {
            return $this->back('/admin/actualizari', 'Restaurarea a eșuat: ' . $e->getMessage(), 'err');
        }
        $this->audit('update.restored', 'update', $name, ['with_db' => $withDb]);
        Session::set('upd_result', ['ok' => true, 'message' => $res['message'], 'log' => $res['log'], 'restore' => true]);
        return $this->back('/admin/actualizari#rezultat', $res['message']);
    }

    private function limits(): array
    {
        $up = $this->bytes((string) ini_get('upload_max_filesize'));
        $post = $this->bytes((string) ini_get('post_max_size'));
        $eff = min(array_filter([$up, $post, Package::MAX_ZIP_BYTES]) ?: [Package::MAX_ZIP_BYTES]);
        return ['upload' => (string) ini_get('upload_max_filesize'), 'post' => (string) ini_get('post_max_size'),
            'bytes' => $eff, 'effective' => $this->human($eff)];
    }

    private function bytes(string $v): int
    {
        $v = trim($v);
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
    }

    private function human(int $b): string
    {
        return $b >= 1 << 20 ? fmt_num($b / (1 << 20), $b % (1 << 20) ? 1 : 0) . ' MB' : fmt_num($b / 1024, 0) . ' KB';
    }

    private function keyOk(): bool
    {
        try {
            Package::publicKey();
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
