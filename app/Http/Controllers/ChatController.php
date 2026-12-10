<?php

namespace App\Http\Controllers;

use App\Events\ChatUpdate;
use App\Models\Conversation;
use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Throwable;

class ChatController extends Controller
{
    public function index(Request $request, ?Conversation $conversation = null)
    {
        $user = $request->user();
        $inbox = $request->boolean('inbox');
        $messages = collect();

        if ($conversation) {
            $this->authorizeParticipant($request, $conversation);
            $conversation->load('place.photos', 'visitor', 'recipient');
            $messages = $conversation->messages()->latest('id')->limit(100)->get()->reverse()->values();
            if ($lastMessage = $messages->last()) {
                $this->recordRead($conversation, $user->id, $lastMessage->id);
            }
        }

        $conversations = $this->conversationsFor($user, $inbox)->get();
        $unreadCounts = $this->unreadCounts($user);
        $chatUnreadCount = $unreadCounts->sum();
        $selectedId = $conversation?->id;

        return view('chat.index', compact('user', 'conversation', 'conversations', 'messages', 'inbox', 'selectedId', 'unreadCounts', 'chatUnreadCount'));
    }

    public function unread(Request $request)
    {
        $user = $request->user();
        $unreadCounts = $this->unreadCounts($user);
        $payload = ['total' => $unreadCounts->sum()];

        if ($request->boolean('sidebar')) {
            $inbox = $request->boolean('inbox');
            $selectedId = $request->integer('selected');
            $conversations = $this->conversationsFor($user, $inbox)->get();
            $payload['threads'] = view('chat.threads', compact('user', 'conversations', 'inbox', 'selectedId', 'unreadCounts'))->render();
        }

        return response()->json($payload)->header('Cache-Control', 'no-store');
    }

    public function read(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        $request->validate([
            'through' => ['required', 'integer', 'min:1', Rule::exists('messages', 'id')->where('conversation_id', $conversation->id)],
        ]);

        $this->recordRead($conversation, $request->user()->id, $request->integer('through'));

        return response()->noContent();
    }

    public function start(Request $request, Place $place)
    {
        $user = $request->user();
        abort_unless($place->status === 'approved', 404);
        abort_if($user->id === $place->user_id, 403, 'Open Your Place to read incoming messages.');

        return redirect()->route('chat.show', $place->startConversation($user));
    }

    public function review(Request $request, Place $place)
    {
        $user = $request->user();
        abort_unless($user->id === $place->user_id || $user->isAdmin(), 403);
        $admin = $user->isAdmin() ? $user : User::where('role', 'admin')->oldest('id')->first();
        if (! $admin) {
            return back()->withErrors(['review' => 'The Helpie team is unavailable at the moment.']);
        }

        $chat = $place->conversations()->firstOrCreate([
            'visitor_id' => $place->user_id,
            'recipient_id' => $admin->id,
            'kind' => 'review',
        ]);

        return redirect()->route('chat.show', $chat);
    }

    public function history(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        $request->validate(['after' => 'nullable|integer|min:0', 'before' => 'nullable|integer|min:1']);
        $query = $conversation->messages();
        if ($request->filled('before')) {
            $messages = $query->where('id', '<', $request->integer('before'))->latest('id')
                ->limit(100)->get()->reverse()->values();
        } else {
            $messages = $query->where('id', '>', $request->integer('after'))->oldest('id')->limit(100)->get();
        }

        return response()->json($messages->map->payload());
    }

    public function send(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        $data = $request->validate(['body' => 'required|string|max:2000']);

        $message = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);
        $conversation->touch();
        $payload = $message->payload() + [
            'conversation_id' => $conversation->id,
            'url' => route('chat.show', $conversation),
        ];

        try {
            event(new ChatUpdate([$conversation->visitor_id, $conversation->recipient_id], 'message', $payload));
        } catch (Throwable $error) {
            report($error);
        }

        return response()->json($payload, 201);
    }

    public function signal(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        $this->authorizeParticipant($request, $conversation);
        $data = $request->validate([
            'callId' => 'required|uuid',
            'type' => 'required|in:ring,accept,decline,offer,answer,ice,end',
            'mode' => 'required_if:type,ring|nullable|in:audio,video',
            'sdp' => 'required_if:type,offer,answer|nullable|string|max:50000',
            'candidates' => 'required_if:type,ice|nullable|array|max:20',
            'candidates.*' => 'array:candidate,sdpMid,sdpMLineIndex,usernameFragment',
            'candidates.*.candidate' => 'nullable|string|max:4000',
            'candidates.*.sdpMid' => 'nullable|string|max:100',
            'candidates.*.sdpMLineIndex' => 'nullable|integer|min:0|max:100',
            'candidates.*.usernameFragment' => 'nullable|string|max:100',
        ]);

        $peer = $conversation->peer($user->id);
        try {
            event(new ChatUpdate([$peer->id], 'call', $data + [
                'conversation' => $conversation->id,
                'name' => $conversation->labelFor($peer->id),
            ]));
        } catch (Throwable $error) {
            report($error);
            abort(503, 'The live call service is temporarily unavailable.');
        }

        return response()->noContent();
    }

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->hasParticipant($request->user()->id), 403);
    }

    private function conversationsFor(User $user, bool $inbox): Builder
    {
        $query = Conversation::friendsFor($user->id);
        if ($inbox && $user->place) {
            $query->where('place_id', $user->place->id)->where('kind', 'place')->where('recipient_id', $user->id);
        }

        return $query;
    }

    private function unreadCounts(User $user): Collection
    {
        return $user->unreadMessages()->selectRaw('conversation_id, COUNT(*) AS total')
            ->groupBy('conversation_id')->pluck('total', 'conversation_id');
    }

    private function recordRead(Conversation $conversation, int $userId, int $through): void
    {
        $updated = $conversation->messages()->unreadIncoming($userId)->where('id', '<=', $through)
            ->update(['read_at' => now()]);
        if (! $updated) {
            return;
        }

        try {
            event(new ChatUpdate([$userId], 'read', ['conversation_id' => $conversation->id]));
        } catch (Throwable $error) {
            report($error);
        }
    }
}
