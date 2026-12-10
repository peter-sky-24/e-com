<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    /**
     * GET /api/stats
     * Un seul appel = toutes les cartes du dashboard.
     * On évite ainsi 6 requêtes HTTP côté React.
     */
    public function index()
    {
        $revenue = Order::query()
            ->whereIn('status', ['paid', 'shipped', 'delivered'])
            ->sum('total_cents');

        return response()->json([
            'products' => [
                'total' => Product::count(),
                'active' => Product::where('is_active', true)->count(),
                'out_of_stock' => Product::where('stock', 0)->count(),
                'stock_value_cents' => (int) Product::sum(DB::raw('stock * price_cents')),
            ],
            'categories' => Category::count(),
            'customers' => Customer::count(),
            'orders' => [
                'total' => Order::count(),
                'pending' => Order::where('status', 'pending')->count(),
                'revenue_cents' => (int) $revenue,
            ],
            'top_products' => OrderItem::query()
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->selectRaw('products.id, products.name, SUM(order_items.quantity) as units_sold, SUM(order_items.quantity * order_items.unit_price_cents) as revenue_cents')
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('units_sold')
                ->limit(5)
                ->get(),
            'revenue_by_month' => Order::query()
                ->selectRaw("to_char(placed_at, 'YYYY-MM') as month, SUM(total_cents) as revenue_cents, COUNT(*) as orders_count")
                ->whereNotNull('placed_at')
                ->whereIn('status', ['paid', 'shipped', 'delivered'])
                ->groupBy('month')
                ->orderBy('month')
                ->get(),
        ]);
    }
}
