<?php

namespace Tests\Unit;

use App\Support\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MarkdownTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function attacks(): array
    {
        return [
            'link' => ['[x](javascript:alert(1))'],
            'mixed case' => ['[x](JaVaScRiPt:alert(1))'],
            'entity' => ['[x](&#106;avascript:alert(1))'],
            'angle autolink' => ['<javascript:alert(1)>'],
            'reference' => ["[x][1]\n\n[1]: javascript:alert(1)"],
            'data link' => ['[x](data:text/html;base64,PHNjcmlwdD4=)'],
            'data image' => ['![x](data:image/png;base64,iVBORw0KGgo=)'],
            'js image' => ['![x](javascript:alert(1))'],
            'relative image' => ['![x](/cikis)'],
            'other scheme' => ['[x](intent://evil)'],
            'script tag' => ['<script>alert(1)</script>'],
            'img tag' => ['<img src=x onerror=alert(1)>'],
            'inline html' => ['a <a href="javascript:alert(1)">b</a>'],
        ];
    }

    #[DataProvider('attacks')]
    public function test_blocks_unsafe_input(string $markdown): void
    {
        $html = Markdown::toHtml($markdown);

        $this->assertDoesNotMatchRegularExpression('/<[a-z]+ [^>]*(href|src)="\s*(javascript|data|intent|vbscript|\/cikis)/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<(script|img)\b|<a [^>]*onerror/i', $html);
    }

    public function test_external_links_get_rel_and_local_ones_do_not(): void
    {
        config(['app.url' => 'https://minibb.test']);
        $rel = 'rel="nofollow ugc noopener"';

        foreach (['[a](https://example.com)', 'www.example.com', '<https://example.com>', '[a](//example.com)'] as $markdown) {
            $this->assertStringContainsString($rel, Markdown::toHtml($markdown), $markdown);
        }

        foreach (['[a](/konu/1)', '[a](https://minibb.test/konu/1)', '[a](#yorum-1)'] as $markdown) {
            $this->assertStringNotContainsString($rel, Markdown::toHtml($markdown), $markdown);
        }
    }

    public function test_keeps_normal_formatting(): void
    {
        $this->assertStringContainsString('<img src="https://example.com/a.png" alt="x" />', Markdown::toHtml('![x](https://example.com/a.png)'));
        $this->assertStringContainsString('<a href="mailto:a@example.com">', Markdown::toHtml('[m](mailto:a@example.com)'));
        $this->assertSame("<p>a<br>\nb</p>", Markdown::toHtml("a\nb"));
    }
}
