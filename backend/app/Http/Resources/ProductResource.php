<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price_cents' => $this->price_cents,
            // Prix déjà formaté côté serveur : le front n'a plus qu'à l'afficher.
            'price_formatted' => $this->price,
            'stock' => $this->stock,
            'in_stock' => $this->stock > 0,
            'image_url' => $this->image_url,
            'is_active' => $this->is_active,
            'category_id' => $this->category_id,
            // Relation imbriquée : seulement si elle a été chargée (with('category'))
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
