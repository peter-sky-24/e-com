<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'status' => ['sometimes', Rule::in(Order::STATUSES)],
            'shipping_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'placed_at' => ['nullable', 'date'],

            // Tableau de lignes : obligatoire, au moins une ligne
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Une commande doit contenir au moins un produit.',
            'items.*.product_id.exists' => "Un des produits sélectionnés n'existe pas.",
            'items.*.quantity.min' => 'La quantité doit être au minimum de 1.',
        ];
    }
}
