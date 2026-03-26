<?php

namespace App\Http\Controllers\Api;

use App\Exports\InvitationReportExport;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function show(Invitation $invitation): JsonResponse
    {
        return response()->json($this->buildReport($invitation));
    }

    public function export(Request $request, Invitation $invitation)
    {
        $format = strtolower($request->string('format', 'pdf')->toString());
        $report = $this->buildReport($invitation);

        if ($format === 'csv') {
            return Excel::download(
                new InvitationReportExport($report['questions']),
                'report-' . $invitation->id . '.csv'
            );
        }

        $pdf = Pdf::loadView('reports.invitation-report', [
            'report' => $report,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('report-' . $invitation->id . '.pdf');
    }

    private function buildReport(Invitation $invitation): array
    {
        $invitation->load('test.sections.testQuestions.question.options', 'responses');

        $responsesByQuestion = $invitation->responses->keyBy('question_id');

        $sectionData = [];
        $questionRows = [];
        $totalMarks = 0;
        $obtainedMarks = 0;

        foreach ($invitation->test->sections as $section) {
            $sectionTotal = 0;
            $sectionObtained = 0;

            foreach ($section->testQuestions as $testQuestion) {
                $question = $testQuestion->question;
                if (! $question) {
                    continue;
                }

                $marks = $testQuestion->marks;
                $sectionTotal += $marks;
                $totalMarks += $marks;

                $response = $responsesByQuestion[$question->id] ?? null;
                $answer = $response?->answer;
                $correct = $response?->is_correct;
                $awarded = (int) ($response?->awarded_marks ?? 0);
                $needsManualReview = (bool) ($response?->needs_manual_review ?? false);

                if ($question->type === 'mcq' && $response === null) {
                    $correctOption = $question->options->firstWhere('is_correct', true);
                    $correct = $correctOption && (string) $correctOption->id === (string) $answer;
                    $awarded = $correct ? $marks : 0;
                }

                $sectionObtained += $awarded;
                $obtainedMarks += $awarded;

                $questionRows[] = [
                    'id' => $question->id,
                    'section_title' => $section->title,
                    'type' => $question->type,
                    'body' => $question->body,
                    'answer' => $answer,
                    'correct' => $correct,
                    'needs_manual_review' => $needsManualReview,
                    'awarded_marks' => $awarded,
                    'total_marks' => $marks,
                ];
            }

            $sectionData[] = [
                'title' => $section->title,
                'obtained' => $sectionObtained,
                'total' => $sectionTotal,
                'percentage' => $sectionTotal > 0 ? (int) round(($sectionObtained / $sectionTotal) * 100) : 0,
            ];
        }

        return [
            'invitation_id' => $invitation->id,
            'status' => $invitation->status,
            'obtained_marks' => $obtainedMarks,
            'total_marks' => $totalMarks,
            'percentage' => $totalMarks > 0 ? (int) round(($obtainedMarks / $totalMarks) * 100) : 0,
            'sections' => $sectionData,
            'questions' => $questionRows,
        ];
    }
}
