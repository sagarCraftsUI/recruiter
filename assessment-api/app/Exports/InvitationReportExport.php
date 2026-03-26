<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InvitationReportExport implements FromCollection, WithHeadings
{
    public function __construct(private readonly array $questions)
    {
    }

    public function headings(): array
    {
        return [
            'Section',
            'Question',
            'Type',
            'Answer',
            'Correct',
            'Needs Manual Review',
            'Awarded Marks',
            'Total Marks',
        ];
    }

    public function collection(): Collection
    {
        return collect($this->questions)->map(function (array $question): array {
            return [
                $question['section_title'] ?? '',
                $question['body'] ?? '',
                $question['type'] ?? '',
                (string) ($question['answer'] ?? ''),
                is_null($question['correct'] ?? null) ? 'manual' : (($question['correct'] ?? false) ? 'yes' : 'no'),
                ($question['needs_manual_review'] ?? false) ? 'yes' : 'no',
                (int) ($question['awarded_marks'] ?? 0),
                (int) ($question['total_marks'] ?? 0),
            ];
        });
    }
}
