<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $query = Listing::with(['seller', 'product.category', 'region'])
            ->where('status', 'active');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('product', fn ($q) => $q->where('category_id', $request->category_id));
        }

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->region_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        if ($request->filled('min_price')) {
            $query->where('price_per_unit', '>=', $request->min_price);
        }

        if ($request->filled('max_price')) {
            $query->where('price_per_unit', '<=', $request->max_price);
        }

        $sort = $request->get('sort', 'recent');
        match ($sort) {
            'price_asc' => $query->orderBy('price_per_unit', 'asc'),
            'price_desc' => $query->orderBy('price_per_unit', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        return response()->json($query->paginate(12));
    }

    public function show(Listing $listing)
    {
        return response()->json(
            $listing->load(['seller.region', 'product.category', 'region'])
        );
    }

    public function myListings(Request $request)
    {
        return response()->json(
            $request->user()->listings()->with(['product.category', 'region'])
                ->orderBy('created_at', 'desc')->paginate(12)
        );
    }

    public function store(Request $request)
    {
        if (! $request->user()->isProducteur()) {
            return response()->json(['message' => 'Seuls les producteurs peuvent publier des produits.'], 403);
        }

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'region_id' => 'nullable|exists:regions,id',
            'quantity_available' => 'required|numeric|min:0.01',
            'unit' => 'required|string|max:20',
            'price_per_unit' => 'required|numeric|min:0.01',
            'description' => 'nullable|string',
            'images' => 'nullable|array',
            'harvest_date' => 'nullable|date',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $data['user_id'] = $request->user()->id;
        $data['region_id'] = $data['region_id'] ?? $request->user()->region_id;
        $data['latitude'] = $data['latitude'] ?? $request->user()->latitude;
        $data['longitude'] = $data['longitude'] ?? $request->user()->longitude;

        $listing = Listing::create($data);

        return response()->json($listing->load(['product.category', 'region']), 201);
    }

    public function update(Request $request, Listing $listing)
    {
        if ($listing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $data = $request->validate([
            'quantity_available' => 'sometimes|numeric|min:0',
            'unit' => 'sometimes|string|max:20',
            'price_per_unit' => 'sometimes|numeric|min:0.01',
            'description' => 'nullable|string',
            'images' => 'nullable|array',
            'harvest_date' => 'nullable|date',
            'status' => 'sometimes|in:active,sold_out,inactive',
        ]);

        $listing->update($data);

        return response()->json($listing->load(['product.category', 'region']));
    }

    public function destroy(Request $request, Listing $listing)
    {
        if ($listing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $listing->delete();

        return response()->json(['message' => 'Annonce supprimée.']);
    }

    public function producersMap(Request $request)
    {
        $query = \App\Models\User::where('role', 'producteur')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with(['region', 'listings' => fn ($q) => $q->where('status', 'active')->with('product')]);

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->region_id);
        }

        return response()->json($query->get());
    }
}