<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = ['image_alt', 'seo_title', 'seo_description', 'title', 'slug', 'excerpt', 'body', 'image', 'published_at', 'status'];
}
