<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The only place user text becomes HTML. Raw HTML is escaped and unsafe links are dropped.
 */
class Markdown
{
    public static function toHtml(string $markdown): string
    {
        return trim(Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 200,
            'renderer' => ['soft_break' => "<br>\n"],
        ]));
    }
}
