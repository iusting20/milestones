<?php

namespace Tests\Unit;

use App\Support\AsteriskEmphasis;
use PHPUnit\Framework\TestCase;

class AsteriskEmphasisTest extends TestCase
{
    public function test_single_stars_are_bold(): void
    {
        $this->assertSame(
            'start <strong>bold</strong> end',
            AsteriskEmphasis::html('start *bold* end')
        );
    }

    public function test_two_stars_are_one_size_larger_and_bold(): void
    {
        $this->assertSame(
            '<strong style="font-size: 1.125em">bigger</strong>',
            AsteriskEmphasis::html('**bigger**')
        );
    }

    public function test_three_stars_are_two_sizes_larger_and_bold(): void
    {
        $this->assertSame(
            '<strong style="font-size: 1.25em">bigger</strong>',
            AsteriskEmphasis::html('***bigger***')
        );
    }

    public function test_four_stars_are_three_sizes_larger_and_bold(): void
    {
        $this->assertSame(
            '<strong style="font-size: 1.5em">biggest</strong>',
            AsteriskEmphasis::html('****biggest****')
        );
    }

    public function test_longest_markers_win_on_the_same_line(): void
    {
        $this->assertSame(
            '<strong style="font-size: 1.5em">A</strong> '
            .'<strong style="font-size: 1.25em">B</strong> '
            .'<strong style="font-size: 1.125em">C</strong> '
            .'<strong>D</strong>',
            AsteriskEmphasis::html('****A**** ***B*** **C** *D*')
        );
    }

    public function test_html_is_escaped_before_formatting(): void
    {
        $this->assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            AsteriskEmphasis::html('<script>alert(1)</script>')
        );
        $this->assertSame(
            '<strong>&lt;em&gt;x&lt;/em&gt;</strong>',
            AsteriskEmphasis::html('*<em>x</em>*')
        );
        $this->assertSame(
            'a &amp; b &quot;c&quot; &#039;d&#039;',
            AsteriskEmphasis::html('a & b "c" \'d\'')
        );
    }

    public function test_unmatched_and_lone_asterisks_stay_literal(): void
    {
        $this->assertSame('*', AsteriskEmphasis::html('*'));
        $this->assertSame('**', AsteriskEmphasis::html('**'));
        $this->assertSame('***', AsteriskEmphasis::html('***'));
        $this->assertSame('****', AsteriskEmphasis::html('****'));
        $this->assertSame('*hello', AsteriskEmphasis::html('*hello'));
        $this->assertSame('hello*', AsteriskEmphasis::html('hello*'));
        $this->assertSame('2 * 3 = 6', AsteriskEmphasis::html('2 * 3 = 6'));
    }

    public function test_markers_do_not_span_lines(): void
    {
        $this->assertSame(
            "*hello\nworld*",
            AsteriskEmphasis::html("*hello\nworld*")
        );
    }

    public function test_line_breaks_are_kept_as_newlines(): void
    {
        $this->assertSame(
            "<strong>one</strong>\n<strong>two</strong>",
            AsteriskEmphasis::html("*one*\n*two*")
        );
    }

    public function test_empty_and_null_are_empty_strings(): void
    {
        $this->assertSame('', AsteriskEmphasis::html(''));
        $this->assertSame('', AsteriskEmphasis::html(null));
    }

    public function test_plain_text_is_unchanged(): void
    {
        $this->assertSame('just a note', AsteriskEmphasis::html('just a note'));
    }

    public function test_five_star_runs_are_left_literal(): void
    {
        $this->assertSame('*****hello*****', AsteriskEmphasis::html('*****hello*****'));
    }
}
