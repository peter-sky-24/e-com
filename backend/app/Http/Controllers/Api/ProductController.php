<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * GET /api/products
     * Filtres : search, category_id, min_price, max_price, in_stock, sort, per_page, page
     */
    public function index(Request $request)
    {
        $products = Product::query()
            ->with('category')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', $search)
                        ->orWhere('description', 'ilike', $search);
                });
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('min_price'), fn ($q) => $q->where('price_cents', '>=', $request->integer('min_price') * 100))
            ->when($request->filled('max_price'), fn ($q) => $q->where('price_cents', '<=', $request->integer('max_price') * 100))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
            ->when($request->filled('sort'), function ($query) use ($request) {
                match ($request->string('sort')->toString()) {
                    'price_asc' => $query->orderBy('price_cents'),
                    'price_desc' => $query->orderByDesc('price_cents'),
                    'name' => $query->orderBy('name'),
                    'newest' => $query->orderByDesc('created_at'),
                    default => $query->orderByDesc('id'),
                };
            }, fn ($q) => $q->orderByDesc('id'))
            ->paginate(min($request->integer('per_page', 12), 100))
            ->withQueryString(); // conserve les filtres dans les liens de pagination

        return ProductResource::collection($products);
    }

    /** GET /api/products/{product} */
    public function show(Product $product): ProductResource
    {
        $product->load('category');

        return new ProductResource($product);
    }

    /** POST /api/products */
    public function store(StoreProductRequest $request): ProductResource
    {
        $data = $request->validated();
        $data['slug'] ??= Str::slug($data['name']).'-'.Str::lower(Str::random(5));

        $product = Product::create($data)->load('category');

        return new ProductResource($product);
    }

    /** PUT/PATCH /api/products/{product} */
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        return new ProductResource($product->load('category'));
    }

    /** DELETE /api/products/{product} */
    public function destroy(Product $product)
    {
        $product->delete();

        return response()->noContent(); // 204
    }
}
