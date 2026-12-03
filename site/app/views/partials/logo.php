<?php
/**
 * Logoul oficial Radiant Consulting (marcă + text). $tone: 'negativ' (text ivoriu, pe fundal închis) | 'original'.
 * $class: clasă CSS (înălțimea se stabilește din CSS). Textul alternativ reproduce textul din logo.
 */
defined('RADIANT') || exit;
$tone = ($tone ?? 'negativ') === 'original' ? 'logo-radiant' : 'logo-radiant-negativ';
?>
<img class="logo <?= e($class ?? '') ?>" src="<?= e(asset('img/' . $tone . '.webp')) ?>" width="435" height="144" alt="Radiant Consulting">
