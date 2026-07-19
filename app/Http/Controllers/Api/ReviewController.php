<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Order $order)
    {
        $user = $request->user();

        if ($order->status !== 'completed') {
            return response()->json(['message' => 'La commande doit être terminée pour laisser un avis.'], 422);
        }

        if ($order->buyer_id !== $user->id && $order->seller_id !== $user->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $revieweeId = $order->buyer_id === $user->id ? $order->seller_id : $order->buyer_id;

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $review = Review::updateOrCreate(
            ['order_id' => $order->id, 'reviewer_id' => $user->id],
            [
                'reviewee_id' => $revieweeId,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]
        );

        $reviewee = \App\Models\User::find($revieweeId);
        $agg = Review::where('reviewee_id', $revieweeId);
        $reviewee->update([
            'rating_avg' => round($agg->avg('rating'), 2),
            'rating_count' => $agg->count(),
        ]);

        return response()->json($review->load(['reviewer', 'reviewee']), 201);
    }

    public function forUser(\App\Models\User $user)
    {
        return response()->json(
            Review::where('reviewee_id', $user->id)->with('reviewer')->orderBy('created_at', 'desc')->paginate(10)
        );
    }
}