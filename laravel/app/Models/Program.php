<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $fillable = ['body', 'image_alt', 'summary', 'card_image', 'seo_title', 'seo_description', 'title', 'slug', 'category', 'image', 'description', 'duration', 'price', 'location', 'level', 'featured', 'display_order', 'status'];
}
