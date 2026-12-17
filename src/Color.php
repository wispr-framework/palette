<?php

declare(strict_types=1);

namespace Wispr\Palette;

/**
 * One colour, and the maths a design system needs: WCAG contrast, mixing, and the
 * OKLCH lightness axis used to find a readable neighbour without changing its hue.
 */
final class Color
{
    private function __construct(
        public readonly int $r,
        public readonly int $g,
        public readonly int $b,
    ) {
    }

    public static function fromHex(string $hex): ?self
    {
        $hex = trim($hex);

        if (str_starts_with($hex, '#') === false && preg_match('/^[0-9a-fA-F]{6}$/', $hex) === 1) {
            $hex = '#' . $hex;
        }

        if (preg_match('/^#([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/', $hex, $m) !== 1) {
            return null;
        }

        return new self((int) hexdec($m[1]), (int) hexdec($m[2]), (int) hexdec($m[3]));
    }

    public static function requireHex(string $hex): self
    {
        $color = self::fromHex($hex);

        if ($color === null) {
            throw new \InvalidArgumentException('Expected a colour like #1f5c48.');
        }

        return $color;
    }

    public static function fromRgb(int $r, int $g, int $b): self
    {
        return new self(
            max(0, min(255, $r)),
            max(0, min(255, $g)),
            max(0, min(255, $b)),
        );
    }

    public function hex(): string
    {
        return sprintf('#%02x%02x%02x', $this->r, $this->g, $this->b);
    }

    private static function channel(float $c): float
    {
        $c = max(0.0, min(1.0, $c));

        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }

    public function luminance(): float
    {
        return 0.2126 * self::channel($this->r / 255)
            + 0.7152 * self::channel($this->g / 255)
            + 0.0722 * self::channel($this->b / 255);
    }

    public static function contrastLuminance(float $a, float $b): float
    {
        $hi = max($a, $b);
        $lo = min($a, $b);

        return ($hi + 0.05) / ($lo + 0.05);
    }

    /** WCAG contrast ratio between this colour and another colour (or hex string). */
    public function contrast(self|string $other): float
    {
        $o = is_string($other) ? self::requireHex($other) : $other;

        return self::contrastLuminance($this->luminance(), $o->luminance());
    }

    /** A blend: $weight is the share of $other (0 keeps this colour, 1 gives $other). */
    public function mix(self|string $other, float $weight): self
    {
        $o = is_string($other) ? self::requireHex($other) : $other;
        $w = max(0.0, min(1.0, $weight));

        return new self(
            (int) round($this->r * (1 - $w) + $o->r * $w),
            (int) round($this->g * (1 - $w) + $o->g * $w),
            (int) round($this->b * (1 - $w) + $o->b * $w),
        );
    }

    /** @return array{l: float, c: float, h: float} lightness 0..1, chroma, hue degrees 0..360 */
    public function toOklch(): array
    {
        $r = self::channel($this->r / 255);
        $g = self::channel($this->g / 255);
        $b = self::channel($this->b / 255);

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;

        $l_ = $l <= 0.0 ? 0.0 : $l ** (1 / 3);
        $m_ = $m <= 0.0 ? 0.0 : $m ** (1 / 3);
        $s_ = $s <= 0.0 ? 0.0 : $s ** (1 / 3);

        $L = 0.2104542553 * $l_ + 0.7936177850 * $m_ - 0.0040720468 * $s_;
        $A = 1.9779984951 * $l_ - 2.4285922050 * $m_ + 0.4505937099 * $s_;
        $B = 0.0259040371 * $l_ + 0.7827717662 * $m_ - 0.8086757660 * $s_;

        $C = sqrt($A * $A + $B * $B);
        $H = rad2deg(atan2($B, $A));

        if ($H < 0) {
            $H += 360;
        }

        return ['l' => $L, 'c' => $C, 'h' => $H];
    }

    public static function fromOklch(float $l, float $c, float $h): self
    {
        $hRad = deg2rad($h);
        $a = $c * cos($hRad);
        $b = $c * sin($hRad);

        $l_ = $l + 0.3963377774 * $a + 0.2158037573 * $b;
        $m_ = $l - 0.1055613458 * $a - 0.0638541728 * $b;
        $s_ = $l - 0.0894841775 * $a - 1.2914855480 * $b;

        $l3 = $l_ * $l_ * $l_;
        $m3 = $m_ * $m_ * $m_;
        $s3 = $s_ * $s_ * $s_;

        $r = 4.0767416621 * $l3 - 3.3077115913 * $m3 + 0.2309699292 * $s3;
        $g = -1.2684380046 * $l3 + 2.6097574011 * $m3 - 0.3413193965 * $s3;
        $bl = -0.0041960863 * $l3 - 0.7034186147 * $m3 + 1.7076147010 * $s3;

        $toByte = static function (float $linear): int {
            $linear = max(0.0, min(1.0, $linear));
            $srgb = $linear <= 0.0031308 ? 12.92 * $linear : 1.055 * ($linear ** (1 / 2.4)) - 0.055;

            return (int) round(max(0.0, min(1.0, $srgb)) * 255);
        };

        return new self($toByte($r), $toByte($g), $toByte($bl));
    }
}
