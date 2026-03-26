<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tests', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->foreignId('recruiter_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        Schema::create('test_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::create('test_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id')->constrained('test_sections')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('order')->default(0);
            $table->unsignedInteger('marks')->default(1);
            $table->timestamps();
        });

        Schema::create('invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->string('candidate_email')->index();
            $table->string('token')->unique();
            $table->enum('status', ['sent', 'opened', 'started', 'completed'])->default('sent');
            $table->timestamp('expires_at');
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('test_questions');
        Schema::dropIfExists('test_sections');
        Schema::dropIfExists('tests');
    }
};
