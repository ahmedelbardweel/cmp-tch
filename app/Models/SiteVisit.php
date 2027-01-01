<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One visit: from the moment a person arrives until half an hour passes without them */
class SiteVisit extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'visitor', 'day', 'started_at', 'last_seen_at', 'subscribed'];

    protected $casts = ['started_at' => 'datetime', 'last_seen_at' => 'datetime', 'subscribed' => 'boolean'];
}
