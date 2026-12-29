<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['username', 'email', 'password', 'bio'])]
#[Hidden(['password', 'remember_token', 'email'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'role' => 'member',
        'discussions_count' => 0,
        'comments_count' => 0,
        'thanks_received_count' => 0,
        'bio' => null,
        'avatar_path' => null,
        'all_read_at' => null,
        'last_active_at' => null,
        'banned_at' => null,
        'ban_reason' => null,
    ];

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Moderators and admins. */
    public function isStaff(): bool
    {
        return $this->role !== Role::Member;
    }

    /** Staff powers, seeing deleted content included, need an account in good standing. */
    public function canModerate(): bool
    {
        return $this->isStaff() && $this->canParticipate();
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    /** Whether the user may create or change content at all. */
    public function canParticipate(): bool
    {
        return $this->hasVerifiedEmail() && ! $this->isBanned();
    }

    /** @return HasMany<Discussion, $this> */
    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Draft, $this> */
    public function drafts(): HasMany
    {
        return $this->hasMany(Draft::class);
    }

    /** @return HasMany<DiscussionRead, $this> */
    public function discussionReads(): HasMany
    {
        return $this->hasMany(DiscussionRead::class);
    }

    /** @return BelongsToMany<Discussion, $this> */
    public function bookmarkedDiscussions(): BelongsToMany
    {
        return $this->belongsToMany(Discussion::class, 'bookmarks')->withTimestamps();
    }

    /** @return BelongsToMany<Conversation, $this> */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class)->withPivot(['last_read_at', 'last_read_message_id', 'left_at'])->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'email_verified_at' => 'datetime',
            'all_read_at' => 'datetime',
            'last_active_at' => 'datetime',
            'banned_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
