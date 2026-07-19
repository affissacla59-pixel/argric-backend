<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function conversations(Request $request)
    {
        $user = $request->user();

        $conversations = Conversation::where('buyer_id', $user->id)
            ->orWhere('seller_id', $user->id)
            ->with(['buyer', 'seller', 'listing.product', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->orderByDesc('last_message_at')
            ->get();

        return response()->json($conversations);
    }

    public function startConversation(Request $request)
    {
        $data = $request->validate([
            'seller_id' => 'required|exists:users,id',
            'listing_id' => 'nullable|exists:listings,id',
        ]);

        $buyer = $request->user();

        if ($data['seller_id'] == $buyer->id) {
            return response()->json(['message' => 'Impossible de démarrer une conversation avec vous-même.'], 422);
        }

        $conversation = Conversation::firstOrCreate([
            'buyer_id' => $buyer->id,
            'seller_id' => $data['seller_id'],
            'listing_id' => $data['listing_id'] ?? null,
        ], [
            'last_message_at' => now(),
        ]);

        return response()->json($conversation->load(['buyer', 'seller', 'listing.product']));
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $this->authorizeAccess($request, $conversation);

        $conversation->messages()->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(
            $conversation->load(['messages.sender', 'buyer', 'seller', 'listing.product'])
        );
    }

    public function sendMessage(Request $request, Conversation $conversation)
    {
        $this->authorizeAccess($request, $conversation);

        $data = $request->validate(['body' => 'required|string|max:5000']);

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json($message->load('sender'), 201);
    }

    private function authorizeAccess(Request $request, Conversation $conversation): void
    {
        $userId = $request->user()->id;
        abort_unless($conversation->buyer_id === $userId || $conversation->seller_id === $userId, 403, 'Non autorisé.');
    }
}