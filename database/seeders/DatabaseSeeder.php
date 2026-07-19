<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Listing;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // --- Régions (départements du Bénin, avec coordonnées approx) ---
        $regionsData = [
            ['name' => 'Atlantique', 'department' => 'Atlantique', 'latitude' => 6.5, 'longitude' => 2.28],
            ['name' => 'Littoral (Cotonou)', 'department' => 'Littoral', 'latitude' => 6.3703, 'longitude' => 2.3912],
            ['name' => 'Ouémé', 'department' => 'Ouémé', 'latitude' => 6.4833, 'longitude' => 2.6167],
            ['name' => 'Zou', 'department' => 'Zou', 'latitude' => 7.2, 'longitude' => 2.05],
            ['name' => 'Borgou', 'department' => 'Borgou', 'latitude' => 9.3372, 'longitude' => 2.6303],
            ['name' => 'Atacora', 'department' => 'Atacora', 'latitude' => 10.7, 'longitude' => 1.5],
            ['name' => 'Mono', 'department' => 'Mono', 'latitude' => 6.5833, 'longitude' => 1.7667],
            ['name' => 'Couffo', 'department' => 'Couffo', 'latitude' => 6.9667, 'longitude' => 1.8],
            ['name' => 'Collines', 'department' => 'Collines', 'latitude' => 7.9, 'longitude' => 2.35],
            ['name' => 'Plateau', 'department' => 'Plateau', 'latitude' => 7.0, 'longitude' => 2.6167],
        ];
        $regions = collect($regionsData)->map(fn ($r) => Region::create($r));

        // --- Catégories & produits agricoles typiques du Bénin ---
        $catalog = [
            'Céréales' => [
                ['name' => 'Maïs', 'unit' => 'kg'],
                ['name' => 'Riz local', 'unit' => 'kg'],
                ['name' => 'Sorgho', 'unit' => 'kg'],
            ],
            'Cultures industrielles' => [
                ['name' => 'Coton', 'unit' => 'kg'],
                ['name' => 'Anacarde (noix de cajou)', 'unit' => 'kg'],
                ['name' => 'Soja', 'unit' => 'kg'],
            ],
            'Fruits' => [
                ['name' => 'Ananas', 'unit' => 'kg'],
                ['name' => 'Mangue', 'unit' => 'kg'],
                ['name' => 'Banane', 'unit' => 'régime'],
            ],
            'Légumes' => [
                ['name' => 'Tomate', 'unit' => 'kg'],
                ['name' => 'Piment', 'unit' => 'kg'],
                ['name' => 'Gombo', 'unit' => 'kg'],
                ['name' => 'Oignon', 'unit' => 'kg'],
            ],
            'Tubercules' => [
                ['name' => 'Igname', 'unit' => 'kg'],
                ['name' => 'Manioc', 'unit' => 'kg'],
            ],
        ];

        $products = collect();
        foreach ($catalog as $catName => $items) {
            $category = Category::create([
                'name' => $catName,
                'slug' => Str::slug($catName),
            ]);
            foreach ($items as $item) {
                $products->push(Product::create([
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'slug' => Str::slug($item['name']).'-'.Str::random(4),
                    'default_unit' => $item['unit'],
                    'description' => "Produit agricole béninois : {$item['name']}.",
                ]));
            }
        }
        

        // --- Admin ---
        User::create([
            'name' => 'Admin AgriConnect',
            'email' => 'admin@agriconnect.bj',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'phone' => '+229 90000000',
        ]);

        // --- Producteurs de démonstration ---
        $producteurNames = [
            'Kokou Adjovi', 'Bio Idrissou', 'Chantal Houngbédji', 'Moussa Alassane',
            'Rachidatou Sanni', 'Pascal Zinsou', 'Aïssatou Baba', 'Damien Agossou',
        ];
        $producteurs = collect();
        foreach ($producteurNames as $name) {
            $region = $regions->random();
            $producteurs->push(User::create([
                'name' => $name,
                'email' => Str::slug($name).'@agriconnect.bj',
                'password' => Hash::make('password'),
                'role' => 'producteur',
                'phone' => '+229 9'.rand(1000000, 9999999),
                'address' => 'Village de '.$region->name,
                'region_id' => $region->id,
                'latitude' => $region->latitude + (rand(-30, 30) / 1000),
                'longitude' => $region->longitude + (rand(-30, 30) / 1000),
                'bio' => "Producteur agricole basé dans la région {$region->name}, spécialisé dans plusieurs cultures vivrières et industrielles.",
            ]));
        }

        // --- Acheteurs de démonstration ---
        $acheteurNames = [
            ['name' => 'Restaurant Le Bénin Doré', 'type' => 'restaurateur'],
            ['name' => 'Grossiste Dantokpa Fresh', 'type' => 'grossiste'],
            ['name' => 'Fatima Aroussi', 'type' => 'particulier'],
            ['name' => 'Supermarché Marina Market', 'type' => 'grossiste'],
            ['name' => 'Chef Yves Comlan', 'type' => 'restaurateur'],
        ];
        $acheteurs = collect();
        foreach ($acheteurNames as $a) {
            $region = $regions->random();
            $acheteurs->push(User::create([
                'name' => $a['name'],
                'email' => Str::slug($a['name']).'@agriconnect.bj',
                'password' => Hash::make('password'),
                'role' => 'acheteur',
                'buyer_type' => $a['type'],
                'company_name' => $a['type'] !== 'particulier' ? $a['name'] : null,
                'phone' => '+229 9'.rand(1000000, 9999999),
                'region_id' => $region->id,
                'latitude' => $region->latitude,
                'longitude' => $region->longitude,
            ]));
        }

        // --- Annonces (listings) des producteurs ---
        $listings = collect();
        foreach ($producteurs as $producteur) {
            $nbListings = rand(2, 4);
            $randomProducts = $products->random($nbListings);
            foreach ($randomProducts as $product) {
                $basePrice = $this->basePriceFor($product->name);
                $listings->push(Listing::create([
                    'user_id' => $producteur->id,
                    'product_id' => $product->id,
                    'region_id' => $producteur->region_id,
                    'quantity_available' => rand(50, 2000),
                    'unit' => $product->default_unit,
                    'price_per_unit' => $basePrice + rand(-50, 50),
                    'description' => "{$product->name} de qualité, récolté récemment. Livraison possible dans la région {$producteur->region->name}.",
                    'harvest_date' => now()->subDays(rand(1, 30)),
                    'latitude' => $producteur->latitude,
                    'longitude' => $producteur->longitude,
                    'status' => 'active',
                ]));
            }
        }

        // --- Historique de prix (90 derniers jours) par produit et région ---
        foreach ($products as $product) {
            $base = $this->basePriceFor($product->name);
            foreach ($regions->random(4) as $region) {
                $price = $base;
                for ($d = 90; $d >= 0; $d -= 3) {
                    $price += rand(-15, 15);
                    $price = max(50, $price);
                    PriceHistory::create([
                        'product_id' => $product->id,
                        'region_id' => $region->id,
                        'price_per_unit' => $price,
                        'unit' => $product->default_unit,
                        'recorded_date' => now()->subDays($d)->toDateString(),
                        'source' => 'marche_officiel',
                    ]);
                }
            }
        }

        $this->command->info('Base de données AgriConnect Bénin peuplée avec succès.');
        $this->command->info('Connexion admin : admin@agriconnect.bj / password');
        $this->command->info('Connexion producteur : '.$producteurs->first()->email.' / password');
        $this->command->info('Connexion acheteur : '.$acheteurs->first()->email.' / password');
    }

    private function basePriceFor(string $name): int
    {
        return match (true) {
            str_contains($name, 'Coton') => 265,
            str_contains($name, 'Anacarde') => 600,
            str_contains($name, 'Maïs') => 180,
            str_contains($name, 'Riz') => 350,
            str_contains($name, 'Sorgho') => 150,
            str_contains($name, 'Soja') => 300,
            str_contains($name, 'Ananas') => 200,
            str_contains($name, 'Mangue') => 250,
            str_contains($name, 'Banane') => 1500,
            str_contains($name, 'Tomate') => 300,
            str_contains($name, 'Piment') => 800,
            str_contains($name, 'Gombo') => 400,
            str_contains($name, 'Oignon') => 350,
            str_contains($name, 'Igname') => 220,
            str_contains($name, 'Manioc') => 130,
            default => 250,
        };
    }
}