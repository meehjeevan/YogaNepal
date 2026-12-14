<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingProgram extends Model
{
    protected $fillable = ['body', 'image', 'image_alt', 'seo_title', 'seo_description', 'title', 'slug', 'duration', 'price', 'description', 'curriculum', 'eligibility', 'schedule', 'featured', 'display_order', 'status'];
}
