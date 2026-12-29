<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;

/**
 * The only place user text becomes HTML. Raw HTML is escaped, images must be http(s),
 * links may only be http(s), mailto or relative, and external links get rel="nofollow ugc noopener".
 */
class Markdown implements ExtensionInterface
{
    /** Same characters as registration allows; not preceded by something that makes it an address or path. */
    private const MENTION = '/(?<![\p{L}\p{N}_@.\/-])@([A-Za-z0-9_-]{3,20})(?![\p{L}\p{N}_-])/u';

    public static function toHtml(string $markdown): string
    {
        return trim(Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 200,
            'renderer' => ['soft_break' => "<br>\n"],
        ], [new self]));
    }

    /**
     * Who a post addresses. `quoted`: names on the attribution line ("x yazdı:") of a top-level quote.
     * `mentioned`: @names outside quotes, code and links. Both lowercased and unique, in order.
     *
     * @return array{quoted: list<string>, mentioned: list<string>}
     */
    public static function addressed(string $markdown): array
    {
        $quoted = [];
        $mentioned = [];
        // preg_quote() also escapes the colon of the placeholder.
        $wrote = str_replace('\\:author', '@?([A-Za-z0-9_-]{3,20})', preg_quote((string) __('ui.editor.wrote'), '/'));

        $environment = new Environment(['max_nesting_level' => 20, 'max_delimiters_per_line' => 200]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $document = (new MarkdownParser($environment))->parse($markdown);

        foreach ($document->iterator() as $node) {
            if ($node instanceof BlockQuote && $node->parent() instanceof Document && $node->firstChild() instanceof Paragraph) {
                if (preg_match("/^\s*{$wrote}/u", self::firstLine($node->firstChild()), $match)) {
                    $quoted[] = strtolower($match[1]);
                }
            } elseif ($node instanceof Text && ! self::isInside($node, BlockQuote::class, Link::class, Image::class)) {
                preg_match_all(self::MENTION, $node->getLiteral(), $matches);
                array_push($mentioned, ...array_map(strtolower(...), $matches[1]));
            }
        }

        return ['quoted' => array_values(array_unique($quoted)), 'mentioned' => array_values(array_unique($mentioned))];
    }

    private static function firstLine(Node $paragraph): string
    {
        $line = '';

        foreach ($paragraph->iterator() as $node) {
            if ($node instanceof Newline) {
                break;
            }

            $line .= $node instanceof Text ? $node->getLiteral() : '';
        }

        return $line;
    }

    /** @param class-string<Node> ...$types */
    private static function isInside(Node $node, string ...$types): bool
    {
        for ($parent = $node->parent(); $parent; $parent = $parent->parent()) {
            foreach ($types as $type) {
                if ($parent instanceof $type) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Turn @names of existing users into profile links, with one query for the whole document. */
    private function linkMentions(Document $document): void
    {
        $texts = [];
        $names = [];

        foreach ($document->iterator() as $node) {
            if ($node instanceof Text && str_contains($node->getLiteral(), '@')
                && ! self::isInside($node, Link::class, Image::class)
                && preg_match_all(self::MENTION, $node->getLiteral(), $matches)) {
                $texts[] = $node;
                array_push($names, ...$matches[1]);
            }
        }

        if ($texts === []) {
            return;
        }

        $users = User::whereIn('username', array_unique($names))->pluck('username')
            ->keyBy(fn (string $username) => strtolower($username));

        foreach ($texts as $text) {
            // Even parts are plain text, odd parts are the names after "@".
            foreach (preg_split(self::MENTION, $text->getLiteral(), -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) {
                if ($i % 2 === 0) {
                    $text->insertBefore(new Text($part));
                } elseif ($username = $users->get(strtolower($part))) {
                    $text->insertBefore(new Link(route('users.show', $username, false), "@{$part}"));
                } else {
                    $text->insertBefore(new Text("@{$part}"));
                }
            }

            $text->detach();
        }
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        // Low priority: run after the GFM autolink extension has created its links.
        $environment->addEventListener(DocumentParsedEvent::class, $this->sanitize(...), -100);
    }

    private function sanitize(DocumentParsedEvent $event): void
    {
        $images = [];
        $links = [];

        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof Image) {
                $images[] = $node;
            } elseif ($node instanceof Link) {
                $links[] = $node;
            }
        }

        foreach ($images as $image) {
            if (preg_match('#^https?://#i', $image->getUrl())) {
                continue;
            }

            // Keep the alt text, drop the image.
            $alt = '';

            foreach ($image->children() as $child) {
                $alt .= $child instanceof Text ? $child->getLiteral() : '';
            }

            $image->replaceWith(new Text($alt));
        }

        foreach ($links as $link) {
            $url = trim($link->getUrl());

            if (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $url) && ! preg_match('/^(https?|mailto):/i', $url)) {
                $link->setUrl('');

                continue;
            }

            if (preg_match('#^(https?:|//)#i', $url)
                && parse_url($url, PHP_URL_HOST) !== parse_url((string) config('app.url'), PHP_URL_HOST)) {
                $link->data->set('attributes/rel', 'nofollow ugc noopener');
            }
        }

        $this->linkMentions($event->getDocument());
    }
}
