<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'product_variants';

    protected $fillable = [
        'product_id',
        'brand_id',
        'product_attributes',
        'sku',
        'barcode',
        'price',
        'stock_quantity',
        'specifications',
        'status',
        'sort_order',
        'deleted_at'
    ];

    protected $casts = [
        'product_id' => 'integer',


        'price' => 'decimal:2',

        'stock_quantity' => 'integer',

        'weight' => 'decimal:3',

        'status' => 'boolean',

        'sort_order' => 'integer',

        'specifications' => 'array',

        'product_attributes' => 'array'
    ];

    /*
    |--------------------------------------------------------------------------
    | Product
    |--------------------------------------------------------------------------
    */

    public function product()
    {
        return $this->belongsTo(Product::class);
    }





    /*
    |--------------------------------------------------------------------------
    | Stock Status
    |--------------------------------------------------------------------------
    */

    public function getStockStatusAttribute(): string
    {
        if ($this->stock_quantity <= 0) {
            return 'OUT OF STOCK';
        }

        if ($this->stock_quantity <= $this->low_stock_threshold) {
            return 'LOW STOCK';
        }

        return 'IN STOCK';
    }
}
