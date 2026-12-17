<?php

declare(strict_types=1);

namespace Wispr\Palette;

/**
 * One seed colour in, a coherent day + night theme out.
 *
 * Hue is preserved; only OKLCH lightness and chroma move, just enough to meet the
 * contrast the page needs: accent day ≥ 4.5:1 on white, accent night ≥ 4.5:1 on the
 * night ink, hero gradient ends ≥ 4.5:1 and ≥ 6:1 with white. Soft tints stay close
 * to the page background (same hue, low chroma). Deterministic: same seed, same tokens.
 */
final class Palette
{
    public const NIGHT_INK = '#08170f';

    /** @param array<string, string> $tokens @param array<string, array{ratio: float, aa: bool, large: bool}> $report */
    private function __construct(
        private readonly string $seed,
        private readonly array $tokens,
        private readonly array $report,
    ) {
    }

    public static function fromSeed(string $seed): self
    {
        $base = Color::fromHex($seed);

        if ($base === null) {
            throw new \InvalidArgumentException('The seed must be a colour like #1f5c48.');
        }

        $ok = $base->toOklch();
        $c = max(0.0, $ok['c']);
        $h = $ok['h'];

        $accentDay = self::solve(min($c, 0.16), $h, '#ffffff', 4.5, true);
        $accentNight = self::solve(min(max($c, 0.05), 0.17), $h, self::NIGHT_INK, 4.5, false);
        $softDay = Color::fromOklch(0.94, min($c * 0.20, 0.035), $h)->hex();
        $softNight = Color::fromOklch(0.21, min($c * 0.22, 0.040), $h)->hex();

        // Chips and pledge buttons write the accent on the soft tint: keep that pair
        // readable too, lightening the day tint (or darkening the night one) if needed.
        for ($l = 0.94; $l <= 1.0 && Color::requireHex($accentDay)->contrast($softDay) < 4.5; $l += 0.005) {
            $fade = $l >= 1.0 ? 0.0 : max(0.0, (1.0 - $l) / 0.06);
            $softDay = Color::fromOklch($l, min($c * 0.14, 0.022) * $fade, $h)->hex();
        }

        for ($l = 0.21; $l >= 0.02 && Color::requireHex($accentNight)->contrast($softNight) < 4.5; $l -= 0.005) {
            $fade = max(0.0, ($l - 0.02) / 0.19);
            $softNight = Color::fromOklch($l, min($c * 0.16, 0.028) * $fade, $h)->hex();
        }
        // The header gradient: darker start, slightly lighter end; both readable in white.
        $heroA = self::solve(min(max($c, 0.04), 0.13), $h, '#ffffff', 6.0, true);
        $heroB = self::solve(min(max($c, 0.04), 0.14), $h, '#ffffff', 4.5, true);

        $tokens = [
            'accent_day' => $accentDay,
            'accent_night' => $accentNight,
            'soft_day' => $softDay,
            'soft_night' => $softNight,
            'hero_a' => $heroA,
            'hero_b' => $heroB,
        ];

        $white = Color::requireHex('#ffffff');
        $ink = Color::requireHex(self::NIGHT_INK);
        $report = [];

        foreach ([
            'accent_day' => [$accentDay, $white, 4.5],
            'accent_night' => [$accentNight, $ink, 4.5],
            'hero_a' => [$heroA, $white, 3.0],
            'hero_b' => [$heroB, $white, 3.0],
        ] as $key => [$hex, $against, $threshold]) {
            $ratio = Color::requireHex($hex)->contrast($against);
            $report[$key] = [
                'ratio' => round($ratio, 2),
                'aa' => $ratio >= 4.5,
                'large' => $ratio >= $threshold,
            ];
        }

        return new self($base->hex(), $tokens, $report);
    }

    /** @return array<string, string> */
    public function tokens(): array
    {
        return $this->tokens;
    }

    /** @return array<string, array{ratio: float, aa: bool, large: bool}> */
    public function report(): array
    {
        return $this->report;
    }

    public function seed(): string
    {
        return $this->seed;
    }

    /**
     * $foreground made readable on $background: returned untouched when its contrast
     * already passes, otherwise its OKLCH lightness moves just enough to pass. Used by
     * generated theme sheets so a saved theme never renders unreadable text on its tint.
     */
    public static function accessibleOn(string $foreground, string $background, float $minimum = 4.5): string
    {
        $fg = Color::requireHex($foreground);
        $bg = Color::requireHex($background);

        if ($fg->contrast($bg) >= $minimum) {
            return $fg->hex();
        }

        $ok = $fg->toOklch();
        $bgLum = $bg->luminance();
        $towardDark = $bgLum >= 0.5;
        $target = $minimum + 0.15;
        $lo = 0.02;
        $hi = 0.98;

        for ($i = 0; $i < 24; $i++) {
            $mid = ($lo + $hi) / 2;
            $ratio = Color::contrastLuminance(Color::fromOklch($mid, $ok['c'], $ok['h'])->luminance(), $bgLum);

            if ($towardDark) {
                if ($ratio >= $target) {
                    $lo = $mid;
                } else {
                    $hi = $mid;
                }
            } else {
                if ($ratio >= $target) {
                    $hi = $mid;
                } else {
                    $lo = $mid;
                }
            }
        }

        return Color::fromOklch(($lo + $hi) / 2, $ok['c'], $ok['h'])->hex();
    }

    /**
     * Lightest (towardDark) or darkest colour of this hue that still meets $minimum
     * against $against. Binary search on OKLCH lightness, 24 steps, deterministic.
     */
    private static function solve(float $chroma, float $hue, string $against, float $minimum, bool $towardDark): string
    {
        $bgLum = Color::requireHex($against)->luminance();
        // Keep a small margin: an 8-bit hex rounding can shave a hundredth off the ratio.
        $minimum += 0.15;
        $lo = 0.02;
        $hi = 0.98;

        for ($i = 0; $i < 24; $i++) {
            $mid = ($lo + $hi) / 2;
            $ratio = Color::contrastLuminance(Color::fromOklch($mid, $chroma, $hue)->luminance(), $bgLum);

            if ($towardDark) {
                // darker = more contrast on a light background: if mid passes, try lighter
                if ($ratio >= $minimum) {
                    $lo = $mid;
                } else {
                    $hi = $mid;
                }
            } else {
                // lighter = more contrast on a dark background: if mid passes, try darker
                if ($ratio >= $minimum) {
                    $hi = $mid;
                } else {
                    $lo = $mid;
                }
            }
        }

        return Color::fromOklch(($lo + $hi) / 2, $chroma, $hue)->hex();
    }
}
