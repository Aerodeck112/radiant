<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Câmpuri de formular accesibile: etichetă, indiciu, eroare legată prin aria-describedby.
 * Textele (etichete, indicii, opțiuni, erori) trec prin t(): pe paginile în engleză apar traduse.
 */
final class Form
{
    private static function described(string $id, ?string $hint, ?string $err): string
    {
        $ids = [];
        if ($hint) {
            $ids[] = $id . '-hint';
        }
        if ($err) {
            $ids[] = $id . '-err';
        }
        return ($ids ? ' aria-describedby="' . implode(' ', $ids) . '"' : '') . ($err ? ' aria-invalid="true"' : '');
    }

    private static function tail(string $id, ?string $hint, ?string $err): string
    {
        return ($hint ? '<p class="hint" id="' . $id . '-hint">' . e(t($hint)) . '</p>' : '')
            . ($err ? '<p class="err" id="' . $id . '-err">' . e(t($err)) . '</p>' : '');
    }

    public static function input(string $name, string $label, array $values, array $errors, array $o = []): string
    {
        $id = $o['id'] ?? 'f-' . $name;
        $type = $o['type'] ?? 'text';
        $req = !empty($o['required']);
        $err = $errors[$name] ?? null;
        $hint = $o['hint'] ?? null;
        $attrs = '';
        foreach (['autocomplete', 'inputmode', 'placeholder', 'maxlength', 'min', 'max', 'step', 'pattern', 'lang'] as $a) {
            if (isset($o[$a])) {
                $attrs .= ' ' . $a . '="' . e($o[$a]) . '"';
            }
        }
        return '<div class="field"><label for="' . $id . '">' . e(t($label)) . ($req ? '' : ' <span class="muted">' . e(t('(opțional)')) . '</span>') . '</label>'
            . (($o['hint_before'] ?? false) ? self::tail($id, $hint, null) : '')
            . '<input id="' . $id . '" name="' . e($name) . '" type="' . e($type) . '" value="' . e($values[$name] ?? ($o['value'] ?? '')) . '"'
            . ($req ? ' required' : '') . $attrs . self::described($id, $hint, $err) . '>'
            . self::tail($id, ($o['hint_before'] ?? false) ? null : $hint, $err) . '</div>';
    }

    public static function textarea(string $name, string $label, array $values, array $errors, array $o = []): string
    {
        $id = $o['id'] ?? 'f-' . $name;
        $req = !empty($o['required']);
        $err = $errors[$name] ?? null;
        $hint = $o['hint'] ?? null;
        return '<div class="field"><label for="' . $id . '">' . e(t($label)) . ($req ? '' : ' <span class="muted">' . e(t('(opțional)')) . '</span>') . '</label>'
            . '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . (int) ($o['rows'] ?? 6) . '"' . ($req ? ' required' : '')
            . ' maxlength="' . (int) ($o['maxlength'] ?? 5000) . '"' . (isset($o['lang']) ? ' lang="' . e($o['lang']) . '"' : '') . self::described($id, $hint, $err) . '>' . e($values[$name] ?? '') . '</textarea>'
            . self::tail($id, $hint, $err) . '</div>';
    }

    public static function select(string $name, string $label, array $options, array $values, array $errors, array $o = []): string
    {
        $id = $o['id'] ?? 'f-' . $name;
        $req = !empty($o['required']);
        $err = $errors[$name] ?? null;
        $hint = $o['hint'] ?? null;
        $cur = (string) ($values[$name] ?? ($o['value'] ?? ''));
        $html = '<div class="field"><label for="' . $id . '">' . e(t($label)) . ($req ? '' : ' <span class="muted">' . e(t('(opțional)')) . '</span>') . '</label>'
            . '<select id="' . $id . '" name="' . e($name) . '"' . ($req ? ' required' : '') . self::described($id, $hint, $err) . '>';
        if (isset($o['empty'])) {
            $html .= '<option value="">' . e(t($o['empty'])) . '</option>';
        }
        foreach ($options as $v => $l) {
            $html .= '<option value="' . e($v) . '"' . ((string) $v === $cur ? ' selected' : '') . '>' . e(t((string) $l)) . '</option>';
        }
        return $html . '</select>' . self::tail($id, $hint, $err) . '</div>';
    }

    public static function check(string $name, string $label, bool $checked, array $errors = [], array $o = []): string
    {
        $id = $o['id'] ?? 'f-' . $name;
        $err = $errors[$name] ?? null;
        return '<div class="field"><label class="check" for="' . $id . '"><input type="checkbox" id="' . $id . '" name="' . e($name) . '" value="1"'
            . ($checked ? ' checked' : '') . self::described($id, null, $err) . '><span>' . e(t($label)) . '</span></label>'
            . self::tail($id, null, $err) . '</div>';
    }

    public static function radios(string $name, string $legend, array $options, string $current, array $errors = []): string
    {
        $err = $errors[$name] ?? null;
        $html = '<fieldset class="plain field"><legend>' . e(t($legend)) . '</legend><div class="radio-row">';
        foreach ($options as $v => $l) {
            $id = 'f-' . $name . '-' . preg_replace('~[^a-z0-9]~', '', (string) $v);
            $html .= '<label for="' . $id . '"><input type="radio" id="' . $id . '" name="' . e($name) . '" value="' . e($v) . '"'
                . ((string) $v === $current ? ' checked' : '') . '> ' . e(t((string) $l)) . '</label>';
        }
        return $html . '</div>' . ($err ? '<p class="err">' . e(t($err)) . '</p>' : '') . '</fieldset>';
    }

    /** Rezumat al erorilor, cu legături către câmpuri (pentru cititoare de ecran și tastatură). */
    public static function errorSummary(array $errors): string
    {
        if (!$errors) {
            return '';
        }
        $html = '<div class="alert alert--err" role="alert" tabindex="-1" data-focus><strong>Verifică ' . (count($errors) === 1 ? 'câmpul marcat' : 'câmpurile marcate') . ':</strong><ul>';
        foreach ($errors as $k => $m) {
            $html .= '<li><a href="#f-' . e($k) . '">' . e(t((string) $m)) . '</a></li>';
        }
        return $html . '</ul></div>';
    }
}
