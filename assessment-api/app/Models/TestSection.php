<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestSection extends Model
{
    use HasFactory;

    protected $fillable = ['test_id', 'title', 'order'];

    public function test()
    {
        return $this->belongsTo(Test::class);
    }

    public function testQuestions()
    {
        return $this->hasMany(TestQuestion::class, 'section_id')->orderBy('order');
    }
}
