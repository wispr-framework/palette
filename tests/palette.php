<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Wispr\Palette\Color;
use Wispr\Palette\Field;
use Wispr\Palette\Palette;

$ok = 0;
$bad = 0;
function check(string $label, bool $cond): void
{
    global $ok, $bad;
    if ($cond) {
        $ok++;
    } else {
        $bad++;
        echo "FAIL: {$label}\n";
    }
}

echo "colour maths\n";
$black = Color::requireHex('#000000');
$white = Color::requireHex('#ffffff');
check('black on white is 21:1', abs($black->contrast($white) - 21.0) < 0.01);
check('white on white is 1:1', abs($white->contrast($white) - 1.0) < 0.001);
check('bare hex without # is accepted', Color::fromHex('1f5c48')?->hex() === '#1f5c48');
check('bad hex is refused', Color::fromHex('#12345') === null && Color::fromHex('red') === null);
check('mix halfway is grey', $black->mix($white, 0.5)->hex() === '#808080');
check('oklch round trip keeps the colour close', (static function (): bool {
    $c = Color::requireHex('#1f5c48');
    $o = $c->toOklch();
    $back = Color::fromOklch($o['l'], $o['c'], $o['h']);
    return abs($back->r - $c->r) <= 1 && abs($back->g - $c->g) <= 1 && abs($back->b - $c->b) <= 1;
})());

echo "palette from a seed\n";
$p = Palette::fromSeed('#1f5c48');
$tokens = $p->tokens();
check('six tokens are produced', array_keys($tokens) === ['accent_day', 'accent_night', 'soft_day', 'soft_night', 'hero_a', 'hero_b']);
check('every token is a valid hex colour', array_reduce($tokens, static fn (bool $carry, string $v): bool => $carry && Color::fromHex($v) !== null, true));
$report = $p->report();
check('accent day reaches AA on white', $report['accent_day']['aa'] && $report['accent_day']['ratio'] >= 4.5);
check('accent night reaches AA on night ink', $report['accent_night']['aa'] && $report['accent_night']['ratio'] >= 4.5);
check('both hero gradient ends keep 3:1 with white', $report['hero_a']['large'] && $report['hero_b']['large']);
check('hero ends are darker than the day accent? not necessarily, but readable', Color::requireHex($tokens['hero_a'])->contrast('#ffffff') >= 4.5);
check('soft day is very light', Color::requireHex($tokens['soft_day'])->luminance() > 0.75);
check('soft night is dark', Color::requireHex($tokens['soft_night'])->luminance() < 0.10);
check('accent day reads on the day tint', Color::requireHex($tokens['accent_day'])->contrast($tokens['soft_day']) >= 4.5);
check('accent night reads on the night tint', Color::requireHex($tokens['accent_night'])->contrast($tokens['soft_night']) >= 4.5);
foreach (['#c3520f', '#ffe066', '#2f8a8f', '#9b2d4a'] as $probe) {
    $t = Palette::fromSeed($probe)->tokens();
    check('tint pairs stay readable for ' . $probe,
        Color::requireHex($t['accent_day'])->contrast($t['soft_day']) >= 4.5
        && Color::requireHex($t['accent_night'])->contrast($t['soft_night']) >= 4.5);
}
$fixed = Palette::accessibleOn('#c3520f', '#ffe5da');
check('accessibleOn darkens the orange until it reads on its tint', Color::requireHex($fixed)->contrast('#ffe5da') >= 4.5);
check('accessibleOn leaves a passing colour untouched', Palette::accessibleOn('#1f5c48', '#e8f2ee') === '#1f5c48');
check('same seed gives the same palette', Palette::fromSeed('#1f5c48')->tokens() === $tokens);
check('a light seed still yields a readable day accent', (static function (): bool {
    $r = Palette::fromSeed('#ffe066')->report();
    return $r['accent_day']['aa'] && $r['accent_night']['aa'];
})());
check('a grey seed works too', (static function (): bool {
    try {
        $t = Palette::fromSeed('#777777')->tokens();
        return Color::fromHex($t['accent_day']) !== null;
    } catch (Throwable) {
        return false;
    }
})());
check('an invalid seed is refused', (static function (): bool {
    try {
        Palette::fromSeed('nope');
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
})());

echo "the field\n";
$html = Field::html('accent_day', '#1f5c48', '#ffffff');
check('field carries a native colour picker', str_contains($html, 'type="color"'));
check('field carries the submitted hex input', str_contains($html, 'name="accent_day"') && str_contains($html, 'value="#1f5c48"'));
check('field shows a contrast badge', str_contains($html, 'data-color-contrast') && str_contains($html, 'AA'));
check('field contains no inline style attribute', !str_contains($html, 'style='));
check('a blank against hides the badge', !str_contains(Field::html('soft_day', '#eef5f0', ''), 'color-contrast'));

echo "\n{$ok} passed, {$bad} failure(s)\n";
exit($bad === 0 ? 0 : 1);
