<?php defined('RADIANT') || exit;
/** Funcții de afișare comune pentru ecranele CRM (incluse cu include, nu ca partial). */
use Radiant\Controllers\Admin\CrmController;
use Radiant\Crm\Contacts;
$crmStageChip = static function (?string $name, ?string $kind): string {
    if ($name === null || $name === '') {
        return '<span class="chip chip--plain">fără etapă</span>';
    }
    $cls = ['open' => 'chip--info', 'won' => 'chip--ok', 'closed' => ''][$kind ?? 'open'] ?? '';
    return '<span class="chip ' . $cls . '">' . e($name) . '</span>';
};
$crmMarketingChip = static function (string $status): string {
    $cls = ['subscribed' => 'chip--ok', 'pending' => 'chip--warn', 'unsubscribed' => 'chip--err', 'none' => 'chip--plain'][$status] ?? '';
    return '<span class="chip ' . $cls . '">' . e(CrmController::MARKETING[$status] ?? $status) . '</span>';
};
$crmRequestChip = static function (string $status): string {
    $cls = ['new' => 'chip--gold', 'in_progress' => 'chip--info', 'handled' => 'chip--ok', 'spam' => 'chip--plain'][$status] ?? '';
    return '<span class="chip ' . $cls . '">' . e(Contacts::REQUEST_STATUSES[$status] ?? $status) . '</span>';
};
$crmDue = static function (?string $due, string $today): string {
    if (!$due) {
        return '';
    }
    $cls = $due < $today ? 'chip--err' : ($due === $today ? 'chip--warn' : '');
    $label = $due < $today ? 'întârziat · ' . fmt_date($due) : ($due === $today ? 'azi' : fmt_date($due));
    return '<span class="chip ' . $cls . '">' . e($label) . '</span>';
};
$crmWho = static fn(array $c): string => trim((string) $c['name']) !== '' ? (string) $c['name'] : ((string) ($c['email'] ?? '') !== '' ? (string) $c['email'] : 'Fără nume');
