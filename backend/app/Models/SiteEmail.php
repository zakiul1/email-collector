<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteEmail extends Model
{
    protected $fillable = ['site_id', 'email'];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }
}