<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Discussion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    /** InnoDB's default innodb_ft_min_token_size: shorter words are not in the index. */
    private const MIN_INDEXED_LENGTH = 3;

    /** InnoDB never indexes these, so a required full-text term made of one matches nothing. */
    private const STOPWORDS = [
        'a', 'about', 'an', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en', 'for', 'from', 'how', 'i', 'in', 'is', 'it',
        'la', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'what', 'when', 'where', 'who', 'will', 'with',
        'und', 'www',
    ];

    public function __invoke(Request $request): View
    {
        $query = trim($request->string('q')->toString());
        $type = $request->query('tur') === 'yorum' ? 'yorum' : 'konu';
        $validator = Validator::make(['q' => $query], ['q' => ['nullable', 'string', 'min:2', 'max:100']], [], ['q' => __('community.query')]);

        // Letters, digits and "_" only: nothing the user types can act as a full-text or LIKE operator.
        $words = $validator->passes()
            ? array_slice(preg_split('/[^\p{L}\p{M}\p{N}_]+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 10)
            : [];
        $results = null;

        if ($words !== []) {
            $builder = $type === 'konu'
                ? $this->matching(Discussion::query()->with(['user', 'category']), ['title', 'body'], $words)
                : $this->matching(Comment::query()->whereHas('discussion')->with(['user', 'discussion.category']), ['body'], $words);

            $results = $builder->latest('id')->paginate(20)->withQueryString();
            $results->getCollection()->each(fn (Discussion|Comment $item) => $item->setAttribute('excerpt', $this->excerpt($item->body_html, $words)));
        }

        return view('search.index', ['query' => $query, 'type' => $type, 'results' => $results])->withErrors($validator);
    }

    /**
     * Every word must match: indexed words through full-text where available, the rest through LIKE.
     *
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<T>  $builder
     * @param  list<string>  $columns
     * @param  list<string>  $words
     * @return Builder<T>
     */
    private function matching(Builder $builder, array $columns, array $words): Builder
    {
        $fullText = in_array($builder->getModel()->getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
        $indexed = $fullText ? array_filter($words, fn (string $word) => mb_strlen($word) >= self::MIN_INDEXED_LENGTH
            && ! in_array(mb_strtolower($word), self::STOPWORDS, true)) : [];

        if ($indexed !== []) {
            $builder->whereFullText($columns, implode(' ', array_map(fn (string $word) => "+{$word}*", $indexed)), ['mode' => 'boolean']);
        }

        foreach (array_diff($words, $indexed) as $word) {
            $pattern = '%'.strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

            $builder->where(function (Builder $query) use ($columns, $pattern) {
                foreach ($columns as $column) {
                    $query->orWhereRaw("{$query->qualifyColumn($column)} like ? escape '!'", [$pattern]);
                }
            });
        }

        return $builder;
    }

    /**
     * Plain text around the first match. The view escapes it.
     *
     * @param  list<string>  $words
     */
    private function excerpt(string $html, array $words): string
    {
        $text = Str::squish(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));

        foreach ($words as $word) {
            if (mb_stripos($text, $word) !== false) {
                return (string) Str::excerpt($text, $word, ['radius' => 90]);
            }
        }

        return Str::limit($text, 180);
    }
}
