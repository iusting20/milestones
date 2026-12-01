<?php

namespace App\Support;

/**
 * Display-only emphasis for Gigs takeaway notes.
 *
 * Markers are matched longest-first, non-greedy, and on a single line:
 * *text* bold; **text** one size larger; ***text*** two sizes larger;
 * ****text**** three sizes larger. Larger sizes are also bold, like headings.
 * The stored source is left unchanged; HTML is escaped before wrapping.
 */
class AsteriskEmphasis
{
    /** font-size relative to the surrounding notes text. */
    private const SIZES = [
        4 => '1.5em',
        3 => '1.25em',
        2 => '1.125em',
    ];

    public static function html(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        foreach ([4, 3, 2, 1] as $n) {
            $stars = str_repeat('\*', $n);
            $pattern = '/(?<!\*)'.$stars.'([^*\n]+?)'.$stars.'(?!\*)/u';
            $replaced = preg_replace_callback($pattern, function (array $match) use ($n): string {
                $inner = $match[1];
                if ($n === 1) {
                    return '<strong>'.$inner.'</strong>';
                }

                return '<strong style="font-size: '.self::SIZES[$n].'">'.$inner.'</strong>';
            }, $html);

            $html = $replaced ?? $html;
        }

        return $html;
    }
}
