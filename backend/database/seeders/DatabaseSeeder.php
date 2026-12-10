<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Remplit la base avec un jeu de données réaliste et COHÉRENT.
     *
     * Ordre d'insertion (respecte les clés étrangères) :
     *   1. users      (comptes de démo / admin)
     *   2. categories
     *   3. products   (dépendent des catégories)
     *   4. customers
     *   5. orders     (dépendent des clients)
     *   6. order_items (dépendent des commandes ET des produits)
     */
    public function run(): void
    {
        // ---------------------------------------------------------------- USERS
        // On protège le "truncate" pour pouvoir relancer le seeder sans doublons.
        User::query()->delete();

        User::create([
            'name' => 'Admin Boutique',
            'email' => 'admin@boutique.test',
            'password' => bcrypt('password'),
        ]);

        $this->command->info('✔ 1 administrateur créé (admin@boutique.test / password)');

        // ----------------------------------------------------------- CATEGORIES
        // 8 catégories, noms fixes pour un rendu propre dans le front.
        $categoryNames = [
            'Téléphones' => 'Smartphones et téléphones mobiles de toutes marques.',
            'Ordinateurs' => 'Portables, bureaux et stations de travail.',
            'Accessoires' => 'Souris, claviers, chargeurs et câbles.',
            'Audio' => 'Casques, écouteurs et enceintes.',
            'Gaming' => 'Consoles, manettes et matériel de jeu.',
            'Maison connectée' => 'Objets connectés pour la maison.',
            'Photo & Vidéo' => 'Appareils photo, caméras et drones.',
            'Réseau' => 'Routeurs, switchs et répéteurs Wi-Fi.',
        ];

        $categories = collect($categoryNames)->map(function (string $description, string $name) {
            return Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $description,
                'image_url' => 'https://picsum.photos/seed/'.Str::slug($name).'/600/400',
            ]);
        });

        $this->command->info('✔ '.$categories->count().' catégories créées');

        // ------------------------------------------------------------- PRODUITS
        // 60 produits répartis sur les 8 catégories, prix FCFA réalistes.
        $catalog = [
            // [nom, catégorie, prix en FCFA, stock]
            ['iPhone 15 128 Go', 'Téléphones', 645000, 12],
            ['Samsung Galaxy S24', 'Téléphones', 520000, 18],
            ['Xiaomi Redmi Note 13', 'Téléphones', 145000, 40],
            ['Tecno Camon 20', 'Téléphones', 98000, 55],
            ['Infinix Hot 40i', 'Téléphones', 78000, 60],
            ['Itel A70', 'Téléphones', 45000, 80],
            ['Google Pixel 8a', 'Téléphones', 430000, 8],
            ['Samsung Galaxy A15', 'Téléphones', 132000, 35],

            ['MacBook Air M3 13"', 'Ordinateurs', 1150000, 5],
            ['HP Pavilion 15', 'Ordinateurs', 485000, 10],
            ['Lenovo IdeaPad 3', 'Ordinateurs', 310000, 15],
            ['Asus VivoBook 14', 'Ordinateurs', 365000, 9],
            ['Dell Latitude 5420', 'Ordinateurs', 395000, 7],
            ['Acer Aspire 5', 'Ordinateurs', 340000, 11],
            ['MacBook Pro 14" M3', 'Ordinateurs', 1980000, 3],
            ['Chuwi HeroBook Pro', 'Ordinateurs', 165000, 20],

            ['Souris Logitech MX Master 3', 'Accessoires', 62000, 25],
            ['Clavier Keychron K2', 'Accessoires', 78000, 14],
            ['Chargeur rapide Anker 65W', 'Accessoires', 18500, 90],
            ['Batterie externe 20000mAh', 'Accessoires', 24000, 70],
            ['Câble USB-C 2m', 'Accessoires', 4500, 200],
            ['Housse MacBook 14"', 'Accessoires', 15000, 45],
            ['Souris sans fil Logitech M185', 'Accessoires', 9500, 110],
            ['Hub USB-C 7 en 1', 'Accessoires', 22000, 38],

            ['Casque Sony WH-1000XM5', 'Audio', 285000, 12],
            ['AirPods Pro 2', 'Audio', 195000, 20],
            ['JBL Flip 6', 'Audio', 72000, 30],
            ['Enceinte Marshall Emberton', 'Audio', 98000, 16],
            ['Casque JBL Tune 510BT', 'Audio', 26000, 60],
            ['Écouteurs Xiaomi Buds 4', 'Audio', 21000, 75],
            ['Barre de son Samsung HW-B550', 'Audio', 165000, 8],
            ['Micro Rode Wireless GO', 'Audio', 145000, 6],

            ['PlayStation 5 Slim', 'Gaming', 520000, 6],
            ['Xbox Series S', 'Gaming', 310000, 9],
            ['Manette PS5 DualSense', 'Gaming', 65000, 22],
            ['Nintendo Switch OLED', 'Gaming', 285000, 10],
            ['Casque gaming HyperX Cloud II', 'Gaming', 58000, 18],
            ['Chaise gaming DXRacer', 'Gaming', 215000, 5],
            ['Clavier Razer BlackWidow', 'Gaming', 89000, 12],
            ['Souris Razer DeathAdder', 'Gaming', 42000, 26],

            ['Ampoule connectée Philips Hue', 'Maison connectée', 28000, 50],
            ['Caméra Ring Indoor', 'Maison connectée', 65000, 20],
            ['Prise connectée TP-Link', 'Maison connectée', 12500, 85],
            ['Robot aspirateur Xiaomi', 'Maison connectée', 185000, 7],
            ['Google Nest Mini', 'Maison connectée', 42000, 33],
            ['Thermostat connecté', 'Maison connectée', 78000, 9],
            ['Capteur de porte Aqara', 'Maison connectée', 11000, 64],

            ['Canon EOS 250D', 'Photo & Vidéo', 480000, 6],
            ['Sony Alpha ZV-E10', 'Photo & Vidéo', 620000, 4],
            ['GoPro Hero 12', 'Photo & Vidéo', 350000, 8],
            ['DJI Mini 3', 'Photo & Vidéo', 420000, 5],
            ['Trépied Manfrotto', 'Photo & Vidéo', 58000, 15],
            ['Carte SD 128 Go', 'Photo & Vidéo', 14000, 95],
            ['Ring light LED 26cm', 'Photo & Vidéo', 18000, 40],
            ['Stabilisateur DJI OM 5', 'Photo & Vidéo', 92000, 11],

            ['Routeur Wi-Fi 6 TP-Link', 'Réseau', 45000, 28],
            ['Répéteur Wi-Fi Mesh', 'Réseau', 32000, 35],
            ['Switch 8 ports Gigabit', 'Réseau', 26000, 20],
            ['Câble Ethernet 10m', 'Réseau', 6500, 120],
            ['Point d\'accès Ubiquiti', 'Réseau', 88000, 10],
            ['Modem 4G LTE', 'Réseau', 54000, 18],
        ];

        $products = collect($catalog)->map(function (array $row) use ($categories) {
            [$name, $categoryName, $priceFcfa, $stock] = $row;
            $category = $categories->firstWhere('name', $categoryName);

            return Product::create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
                'description' => $name.' — produit neuf, garanti 12 mois. Livraison disponible à Cotonou sous 24 h.',
                // Le FCFA n'a pas de centimes : on stocke en "centimes" pour rester
                // compatible avec les paiements et on affiche le tout en FCFA.
                'price_cents' => $priceFcfa * 100,
                'stock' => $stock,
                'image_url' => 'https://picsum.photos/seed/'.Str::slug($name).'/600/600',
                'is_active' => $stock > 0,
            ]);
        });

        $this->command->info('✔ '.$products->count().' produits créés');

        // ------------------------------------------------------------- CLIENTS
        $customers = Customer::factory()->count(40)->create();
        $this->command->info('✔ '.$customers->count().' clients créés');

        // ------------------------------------------------------------ COMMANDES
        // On construit 120 commandes cohérentes : au moins 1 ligne, total exact,
        // et on décrémente le stock des produits achetés.
        $statuses = ['pending', 'paid', 'shipped', 'delivered', 'delivered', 'delivered', 'cancelled'];

        DB::transaction(function () use ($customers, $products, $statuses) {
            for ($i = 1; $i <= 120; $i++) {
                $customer = $customers->random();

                $order = Order::create([
                    'reference' => 'CMD-2026-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                    'customer_id' => $customer->id,
                    'status' => fake()->randomElement($statuses),
                    'total_cents' => 0,
                    'shipping_address' => fake()->streetAddress().', '.$customer->city,
                    'notes' => fake()->boolean(20) ? fake()->sentence() : null,
                    'placed_at' => fake()->dateTimeBetween('-8 months', 'now'),
                ]);

                // Entre 1 et 4 lignes de commande, produits distincts.
                $lines = fake()->numberBetween(1, 4);
                $picked = $products->random($lines);
                $total = 0;

                foreach ($picked as $product) {
                    $quantity = fake()->numberBetween(1, 3);

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_price_cents' => $product->price_cents,
                    ]);

                    $total += $quantity * $product->price_cents;

                    // Une commande annulée ne consomme pas de stock.
                    if ($order->status !== 'cancelled') {
                        $product->decrement('stock', min($quantity, $product->stock));
                    }
                }

                $order->update(['total_cents' => $total]);
            }
        });

        $this->command->info('✔ 120 commandes + leurs lignes créées (totaux et stocks cohérents)');
        $this->command->newLine();
        $this->command->info('🎉 Base de données prête !');
        $this->command->table(
            ['Table', 'Nombre de lignes'],
            [
                ['users', User::count()],
                ['categories', Category::count()],
                ['products', Product::count()],
                ['customers', Customer::count()],
                ['orders', Order::count()],
                ['order_items', OrderItem::count()],
            ]
        );
    }
}
