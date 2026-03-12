<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classroom_teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['classroom_id', 'user_id']);
        });

        // Populate from existing classrooms.teacher_id
        DB::table('classroom_teachers')->insertUsing(
            ['classroom_id', 'user_id', 'created_at', 'updated_at'],
            DB::table('classrooms')
                ->whereNotNull('teacher_id')
                ->select('id', 'teacher_id', 'created_at', 'updated_at')
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_teachers');
    }
};
