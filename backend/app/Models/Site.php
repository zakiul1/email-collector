<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    // ✅ Explicit table name
    protected $table = 'sites';

    // ✅ Mass-assignable columns
    protected $fillable = ['job_id', 'url', 'visited_at', 'error'];

    // ✅ Relationship to Job
    public function job()
    {
        return $this->belongsTo(Job::class, 'job_id'); // explicitly use job_id
    }

    // ✅ Relationship to SiteEmail
    public function emails()
    {
        return $this->hasMany(SiteEmail::class, 'site_id');
    }
}