<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** GET /api/orders?status=&customer_id=&search=&per_page= */
    public function index(Request $request)
    {
        $orders = Order::query()
            ->with(['customer', 'items.product'])
            ->withCount('items')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'ilike', $search)
                        ->orWhereHas('customer', fn ($c) => $c
                            ->where('first_name', 'ilike', $search)
                            ->orWhere('last_name', 'ilike', $search));
                });
            })
            ->orderByDesc('placed_at')
            ->paginate(min($request->integer('per_page', 10), 100))
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    /** GET /api/orders/{order} */
    public function show(Order $order): OrderResource
    {
        $order->load(['customer', 'items.product']);

        return new OrderResource($order);
    }

    /**
     * POST /api/orders
     * Crée une commande + ses lignes dans une transaction.
     * Le prix unitaire est TOUJOURS lu en base, jamais envoyé par le client
     * (sinon n'importe qui pourrait commander à 1 FCFA).
     */
    public function store(StoreOrderRequest $request): OrderResource
    {
        $data = $request->validated();

        $order = DB::transaction(function () use ($data) {
            $order = Order::create([
                'reference' => 'CMD-'.now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3))),
                'customer_id' => $data['customer_id'],
                'status' => $data['status'] ?? 'pending',
                'shipping_address' => $data['shipping_address'] ?? null,
                'notes' => $data['notes'] ?? null,
                'placed_at' => $data['placed_at'] ?? now(),
                'total_cents' => 0,
            ]);

            $total = 0;
            $products = Product::whereIn('id', collect($data['items'])->pluck('product_id'))->get()->keyBy('id');

            foreach ($data['items'] as $item) {
                $product = $products[$item['product_id']];

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price_cents' => $product->price_cents,
                ]);

                $total += $item['quantity'] * $product->price_cents;
                $product->decrement('stock', min($item['quantity'], $product->stock));
            }

            $order->update(['total_cents' => $total]);

            return $order;
        });

        return new OrderResource($order->load(['customer', 'items.product']));
    }

    /** PATCH /api/orders/{order}/status */
    public function updateStatus(Request $request, Order $order): OrderResource
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        $order->update($data);

        return new OrderResource($order->load(['customer', 'items.product']));
    }

    /** DELETE /api/orders/{order} */
    public function destroy(Order $order)
    {
        $order->delete(); // les order_items partent en cascade

        return response()->noContent();
    }
}
