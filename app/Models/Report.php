<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'reason'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * Reporter and reported content with their authors, trashed content included.
     *
     * @param  Builder<Report>  $query
     */
    #[Scope]
    protected function withContent(Builder $query): void
    {
        $author = 'user:id,username,role,avatar_path,banned_at';

        $query->with([
            $author,
            'reportable' => fn (MorphTo $morph) => $morph->withTrashed()->morphWith([
                Discussion::class => [$author],
                Comment::class => [$author, 'discussion' => fn ($query) => $query->withTrashed()],
            ]),
        ]);
    }

    /** Where the reported content can be read (staff can open trashed content too). */
    public function url(): ?string
    {
        return match (true) {
            $this->reportable instanceof Discussion => $this->reportable->url(),
            $this->reportable instanceof Comment => route('comments.show', $this->reportable),
            default => null,
        };
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** @return MorphTo<Model, $this> */
    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }
}
