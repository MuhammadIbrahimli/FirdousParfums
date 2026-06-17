<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['bottle_design_id', 'volume_ml', 'bottle_price', 'stock'])]
class BottleVariant extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'volume_ml' => 'int',
            'bottle_price' => 'decimal:2',
            'stock' => 'int',
            'is_in_stock' => 'bool',
        ];
    }

    /**
     * @return BelongsTo<BottleDesign, $this>
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(BottleDesign::class, 'bottle_design_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Waitlist, $this>
     */
    public function waitlists(): HasMany
    {
        return $this->hasMany(Waitlist::class);
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isInStock(): Attribute
    {
        return Attribute::get(fn (): bool => $this->stock > 0);
    }
}
