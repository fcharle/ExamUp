<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create exam_questions pivot
        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['exam_id', 'question_id']);
        });

        // 2. Populate exam_questions from existing questions.exam_id
        DB::table('exam_questions')->insertUsing(
            ['exam_id', 'question_id', 'created_at', 'updated_at'],
            DB::table('questions')
                ->whereNotNull('exam_id')
                ->select('exam_id', 'id', 'created_at', 'updated_at')
        );

        // 3. Add teacher_id, difficulty, category to questions
        Schema::table('questions', function (Blueprint $table) {
            $table->unsignedBigInteger('teacher_id')->nullable()->after('id');
            $table->foreign('teacher_id')->references('id')->on('users')->nullOnDelete();
            $table->string('difficulty', 20)->default('medium')->after('points');
            $table->string('category', 100)->nullable()->after('difficulty');
        });

        // 4. Populate teacher_id from exam's teacher
        DB::statement('UPDATE questions q INNER JOIN exams e ON q.exam_id = e.id SET q.teacher_id = e.teacher_id');

        // 5. Make exam_id nullable (it's now deprecated — use exam_questions pivot)
        DB::statement('ALTER TABLE questions DROP FOREIGN KEY questions_exam_id_foreign');
        DB::statement('ALTER TABLE questions MODIFY COLUMN exam_id BIGINT UNSIGNED NULL');

        // 6. Add question_count to exams (how many questions to draw per student)
        Schema::table('exams', function (Blueprint $table) {
            $table->unsignedSmallInteger('question_count')->nullable()->after('duration')
                  ->comment('Null = use all questions');
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('question_count');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
            $table->dropColumn(['teacher_id', 'difficulty', 'category']);
        });

        DB::statement('ALTER TABLE questions MODIFY COLUMN exam_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE questions ADD CONSTRAINT questions_exam_id_foreign FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE');

        Schema::dropIfExists('exam_questions');
    }
};
