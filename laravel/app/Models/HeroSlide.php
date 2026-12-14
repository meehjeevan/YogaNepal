<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    protected $fillable = ['image_alt', 'eyebrow', 'secondary_text', 'secondary_url', 'title', 'subtitle', 'image', 'cta_text', 'cta_url', 'display_order', 'active'];
}
