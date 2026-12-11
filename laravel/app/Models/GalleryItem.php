<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    protected $fillable = ['image', 'alt', 'caption', 'category', 'display_order', 'status'];
}
