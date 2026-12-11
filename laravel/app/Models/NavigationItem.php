<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavigationItem extends Model
{
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('display_order');
    }

    protected $fillable = ['home_target', 'footer_group', 'title', 'slug', 'parent_id', 'target_type', 'target_url', 'location', 'display_order', 'visible', 'status'];
}
