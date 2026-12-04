<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = ['description', 'properties'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }
}
