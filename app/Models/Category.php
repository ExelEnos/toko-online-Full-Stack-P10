<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'icon', 'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        // Generate slug otomatis saat CREATE
        static::creating(function (Category $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });

        // Update slug otomatis saat UPDATE
        static::updating(function (Category $category) {
            $category->slug = Str::slug($category->name);
        });
    }
}