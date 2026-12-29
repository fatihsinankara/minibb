<?php

namespace App\Models;

use App\Support\Markdown;
use Database\Factories\DiscussionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['title', 'body'])]
class Discussion extends Model
{
    /** @use HasFactory<DiscussionFactory> */
    use HasFactory, SoftDeletes;

    public const COMMENTS_PER_PAGE = 20;

    /** Columns a list row needs: everything but body and body_html. */
    public const LIST_COLUMNS = [
        'id', 'category_id', 'user_id', 'title', 'slug', 'pinned_at', 'locked_at', 'views_count', 'comments_count',
        'thanks_count', 'last_commenter_id', 'last_activity_at', 'edited_at', 'created_at', 'updated_at', 'deleted_at',
    ];

    protected static function booted(): void
    {
        static::saving(function (Discussion $discussion): void {
            if ($discussion->isDirty('title')) {
                // Transliteration can make a slug far longer than the title; the column holds 180.
                $slug = substr(Str::slug($discussion->title, '-', 'tr'), 0, 180);
                $discussion->slug = rtrim($slug, '-') ?: 'konu';
            }

            if ($discussion->isDirty('body')) {
                $discussion->body_html = Markdown::toHtml($discussion->body);
            }

            if ($discussion->isDirty('pinned_at')) {
                $discussion->is_pinned = $discussion->pinned_at !== null;
            }

            $discussion->last_activity_at ??= now();
        });
    }

    /**
     * Rows for a discussion list, with `unread_count` and `is_new` for the given user.
     * A never-opened discussion is "new"; anything not active since `all_read_at` is read.
     *
     * @param  Builder<Discussion>  $query
     */
    #[Scope]
    protected function forListing(Builder $query, ?User $user): void
    {
        $query->select(array_map(fn (string $column) => "discussions.{$column}", self::LIST_COLUMNS))
            ->with(['user', 'lastCommenter', 'category']);

        if ($user === null) {
            $query->selectRaw('0 as unread_count, 0 as is_new');

            return;
        }

        $since = $user->all_read_at?->format('Y-m-d H:i:s') ?? '1970-01-01 00:00:00';

        $query->leftJoin('discussion_reads as dr', fn ($join) => $join
            ->on('dr.discussion_id', '=', 'discussions.id')
            ->where('dr.user_id', $user->id))
            ->selectRaw(
                'case when discussions.last_activity_at > ? and dr.id is not null'
                .' and discussions.comments_count > dr.read_comments_count'
                .' then discussions.comments_count - dr.read_comments_count else 0 end as unread_count',
                [$since],
            )
            ->selectRaw('case when discussions.last_activity_at > ? and dr.id is null then 1 else 0 end as is_new', [$since]);
    }

    /** @param  Builder<Discussion>  $query */
    #[Scope]
    protected function pinnedFirst(Builder $query): void
    {
        $query->orderByDesc('discussions.is_pinned')
            ->orderByDesc('discussions.last_activity_at')
            ->orderByDesc('discussions.id');
    }

    public function url(): string
    {
        return route('discussions.show', [$this, $this->slug]);
    }

    public function isPinned(): bool
    {
        return $this->pinned_at !== null;
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function lastCommenter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_commenter_id');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<DiscussionRead, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(DiscussionRead::class);
    }

    /** @return HasMany<Bookmark, $this> */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /** @return MorphMany<Thank, $this> */
    public function thanks(): MorphMany
    {
        return $this->morphMany(Thank::class, 'thankable');
    }

    /** @return MorphMany<Report, $this> */
    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'pinned_at' => 'datetime',
            'locked_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'edited_at' => 'datetime',
            'unread_count' => 'integer',
            'is_new' => 'boolean',
        ];
    }
}
