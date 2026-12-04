<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'logo_path'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
