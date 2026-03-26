<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestQuestion extends Model
{
    use HasFactory;

    protected $fillable = ['section_id', 'question_id', 'order', 'marks'];

    public function section()
    {
        return $this->belongsTo(TestSection::class, 'section_id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
