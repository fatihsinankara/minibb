<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** Ids and the actor's username only; the text is rendered from lang/tr/community.php when shown. */
class ForumNotification extends Notification
{
    public const REPLY = 'reply';

    public const MENTION = 'mention';

    public const QUOTE = 'quote';

    public const THANKS = 'thanks';

    public function __construct(
        private string $kind,
        private User $actor,
        private Discussion $discussion,
        private ?Comment $comment = null,
    ) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return $this->kind;
    }

    /** @return array<string, int|string|null> */
    public function toArray(User $notifiable): array
    {
        return [
            'actor_id' => $this->actor->id,
            'actor' => $this->actor->username,
            'discussion_id' => $this->discussion->id,
            'comment_id' => $this->comment?->id,
        ];
    }
}
