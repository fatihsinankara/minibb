<?php

namespace App\Http\Controllers;

use App\Actions\Forum\ReplyToConversation;
use App\Http\Requests\MessageRequest;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;

class MessageController extends Controller
{
    public function store(MessageRequest $request, Conversation $conversation, ReplyToConversation $reply): RedirectResponse
    {
        $reply->handle($request->user(), $conversation, $request->validated('body'));

        return redirect()->route('conversations.show', $conversation)->with('status', __('messages.sent'));
    }
}
