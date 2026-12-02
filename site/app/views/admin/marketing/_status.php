<?php defined('RADIANT') || exit;
use Radiant\Marketing\Campaigns;
$cls = ['draft' => '', 'scheduled' => 'chip--info', 'sending' => 'chip--gold', 'sent' => 'chip--ok', 'cancelled' => 'chip--err', 'paused' => 'chip--warn'][$status] ?? '';
?><span class="chip <?= e($cls) ?>"><?= e(Campaigns::STATUSES[$status] ?? $status) ?></span>
