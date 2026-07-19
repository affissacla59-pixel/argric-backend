<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PriceHistory;
use Illuminate\Http\Request;

class PriceHistoryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'region_id' => 'nullable|exists:regions,id',
            'days' => 'nullable|integer|min:1|max:730',
        ]);

        $days = $request->get('days', 90);

        $query = PriceHistory::with('region')
            ->where('product_id', $request->product_id)
            ->where('recorded_date', '>=', now()->subDays($days));

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->region_id);
        }

        return response()->json($query->orderBy('recorded_date')->get());
    }

    public function summary(Request $request)
    {
        $query = PriceHistory::query()
            ->selectRaw('product_id, region_id, AVG(price_per_unit) as avg_price, MAX(recorded_date) as last_date')
            ->groupBy('product_id', 'region_id');

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->region_id);
        }

        return response()->json(
            $query->with(['product', 'region'])->get()
        );
    }
}