<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductAttribute extends Model
{
    use HasFactory, SoftDeletes;

    protected $casts = [
        'attribute_values' => 'array',
    ];

    protected $fillable = [
        'name',
        'product_type_id',
        'slug',
        'attribute_type',
        'attribute_values',
        'sort_order'
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    // Product Attribute belongs to Product Type
    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id');
    }
}
