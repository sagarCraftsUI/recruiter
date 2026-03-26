<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'logo_path', 'notify_on_completion', 'notify_on_start'];

    protected function casts(): array
    {
        return [
            'notify_on_completion' => 'boolean',
            'notify_on_start' => 'boolean',
        ];
    }
}
