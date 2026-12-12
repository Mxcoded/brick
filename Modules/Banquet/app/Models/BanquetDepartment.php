<?php

namespace Modules\Banquet\Models;

use Illuminate\Database\Eloquent\Model;

class BanquetDepartment extends Model
{
    protected $fillable = [
        'code', 'name', 'email', 'default_instructions', 'sort_order', 'is_active', 'is_block',
    ];

    protected $casts = [
        'default_instructions' => 'array',
        'is_active' => 'boolean',
        'is_block' => 'boolean',
        'sort_order' => 'integer',
    ];
}
