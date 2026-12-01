<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Model;

class NearbyPlace extends Model
{
    public const BRANCHES = [
        'primary' => 'Primary branch',
        'secondary' => 'Secondary branch',
    ];

    protected $fillable = [
        'branch',
        'name',
        'distance',
        'unit',
        'map_url',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];
}
