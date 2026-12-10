<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    // Use unique names to avoid colliding with relationship methods
    protected $appends = [
        'image_preview'
    ];

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'image',
        'description',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'status' => 'boolean',
        'sort_order' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Accessors (Modern Laravel Attribute Syntax)
    |--------------------------------------------------------------------------
    */
    protected function ImagePreview(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                $path = !empty($attributes['image']) ? ltrim($attributes['image'], '/') : 'no-image.png';
                return rtrim(env('PUBLIC_URL'), '/') . '/' . $path;
            },
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Category
    |--------------------------------------------------------------------------
    */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Child Categories
    |--------------------------------------------------------------------------
    */
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // Recursive relationship to get children of children indefinitely
    public function recursiveChildren()
    {
        return $this->children()->with('recursiveChildren');
    }

    // Transform the model attributes to match Vue Treeselect expectations
    public function toTreeArray()
    {
        $data = [
            'id' => $this->id,
            'label' => $this->name, // Maps 'name' to Vue's expected 'label'
        ];

        // Only add children key if they exist to avoid empty arrays in Vue
        if ($this->relationLoaded('recursiveChildren') && $this->recursiveChildren->isNotEmpty()) {
            $data['children'] = $this->recursiveChildren->map->toTreeArray()->values()->all();
        }

        return $data;
    }

    // Additional method to match the nested MegaMenu structure
    public function toMegaMenuArray($isRoot = true)
    {
        $data = [
            'label' => $this->name,
            'slug' => $this->slug,
        ];

        if ($this->relationLoaded('recursiveChildren') && $this->recursiveChildren->isNotEmpty()) {
            $children = $this->recursiveChildren
                ->map(fn($child) => $child->toMegaMenuArray(false))
                ->values()
                ->all();

            $data['items'] = $isRoot ? [$children] : $children;
        }

        return $data;
    }
}
