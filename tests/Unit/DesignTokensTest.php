<?php

namespace PratikDabhi\Firewall\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Guards the accessibility requirement of the dashboard design:
 * text 4.5:1, interface boundaries and focus 3:1, in both themes.
 */
class DesignTokensTest extends TestCase
{
    private static function tokens(string $selector): array
    {
        $css = file_get_contents(__DIR__.'/../../resources/dist/firewall.css');
        preg_match('/'.preg_quote($selector, '/').'\s*\{(.*?)\n\}/s', $css, $block);
        preg_match_all('/--fw-([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})\s*;/', $block[1] ?? '', $matches, PREG_SET_ORDER);

        $tokens = [];
        foreach ($matches as $match) {
            $tokens[$match[1]] = $match[2];
        }

        return $tokens;
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function ($channel) {
            $c = hexdec($channel) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    public static function pairs(): array
    {
        $cases = [];

        foreach (['light' => ':root', 'dark' => '[data-theme="dark"]'] as $theme => $selector) {
            $list = [];

            foreach (['bg', 'surface', 'surface-2'] as $surface) {
                $list[] = ['text', $surface, 4.5];
                $list[] = ['text-muted', $surface, 4.5];
                $list[] = ['accent', $surface, 4.5];
                $list[] = ['focus', $surface, 3.0];
            }

            foreach (['surface', 'bg'] as $surface) {
                $list[] = ['border-strong', $surface, 3.0];
            }

            $list[] = ['accent-fg', 'accent', 4.5];
            $list[] = ['accent-fg', 'accent-hover', 4.5];
            $list[] = ['accent-soft-fg', 'accent-soft', 4.5];
            $list[] = ['text-inverse', 'danger', 4.5];
            $list[] = ['text-inverse', 'danger-hover', 4.5];

            foreach (['danger', 'warning', 'success', 'info'] as $state) {
                $list[] = [$state, 'surface', 4.5];
                $list[] = [$state, $state.'-soft', 4.5];
            }

            foreach ($list as [$fg, $bg, $min]) {
                $cases["$theme: $fg on $bg"] = [$selector, $fg, $bg, $min];
            }
        }

        return $cases;
    }

    #[DataProvider('pairs')]
    public function test_contrast(string $selector, string $fg, string $bg, float $minimum)
    {
        $tokens = self::tokens($selector);

        $this->assertArrayHasKey($fg, $tokens, "token --fw-$fg is missing in $selector");
        $this->assertArrayHasKey($bg, $tokens, "token --fw-$bg is missing in $selector");

        $ratio = self::contrast($tokens[$fg], $tokens[$bg]);

        $this->assertGreaterThanOrEqual($minimum, $ratio, sprintf(
            '%s (%s) on %s (%s) has contrast %.2f, needs %.1f',
            $fg, $tokens[$fg], $bg, $tokens[$bg], $ratio, $minimum
        ));
    }

    public function test_both_themes_define_the_same_tokens_for_colour()
    {
        $light = array_keys(array_filter(self::tokens(':root'), fn ($v) => str_starts_with($v, '#')));
        $dark = array_keys(self::tokens('[data-theme="dark"]'));

        $missing = array_diff($dark, $light);
        $this->assertSame([], array_values($missing), 'dark tokens without a light counterpart');

        // Every colour the dark theme does not override must be intentional (shadows and focus aside).
        $notOverridden = array_diff($light, $dark);
        $this->assertSame([], array_values($notOverridden), 'colour tokens the dark theme forgot: '.implode(', ', $notOverridden));
    }

    public function test_assets_stay_within_budget()
    {
        $this->assertLessThan(30 * 1024, filesize(__DIR__.'/../../resources/dist/firewall.css'));
        $this->assertLessThan(14 * 1024, filesize(__DIR__.'/../../resources/dist/firewall.js'));
    }

    public function test_css_has_no_raw_colours_outside_the_token_blocks()
    {
        $css = file_get_contents(__DIR__.'/../../resources/dist/firewall.css');
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $css = preg_replace('/(:root|\[data-theme="dark"\])\s*\{.*?\n\}/s', '', $css);

        $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,8}\b/', $css, 'use a --fw-* token instead of a hex colour');
        $this->assertDoesNotMatchRegularExpression('/\brgba?\(/', $css, 'use a --fw-* token instead of rgb()');
    }
}
