<?php

declare(strict_types=1);

namespace Wispr\Palette;

/**
 * A colour field for a plain HTML form: a native picker, a hex text input that works
 * without any script, optional preset swatches and a contrast badge. The text input is
 * the truth the form posts; palette.js only keeps the picker and the badge in step.
 */
final class Field
{
    public const STYLESHEET = '/assets/palette.css';
    public const SCRIPT = '/assets/palette.js';

    /** Renders a colour picker paired with a hex input (the input is what the form posts). */
    public static function html(string $name, string $value, string $against = '#ffffff'): string
    {
        $id = 'color-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name) . '-' . substr(md5($name . $value), 0, 6);
        $hex = Color::fromHex($value)?->hex() ?? '#1f5c48';
        $badge = '';

        if ($against !== '') {
            $ratio = Color::requireHex($hex)->contrast($against);
            $ok = $ratio >= 4.5;
            $badge = '<span class="color-contrast' . ($ok ? ' ok' : ' low') . '" data-color-contrast>'
                . number_format($ratio, 1, ',', '') . ':1 ' . ($ok ? 'AA' : '< AA') . '</span>';
        }

        return '<span class="colorfield" data-colorfield data-against="' . e($against) . '">'
            . '<input type="color" class="color-pick" value="' . e($hex) . '" aria-label="' . e($name) . '" data-color-pick>'
            . '<input type="text" id="' . e($id) . '" name="' . e($name) . '" value="' . e($hex)
            . '" pattern="#[0-9a-fA-F]{6}" maxlength="7" spellcheck="false" autocomplete="off" data-color-hex>'
            . $badge
            . '</span>';
    }
}
