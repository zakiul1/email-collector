<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Job extends Model
{
    protected $table = 'jobs_meta';  // ✅ must match migration name
    protected $fillable = ['query', 'requested_count', 'status', 'error'];

    public function sites()
    {
        return $this->hasMany(Site::class, 'job_id');
    }
}