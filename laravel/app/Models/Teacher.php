<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $fillable = ['name', 'slug', 'image', 'focus', 'bio', 'featured', 'display_order', 'status'];
}
