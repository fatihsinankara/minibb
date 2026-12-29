<?php

namespace App\Http\Controllers;

use App\Actions\Forum\LeaveConversation;
use App\Actions\Forum\StartConversation;
use App\Http\Requests\StoreConversationRequest;
use App\Models\Conversation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ConversationController extends Controller
{
    private const MESSAGES_PER_PAGE = 20;

    public function index(Request $request): View
    {
        $user = $request->user();

        $conversations = $user->conversations()
            ->wherePivotNull('left_at')
            ->with(['participants', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('conversations.id')
            ->paginate(20);

        $conversations->getCollection()->each(function (Conversation $conversation) use ($user): void {
            $body = html_entity_decode(strip_tags($conversation->latestMessage?->body_html ?? ''), ENT_QUOTES | ENT_HTML5);

            $conversation->setRelation('other', $conversation->participants->first(fn ($participant) => ! $participant->is($user)));
            $conversation->setAttribute('excerpt', Str::limit(Str::squish($body), 100));
            $conversation->setAttribute('unread', (int) $conversation->latestMessage?->id > (int) $conversation->pivot->last_read_message_id);
        });

        return view('conversations.index', ['conversations' => $conversations]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Conversation::class);

        return view('conversations.create', ['recipient' => $request->string('alici')->toString()]);
    }

    public function store(StoreConversationRequest $request, StartConversation $start): RedirectResponse
    {
        $conversation = $start->handle($request->user(), $request->recipient(), $request->validated('subject'), $request->validated('body'));

        return redirect()->route('conversations.show', $conversation)->with('status', __('messages.started'));
    }

    /** Opens on the last page and marks the conversation read. */
    public function show(Request $request, Conversation $conversation): View
    {
        Gate::authorize('view', $conversation);

        $user = $request->user();
        // Read before the messages, so one arriving meanwhile stays unread.
        $lastMessageId = $conversation->messages()->max('id');
        $lastPage = max(1, (int) ceil($conversation->messages()->count() / self::MESSAGES_PER_PAGE));
        $page = $request->integer('page') ?: $lastPage;

        $messages = $conversation->messages()->with('user')->orderBy('id')
            ->paginate(self::MESSAGES_PER_PAGE, ['*'], 'page', $page);

        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now(), 'last_read_message_id' => $lastMessageId]);

        return view('conversations.show', [
            'conversation' => $conversation,
            'messages' => $messages,
            'other' => $conversation->participants()->whereKeyNot($user->id)->first(),
            'canReply' => Gate::inspect('reply', $conversation)->allowed(),
        ]);
    }

    public function destroy(Request $request, Conversation $conversation, LeaveConversation $leave): RedirectResponse
    {
        Gate::authorize('view', $conversation);

        $leave->handle($request->user(), $conversation);

        return redirect()->route('conversations.index')->with('status', __('messages.left'));
    }
}
