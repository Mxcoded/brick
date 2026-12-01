<?php

namespace Modules\Website\Models;

use Illuminate\Database\Eloquent\Model;

class Policy extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'body',
        'status',
        'is_draft',
    ];

    protected $casts = [
        'is_draft' => 'boolean',
    ];
}
