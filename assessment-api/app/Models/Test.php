<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Test extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'recruiter_id', 'duration_minutes', 'instructions'];

    public function recruiter()
    {
        return $this->belongsTo(User::class, 'recruiter_id');
    }

    public function sections()
    {
        return $this->hasMany(TestSection::class)->orderBy('order');
    }

    public function invitations()
    {
        return $this->hasMany(Invitation::class);
    }
}
