<?php

namespace App\Actions\Forum;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StartConversation
{
    public function handle(User $sender, User $recipient, string $subject, string $body): Conversation
    {
        return DB::transaction(function () use ($sender, $recipient, $subject, $body) {
            $now = now();

            $conversation = Conversation::create(['subject' => $subject, 'last_message_at' => $now]);
            $conversation->participants()->attach($sender->id, ['last_read_at' => $now]);
            $conversation->participants()->attach($recipient->id);
            $conversation->messages()->create(['user_id' => $sender->id, 'body' => $body]);

            return $conversation;
        }, 3);
    }
}
