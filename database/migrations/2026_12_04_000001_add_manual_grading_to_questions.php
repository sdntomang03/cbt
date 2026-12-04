<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->boolean('manual_grading')->default(false);
            $table->decimal('max_score', 8, 2)->default(1);
        });

        Schema::table('student_answers', function (Blueprint $table) {
            $table->timestamp('graded_at')->nullable();
            $table->string('grading_method', 16)->nullable();
            $table->text('grading_feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_answers', function (Blueprint $table) {
            $table->dropForeign(['graded_by']);
            $table->dropColumn(['graded_at', 'grading_method', 'grading_feedback', 'graded_by']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['manual_grading', 'max_score']);
        });
    }
};
