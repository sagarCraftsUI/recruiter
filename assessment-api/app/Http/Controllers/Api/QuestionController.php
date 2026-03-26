<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuestionController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Question::class, 'question');
    }

    public function index(Request $request): JsonResponse
    {
        $query = Question::with(['options', 'tags', 'creator'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->string('difficulty')))
            ->when($request->filled('creator'), fn ($q) => $q->where('created_by', $request->integer('creator')))
            ->when($request->filled('search'), fn ($q) => $q->where('body', 'like', '%' . $request->string('search') . '%'))
            ->when($request->filled('tag'), function ($q) use ($request): void {
                $tag = $request->string('tag')->toString();
                $q->whereHas('tags', fn ($t) => $t->where('name', $tag));
            })
            ->latest();

    $perPage = min((int) $request->input('per_page', 15), 500);
    $questions = $query->paginate($perPage);

        return response()->json($questions);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:mcq,free_text'],
            'body' => ['required', 'string'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
            'options' => ['nullable', 'array'],
            'options.*.body' => ['required_with:options', 'string'],
            'options.*.is_correct' => ['boolean'],
        ]);

        $question = DB::transaction(function () use ($data, $request) {
            $question = Question::create([
                'type' => $data['type'],
                'body' => $data['body'],
                'difficulty' => $data['difficulty'],
                'created_by' => $request->user()->id,
                'status' => 'published',
            ]);

            foreach ($data['options'] ?? [] as $option) {
                $question->options()->create([
                    'body' => $option['body'],
                    'is_correct' => (bool) ($option['is_correct'] ?? false),
                ]);
            }

            $tagIds = collect($data['tags'] ?? [])->map(function ($name) {
                return Tag::firstOrCreate(['name' => trim($name)])->id;
            })->values()->all();

            $question->tags()->sync($tagIds);

            return $question->load(['options', 'tags', 'creator']);
        });

        return response()->json($question, 201);
    }

    public function show(Question $question): JsonResponse
    {
        return response()->json($question->load(['options', 'tags', 'creator']));
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:mcq,free_text'],
            'body' => ['required', 'string'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
            'options' => ['nullable', 'array'],
            'options.*.body' => ['required_with:options', 'string'],
            'options.*.is_correct' => ['boolean'],
        ]);

        DB::transaction(function () use ($question, $data): void {
            $question->update([
                'type' => $data['type'],
                'body' => $data['body'],
                'difficulty' => $data['difficulty'],
            ]);

            $question->options()->delete();
            foreach ($data['options'] ?? [] as $option) {
                $question->options()->create([
                    'body' => $option['body'],
                    'is_correct' => (bool) ($option['is_correct'] ?? false),
                ]);
            }

            $tagIds = collect($data['tags'] ?? [])->map(function ($name) {
                return Tag::firstOrCreate(['name' => trim($name)])->id;
            })->values()->all();
            $question->tags()->sync($tagIds);
        });

        return response()->json($question->load(['options', 'tags', 'creator']));
    }

    public function destroy(Request $request, Question $question): JsonResponse
    {
        $question->delete();

        return response()->json(['message' => 'Question deleted.']);
    }

    public function import(Request $request): JsonResponse
    {
        $this->authorize('import', Question::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            return response()->json(['message' => 'Cannot read file.'], 422);
        }

        $line = 0;
        $created = 0;
        $errors = [];
        $header = null;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($line === 1) {
                $header = $row;
                continue;
            }

            try {
                $data = array_combine($header, $row);
                if (! $data || empty($data['type']) || empty($data['body'])) {
                    throw new \RuntimeException('Missing required columns (type, body).');
                }

                $question = Question::create([
                    'type' => in_array($data['type'], ['mcq', 'free_text'], true) ? $data['type'] : 'free_text',
                    'body' => $data['body'],
                    'difficulty' => in_array($data['difficulty'] ?? 'medium', ['easy', 'medium', 'hard'], true) ? $data['difficulty'] : 'medium',
                    'status' => 'draft',
                    'created_by' => $request->user()->id,
                ]);

                if (! empty($data['tags'])) {
                    $tagIds = collect(explode('|', $data['tags']))
                        ->map(fn ($name) => Tag::firstOrCreate(['name' => trim($name)])->id)
                        ->all();
                    $question->tags()->sync($tagIds);
                }

                if ($question->type === 'mcq') {
                    $options = array_filter(explode('|', $data['options'] ?? ''));
                    $correct = (int) ($data['correct_index'] ?? 0);
                    foreach ($options as $idx => $opt) {
                        QuestionOption::create([
                            'question_id' => $question->id,
                            'body' => trim($opt),
                            'is_correct' => $idx === $correct,
                        ]);
                    }
                }

                $created++;
            } catch (\Throwable $exception) {
                $errors[] = [
                    'line' => $line,
                    'message' => $exception->getMessage(),
                ];
            }
        }

        fclose($handle);

        return response()->json([
            'created' => $created,
            'errors' => $errors,
        ]);
    }
}
