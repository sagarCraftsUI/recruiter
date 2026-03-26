<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('candidate_responses', function (Blueprint $table): void {
            $table->boolean('is_correct')->nullable()->after('answer');
            $table->unsignedInteger('awarded_marks')->default(0)->after('is_correct');
            $table->boolean('needs_manual_review')->default(false)->after('awarded_marks');
        });
    }

    public function down(): void
    {
        Schema::table('candidate_responses', function (Blueprint $table): void {
            $table->dropColumn(['is_correct', 'awarded_marks', 'needs_manual_review']);
        });
    }
};
