<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price_cents',
        'stock',
        'image_url',
        'is_active',
    ];

    protected $casts = [
        'price_cents' => 'integer',
        'stock' => 'integer',
        'is_active' => 'boolean',
    ];

    /** Un produit appartient à une catégorie. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relation many-to-many "côté pratique" : on peut demander à un produit
     * dans quelles commandes il apparaît.
     * (Ici on passe par le modèle pivot OrderItem.)
     */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items')
            ->withPivot(['quantity', 'unit_price_cents'])
            ->withTimestamps();
    }

    /** Scope réutilisable : ->available() */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('stock', '>', 0);
    }

    /**
     * Accessor : prix lisible en FCFA, ex. 64500000 centimes -> "645 000 FCFA"
     * (le FCFA n'a pas de sous-unité : on stocke en "centimes" pour rester
     * compatible avec les systèmes de paiement, mais on affiche sans décimales)
     */
    public function getPriceAttribute(): string
    {
        return number_format($this->price_cents / 100, 0, ',', ' ').' FCFA';
    }
}
