<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'variant_name',
        'attributes_id',
        'quantity',
        'notes'
    ];

    protected $casts = [
        'order_id' => 'integer',
        'product_id' => 'integer',
        'attributes_id' => 'array',
        'quantity' => 'integer'
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get selected product attributes.
     */
    public function attributeRecords()
    {
        return ProductAttribute::whereIn(
            'id',
            $this->attributes_id ?? []
        )->get();
    }
}
