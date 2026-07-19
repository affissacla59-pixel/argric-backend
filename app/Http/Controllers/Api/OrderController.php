<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Order;
use App\Models\PriceHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function myPurchases(Request $request)
    {
        return response()->json(
            $request->user()->purchases()->with(['listing.product', 'seller'])
                ->orderBy('created_at', 'desc')->paginate(10)
        );
    }

    public function mySales(Request $request)
    {
        return response()->json(
            $request->user()->sales()->with(['listing.product', 'buyer'])
                ->orderBy('created_at', 'desc')->paginate(10)
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'listing_id' => 'required|exists:listings,id',
            'quantity' => 'required|numeric|min:0.01',
            'delivery_address' => 'nullable|string',
            'note' => 'nullable|string',
        ]);

        $listing = Listing::findOrFail($data['listing_id']);

        if ($listing->status !== 'active') {
            return response()->json(['message' => "Cette annonce n'est plus disponible."], 422);
        }

        if ($listing->user_id === $request->user()->id) {
            return response()->json(['message' => 'Vous ne pouvez pas commander votre propre produit.'], 422);
        }

        if ($data['quantity'] > $listing->quantity_available) {
            return response()->json(['message' => 'Quantité demandée supérieure au stock disponible.'], 422);
        }

        $order = Order::create([
            'reference' => 'CMD-'.strtoupper(Str::random(8)),
            'listing_id' => $listing->id,
            'buyer_id' => $request->user()->id,
            'seller_id' => $listing->user_id,
            'quantity' => $data['quantity'],
            'unit' => $listing->unit,
            'unit_price' => $listing->price_per_unit,
            'total_price' => $data['quantity'] * $listing->price_per_unit,
            'delivery_address' => $data['delivery_address'] ?? null,
            'note' => $data['note'] ?? null,
            'status' => 'pending',
        ]);

        $remaining = $listing->quantity_available - $data['quantity'];
        $listing->update([
            'quantity_available' => $remaining,
            'status' => $remaining <= 0 ? 'sold_out' : 'active',
        ]);

        return response()->json($order->load(['listing.product', 'seller']), 201);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:confirmed,shipped,completed,cancelled',
        ]);

        $user = $request->user();
        if ($order->seller_id !== $user->id && $order->buyer_id !== $user->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        if (in_array($data['status'], ['confirmed', 'shipped']) && $order->seller_id !== $user->id) {
            return response()->json(['message' => 'Seul le vendeur peut effectuer cette action.'], 403);
        }

        $order->update(['status' => $data['status']]);

        if ($data['status'] === 'cancelled') {
            $listing = $order->listing;
            $listing->update([
                'quantity_available' => $listing->quantity_available + $order->quantity,
                'status' => 'active',
            ]);
        }

        if ($data['status'] === 'completed') {
            PriceHistory::create([
                'product_id' => $order->listing->product_id,
                'region_id' => $order->listing->region_id,
                'price_per_unit' => $order->unit_price,
                'unit' => $order->unit,
                'recorded_date' => now()->toDateString(),
                'source' => 'transaction',
            ]);
        }

        return response()->json($order->load(['listing.product', 'seller', 'buyer']));
    }

    public function show(Request $request, Order $order)
    {
        $user = $request->user();
        if ($order->seller_id !== $user->id && $order->buyer_id !== $user->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        return response()->json($order->load(['listing.product', 'seller', 'buyer', 'review']));
    }
}