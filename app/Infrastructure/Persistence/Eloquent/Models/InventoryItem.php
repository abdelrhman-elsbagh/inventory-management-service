<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasFactory;

    protected $table = 'inventory_items';

    protected static function newFactory()
    {
        return \Database\Factories\InventoryItemFactory::new();
    }

    protected $fillable = [
        'name',
        'sku',
        'price_cents',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'inventory_item_id');
    }
}

