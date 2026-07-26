<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    private function checkAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Accès réservé aux administrateurs.');
    }

    public function stats(Request $request)
    {
        $this->checkAdmin($request);

        return response()->json([
            'total_users' => User::count(),
            'total_producteurs' => User::where('role', 'producteur')->count(),
            'total_acheteurs' => User::where('role', 'acheteur')->count(),
            'total_listings' => Listing::count(),
            'active_listings' => Listing::where('status', 'active')->count(),
            'total_orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'completed_orders' => Order::where('status', 'completed')->count(),
            'total_revenue' => Order::where('status', 'completed')->sum('total_price'),
        ]);
    }

    public function users(Request $request)
    {
        $this->checkAdmin($request);
        $query = User::with('region')->orderBy('created_at', 'desc');

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        return response()->json($query->paginate(15));
    }

    public function deleteUser(Request $request, User $user)
    {
        $this->checkAdmin($request);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }

    public function listings(Request $request)
    {
        $this->checkAdmin($request);
        return response()->json(
            Listing::with(['seller', 'product.category', 'region'])->orderBy('created_at', 'desc')->paginate(15)
        );
    }

    public function deleteListing(Request $request, Listing $listing)
    {
        $this->checkAdmin($request);
        $listing->delete();
        return response()->json(['message' => 'Annonce supprimée.']);
    }

    public function orders(Request $request)
    {
        $this->checkAdmin($request);
        return response()->json(
            Order::with(['listing.product', 'buyer', 'seller'])->orderBy('created_at', 'desc')->paginate(15)
        );
    }
}