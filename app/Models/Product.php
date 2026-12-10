<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    // Use unique names to avoid colliding with relationship methods
    protected $appends = [
        'featured_image_preview',
        'additional_photo_preview'
    ];
    protected $with = [
        'productType',
        'category',
    ];
    protected $fillable = [
        'category_id',
        'product_type_id',
        'brand_id',
        'name',
        'slug',
        'model_no',
        'short_description',
        'description',
        'featured_image',
        'is_featured',
        'status',
        'price',
        'sort_order',
        'specifications',
        'seo_title',
        'meta_description',
        'meta_keywords',
        'additional_photo',
        'manufacturer_id'
    ];

    protected $casts = [
        'category_id' => 'integer',
        'product_type_id' => 'integer',
        'is_featured' => 'boolean',
        'status' => 'boolean',
        'sort_order' => 'integer',
        'specifications' => 'array',
        'additional_photo' => 'array',
    ];

    /*
    |--------------------------------------------------------------------------
    | Accessors (Modern Laravel Attribute Syntax)
    |--------------------------------------------------------------------------
    */

    protected function featuredImagePreview(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                $path = !empty($attributes['featured_image'])
                    ? ltrim($attributes['featured_image'], '/')
                    : 'no-image.png';

                return rtrim(env('PUBLIC_URL'), '/') . '/' . $path;
            },
        );
    }

    protected function additionalPhotoPreview(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {

                $photos = $attributes['additional_photo'] ?? [];

                // If JSON is stored in database
                if (is_string($photos)) {
                    $photos = json_decode($photos, true) ?? [];
                }

                if (!is_array($photos)) {
                    return [];
                }

                $baseUrl = rtrim(env('PUBLIC_URL'), '/');

                return array_map(function ($path) use ($baseUrl) {

                    $path = ltrim($path, '/');

                    return $baseUrl . '/' . $path;
                }, $photos);
            },
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function productType()
    {
        return $this->belongsTo(ProductType::class)->select(['id', 'name', 'slug']);
    }

    public function category()
    {
        return $this->belongsTo(Category::class)->select(['id', 'name', 'slug']);
    }
    public function brand()
    {
        return $this->belongsTo(Brand::class)->select(['id', 'name', 'slug']);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}
