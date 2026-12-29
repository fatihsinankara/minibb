<?php

namespace App\Actions\Forum;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReplyToConversation
{
    public function handle(User $sender, Conversation $conversation, string $body): void
    {
        DB::transaction(function () use ($sender, $conversation, $body) {
            $locked = Conversation::lockForUpdate()->findOrFail($conversation->id);
            $now = now();

            $message = $locked->messages()->create(['user_id' => $sender->id, 'body' => $body]);
            $locked->update(['last_message_at' => $now]);
            $locked->participants()->updateExistingPivot($sender->id, ['last_read_at' => $now, 'last_read_message_id' => $message->id]);

            // A new message brings the conversation back for whoever had left it.
            DB::table('conversation_user')->where('conversation_id', $locked->id)
                ->whereNotNull('left_at')->update(['left_at' => null, 'updated_at' => $now]);
        }, 5);
    }
}
