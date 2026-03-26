<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CandidateResponse;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AssessmentController extends Controller
{
    private function resolveAuthenticatedUser(Request $request): ?User
    {
        $plainToken = $request->bearerToken();
        if (! $plainToken) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($plainToken);
        if (! $accessToken) {
            return null;
        }

        $tokenable = $accessToken->tokenable;

        return $tokenable instanceof User ? $tokenable : null;
    }

    private function resolveInvitationForCandidate(Request $request, string $token, array $with = []): ?Invitation
    {
        $user = $this->resolveAuthenticatedUser($request);
        if (! $user) {
            return null;
        }

        $invitation = Invitation::with($with)->where('token', $token)->first();
        if (! $invitation) {
            return null;
        }

        if (strtolower((string) $user->email) !== strtolower((string) $invitation->candidate_email)) {
            return null;
        }

        return $invitation;
    }

    private function normalizeSql(string $sql): string
    {
        $normalized = strtolower(trim($sql));
        $normalized = rtrim($normalized, ';');

        return preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
    }

    public function start(Request $request): JsonResponse
    {
        if (! $this->resolveAuthenticatedUser($request)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $invitation = $this->resolveInvitationForCandidate(
            $request,
            (string) $data['token'],
            ['test.sections.testQuestions.question.options', 'test.sections.testQuestions.question.tags', 'responses']
        );

        if (! $invitation) {
            return response()->json(['message' => 'Unauthorized invitation access.'], 403);
        }

        if (now()->gt($invitation->expires_at)) {
            return response()->json(['message' => 'Invalid or expired invitation.'], 422);
        }

        if ($invitation->status === 'opened' || $invitation->status === 'sent') {
            $invitation->update(['status' => 'started', 'started_at' => now()]);
        }

        $existingResponses = $invitation->responses->mapWithKeys(function (CandidateResponse $response) {
            return [$response->question_id => $response->answer];
        });

        $questions = collect();
        foreach ($invitation->test->sections as $section) {
            foreach ($section->testQuestions as $tq) {
                $question = $tq->question;
                if ($question) {
                    $question->setAttribute('marks', $tq->marks);
                    $question->setAttribute('section_title', $section->title);
                    $questions->push($question);
                }
            }
        }

        return response()->json([
            'invitation' => $invitation,
            'test' => $invitation->test,
            'questions' => $questions->values(),
            'responses' => $existingResponses,
        ]);
    }

    public function autosave(Request $request): JsonResponse
    {
        if (! $this->resolveAuthenticatedUser($request)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data = $request->validate([
            'token' => ['required', 'string'],
            'responses' => ['required', 'array'],
        ]);

        $invitation = $this->resolveInvitationForCandidate($request, (string) $data['token']);
        if (! $invitation) {
            return response()->json(['message' => 'Unauthorized invitation access.'], 403);
        }

        foreach ($data['responses'] as $questionId => $answer) {
            CandidateResponse::updateOrCreate(
                [
                    'invitation_id' => $invitation->id,
                    'question_id' => (int) $questionId,
                ],
                [
                    'answer' => is_array($answer) ? json_encode($answer) : (string) $answer,
                    'saved_at' => now(),
                ]
            );
        }

        return response()->json(['message' => 'Saved.']);
    }

    public function submit(Request $request): JsonResponse
    {
        if (! $this->resolveAuthenticatedUser($request)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data = $request->validate([
            'token' => ['required', 'string'],
            'responses' => ['required', 'array'],
        ]);

        $invitation = $this->resolveInvitationForCandidate(
            $request,
            (string) $data['token'],
            ['test.sections.testQuestions.question.options', 'test.sections.testQuestions.question.tags']
        );

        if (! $invitation) {
            return response()->json(['message' => 'Unauthorized invitation access.'], 403);
        }

        $testQuestionMap = collect();
        foreach ($invitation->test->sections as $section) {
            foreach ($section->testQuestions as $testQuestion) {
                $testQuestionMap->put((int) $testQuestion->question_id, $testQuestion);
            }
        }

        $totalMarks = 0;
        $obtainedMarks = 0;

        foreach ($data['responses'] as $questionId => $answer) {
            $questionIdInt = (int) $questionId;
            $testQuestion = $testQuestionMap->get($questionIdInt);
            $question = $testQuestion?->question;
            $marks = (int) ($testQuestion?->marks ?? 0);

            $isCorrect = null;
            $awardedMarks = 0;
            $needsManualReview = false;

            if ($question) {
                $type = (string) $question->type;
                $rawAnswer = is_array($answer) ? json_encode($answer) : (string) $answer;

                if ($type === 'mcq') {
                    $correctOption = $question->options->firstWhere('is_correct', true);
                    $isCorrect = $correctOption && (string) $correctOption->id === trim($rawAnswer);
                    $awardedMarks = $isCorrect ? $marks : 0;
                } else {
                    $isSqlLike = $type === 'sql' || $question->tags->contains(fn ($tag) => strtolower($tag->name) === 'sql');

                    if ($isSqlLike) {
                        $expected = (string) optional($question->options->firstWhere('is_correct', true))->body;
                        if ($expected !== '') {
                            $isCorrect = $this->normalizeSql($rawAnswer) === $this->normalizeSql($expected);
                            $awardedMarks = $isCorrect ? $marks : 0;
                        } else {
                            $needsManualReview = true;
                        }
                    } else {
                        $needsManualReview = true;
                    }
                }
            }

            $totalMarks += $marks;
            $obtainedMarks += $awardedMarks;

            CandidateResponse::updateOrCreate(
                [
                    'invitation_id' => $invitation->id,
                    'question_id' => $questionIdInt,
                ],
                [
                    'answer' => is_array($answer) ? json_encode($answer) : (string) $answer,
                    'is_correct' => $isCorrect,
                    'awarded_marks' => $awardedMarks,
                    'needs_manual_review' => $needsManualReview,
                    'saved_at' => now(),
                ]
            );
        }

        $invitation->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Assessment submitted successfully.',
            'invitation_id' => $invitation->id,
            'obtained_marks' => $obtainedMarks,
            'total_marks' => $totalMarks,
            'percentage' => $totalMarks > 0 ? (int) round(($obtainedMarks / $totalMarks) * 100) : 0,
        ]);
    }
}
