<?php

namespace App\Support;

use App\Enums\AdPlacement;
use App\Models\Ad;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** What the page frame needs from the database, read once per request. */
class LayoutData
{
    /** @return Collection<int, Ad> */
    public static function ads(AdPlacement $placement): Collection
    {
        return self::remember('ads', fn () => Ad::running()->get())->where('placement', $placement);
    }

    public static function unreadNotifications(User $user): int
    {
        return self::remember('unread_notifications', fn () => $user->unreadNotifications()->count());
    }

    public static function unreadConversations(User $user): int
    {
        return self::remember('unread_conversations', fn () => $user->conversations()
            ->wherePivotNull('left_at')
            ->whereNotNull('conversations.last_message_at')
            ->where(fn (Builder $query) => $query
                ->whereNull('conversation_user.last_read_at')
                ->orWhereColumn('conversations.last_message_at', '>', 'conversation_user.last_read_at'))
            ->count());
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $load
     * @return T
     */
    private static function remember(string $key, Closure $load): mixed
    {
        $attributes = request()->attributes;

        if (! $attributes->has("layout.$key")) {
            $attributes->set("layout.$key", $load());
        }

        return $attributes->get("layout.$key");
    }
}
