<?php

namespace App\Models;

use App\Support\Markdown;
use Database\Factories\DiscussionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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

    protected static function booted(): void
    {
        static::saving(function (Discussion $discussion): void {
            if ($discussion->isDirty('title')) {
                $discussion->slug = Str::slug($discussion->title, '-', 'tr') ?: 'konu';
            }

            if ($discussion->isDirty('body')) {
                $discussion->body_html = Markdown::toHtml($discussion->body);
            }

            $discussion->last_activity_at ??= now();
        });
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
            'pinned_at' => 'datetime',
            'locked_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }
}
