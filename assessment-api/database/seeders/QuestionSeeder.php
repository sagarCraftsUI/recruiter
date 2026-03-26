<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('role', 'Admin')->first();
        if (! $author) {
            return;
        }

        $samples = [
            [
                'type'       => 'mcq',
                'difficulty' => 'easy',
                'body'       => 'What does HTML stand for?',
                'tags'       => ['html', 'web'],
                'options'    => [
                    ['body' => 'HyperText Markup Language', 'is_correct' => true],
                    ['body' => 'HighText Machine Language',  'is_correct' => false],
                    ['body' => 'HyperText Machine Language', 'is_correct' => false],
                    ['body' => 'HyperText Markdown Language','is_correct' => false],
                ],
            ],
            [
                'type'       => 'mcq',
                'difficulty' => 'medium',
                'body'       => 'Which of the following is NOT a JavaScript data type?',
                'tags'       => ['javascript'],
                'options'    => [
                    ['body' => 'String',  'is_correct' => false],
                    ['body' => 'Boolean', 'is_correct' => false],
                    ['body' => 'Float',   'is_correct' => true],
                    ['body' => 'Symbol',  'is_correct' => false],
                ],
            ],
            [
                'type'       => 'mcq',
                'difficulty' => 'hard',
                'body'       => 'What is the time complexity of binary search?',
                'tags'       => ['algorithms', 'computer-science'],
                'options'    => [
                    ['body' => 'O(n)',        'is_correct' => false],
                    ['body' => 'O(log n)',    'is_correct' => true],
                    ['body' => 'O(n log n)', 'is_correct' => false],
                    ['body' => 'O(1)',        'is_correct' => false],
                ],
            ],
            [
                'type'       => 'free_text',
                'difficulty' => 'medium',
                'body'       => 'Explain the difference between REST and GraphQL APIs.',
                'tags'       => ['api', 'web'],
                'options'    => [],
            ],
            [
                'type'       => 'free_text',
                'difficulty' => 'easy',
                'body'       => 'What is a database index and why is it useful?',
                'tags'       => ['database'],
                'options'    => [],
            ],
            [
                'type'       => 'mcq',
                'difficulty' => 'easy',
                'body'       => 'Which CSS property is used to change text color?',
                'tags'       => ['css', 'web'],
                'options'    => [
                    ['body' => 'font-color',  'is_correct' => false],
                    ['body' => 'text-color',  'is_correct' => false],
                    ['body' => 'color',       'is_correct' => true],
                    ['body' => 'foreground',  'is_correct' => false],
                ],
            ],
            [
                'type'       => 'mcq',
                'difficulty' => 'medium',
                'body'       => 'Which PHP magic method is called when an object is created?',
                'tags'       => ['php'],
                'options'    => [
                    ['body' => '__init()',      'is_correct' => false],
                    ['body' => '__construct()', 'is_correct' => true],
                    ['body' => '__create()',    'is_correct' => false],
                    ['body' => '__new()',       'is_correct' => false],
                ],
            ],
            [
                'type'       => 'free_text',
                'difficulty' => 'hard',
                'body'       => 'Describe the SOLID principles and give a brief example of each.',
                'tags'       => ['oop', 'computer-science'],
                'options'    => [],
            ],
        ];

        foreach ($samples as $sample) {
            $question = Question::create([
                'type'       => $sample['type'],
                'body'       => $sample['body'],
                'difficulty' => $sample['difficulty'],
                'status'     => 'published',
                'created_by' => $author->id,
            ]);

            foreach ($sample['options'] as $opt) {
                QuestionOption::create([
                    'question_id' => $question->id,
                    'body'        => $opt['body'],
                    'is_correct'  => $opt['is_correct'],
                ]);
            }

            $tagIds = collect($sample['tags'])
                ->map(fn ($name) => Tag::firstOrCreate(['name' => $name])->id)
                ->all();

            $question->tags()->sync($tagIds);
        }
    }
}
