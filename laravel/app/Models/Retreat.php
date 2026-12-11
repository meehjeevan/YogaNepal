<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Retreat extends Model
{
    protected $fillable = ['body', 'image_alt', 'seo_title', 'seo_description', 'title', 'slug', 'category', 'image', 'description', 'short_description', 'location', 'duration', 'price', 'currency', 'level', 'itinerary', 'inclusions', 'featured', 'display_order', 'status'];
}
