<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use App\Notifications\ForumNotification;
use App\Support\Markdown;

class NotifyAboutPost
{
    private const MAX_NAMES = 10;

    /** One notification per person for a new post: quote beats mention beats reply. */
    public function handle(User $author, Discussion $discussion, ?Comment $comment = null): void
    {
        $addressed = Markdown::addressed($comment->body ?? $discussion->body);
        $quoted = array_slice($addressed['quoted'], 0, self::MAX_NAMES);
        $mentioned = array_slice($addressed['mentioned'], 0, self::MAX_NAMES);

        $users = $quoted || $mentioned
            ? User::whereIn('username', [...$quoted, ...$mentioned])->get()->keyBy(fn (User $user) => strtolower($user->username))
            : collect();

        $recipients = [];

        foreach ([ForumNotification::QUOTE => $quoted, ForumNotification::MENTION => $mentioned] as $kind => $names) {
            foreach ($names as $name) {
                if ($user = $users->get($name)) {
                    $recipients[$user->id] ??= [$user, $kind];
                }
            }
        }

        if ($comment && ($owner = User::find($discussion->user_id))) {
            $recipients[$owner->id] ??= [$owner, ForumNotification::REPLY];
        }

        unset($recipients[$author->id]);

        foreach ($recipients as [$user, $kind]) {
            if (! $user->isBanned()) {
                $user->notify(new ForumNotification($kind, $author, $discussion, $comment));
            }
        }
    }
}
