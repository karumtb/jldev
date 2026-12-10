<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Brand extends Model
{
    use HasFactory, SoftDeletes;
    protected $appends = [
    ];
    protected $fillable = [
        'name',
        'slug',
        'logo',
        'description',
        'status',
        'sort_order',
        'deleted_at'
    ];

    protected $casts = [
        'status' => 'boolean',
        'sort_order' => 'integer',

    ];


}
