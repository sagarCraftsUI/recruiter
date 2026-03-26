<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Test;
use App\Models\TestQuestion;
use App\Models\TestSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Test::class, 'test');
    }

    public function index(Request $request): JsonResponse
    {
        $tests = Test::withCount('invitations')->latest()->paginate(15);

        return response()->json($tests);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:360'],
            'instructions' => ['nullable', 'string'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.title' => ['required', 'string'],
            'sections.*.order' => ['nullable', 'integer'],
            'sections.*.questions' => ['nullable', 'array'],
            'sections.*.questions.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'sections.*.questions.*.order' => ['nullable', 'integer'],
            'sections.*.questions.*.marks' => ['nullable', 'integer', 'min:1'],
        ]);

        $test = DB::transaction(function () use ($data, $request) {
            $test = Test::create([
                'title' => $data['title'],
                'recruiter_id' => $request->user()->id,
                'duration_minutes' => $data['duration_minutes'],
                'instructions' => $data['instructions'] ?? null,
            ]);

            foreach ($data['sections'] as $sectionData) {
                $section = TestSection::create([
                    'test_id' => $test->id,
                    'title' => $sectionData['title'],
                    'order' => $sectionData['order'] ?? 0,
                ]);

                foreach ($sectionData['questions'] ?? [] as $q) {
                    TestQuestion::create([
                        'section_id' => $section->id,
                        'question_id' => $q['question_id'],
                        'order' => $q['order'] ?? 0,
                        'marks' => $q['marks'] ?? 1,
                    ]);
                }
            }

            return $test;
        });

        return response()->json($test->load('sections.testQuestions.question'), 201);
    }

    public function show(Test $test): JsonResponse
    {
        return response()->json($test->load('sections.testQuestions.question'));
    }

    public function update(Request $request, Test $test): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:360'],
            'instructions' => ['nullable', 'string'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.title' => ['required', 'string'],
            'sections.*.order' => ['nullable', 'integer'],
            'sections.*.questions' => ['nullable', 'array'],
            'sections.*.questions.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'sections.*.questions.*.order' => ['nullable', 'integer'],
            'sections.*.questions.*.marks' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($test, $data): void {
            $test->update([
                'title' => $data['title'],
                'duration_minutes' => $data['duration_minutes'],
                'instructions' => $data['instructions'] ?? null,
            ]);

            $test->sections()->delete();

            foreach ($data['sections'] as $sectionData) {
                $section = TestSection::create([
                    'test_id' => $test->id,
                    'title' => $sectionData['title'],
                    'order' => $sectionData['order'] ?? 0,
                ]);

                foreach ($sectionData['questions'] ?? [] as $q) {
                    TestQuestion::create([
                        'section_id' => $section->id,
                        'question_id' => $q['question_id'],
                        'order' => $q['order'] ?? 0,
                        'marks' => $q['marks'] ?? 1,
                    ]);
                }
            }
        });

        return response()->json($test->fresh()->load('sections.testQuestions.question'));
    }

    public function destroy(Request $request, Test $test): JsonResponse
    {
        $test->delete();

        return response()->json(['message' => 'Test deleted.']);
    }
}
