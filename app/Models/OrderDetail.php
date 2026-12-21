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
        'attributes',
        'quantity',
        'notes',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'product_id' => 'integer',
        'attributes' => 'array',
        'quantity' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeRecords()
    {
        $attributes = $this->getAttribute('attributes') ?? [];

        $ids = collect($attributes)
            ->filter(fn($value) => is_numeric($value))
            ->values();

        return ProductAttribute::whereIn('id', $ids)->get();
    }
}
