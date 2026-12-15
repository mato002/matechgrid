<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['title', 'slug', 'description', 'details', 'image', 'seo_title', 'seo_description', 'published', 'homepage_featured', 'sort_order'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'homepage_featured' => 'boolean', 'sort_order' => 'integer'];
    }
}
