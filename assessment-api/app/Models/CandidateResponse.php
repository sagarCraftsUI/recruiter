<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CandidateResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'question_id',
        'answer',
        'is_correct',
        'awarded_marks',
        'needs_manual_review',
        'saved_at',
    ];

    protected function casts(): array
    {
        return [
            'saved_at' => 'datetime',
            'is_correct' => 'boolean',
            'awarded_marks' => 'integer',
            'needs_manual_review' => 'boolean',
        ];
    }

    public function invitation()
    {
        return $this->belongsTo(Invitation::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
