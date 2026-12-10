<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    /** Statuts possibles d'une commande (whitelist utilisée par la validation). */
    public const STATUSES = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];

    protected $fillable = [
        'reference',
        'customer_id',
        'status',
        'total_cents',
        'shipping_address',
        'notes',
        'placed_at',
    ];

    protected $casts = [
        'total_cents' => 'integer',
        'placed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Recalcule total_cents à partir des lignes de commande. */
    public function recalculateTotal(): void
    {
        $this->total_cents = $this->items()->sum(\DB::raw('quantity * unit_price_cents'));
        $this->save();
    }
}
