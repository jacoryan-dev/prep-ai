<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('candidate');
        });
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 140);
            $table->string('court', 80);
            $table->boolean('demo')->default(false);
            $table->unique(['court', 'name']);
            $table->timestamps();
        });
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained();
            $table->string('title', 140);
            $table->string('position', 120);
            $table->string('board', 120);
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('reference_minutes');
            $table->unsignedSmallInteger('reference_total');
            $table->json('scoring')->nullable();
            $table->unique(['competition_id', 'title', 'year']);
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });
        Schema::create('notice_subject', function (Blueprint $table) {
            $table->foreignId('notice_id')->constrained();
            $table->foreignId('subject_id')->constrained();
            $table->primary(['notice_id', 'subject_id']);
        });
        Schema::create('reference_papers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained();
            $table->string('title', 140);
            $table->string('source', 500)->nullable();
            $table->unique(['notice_id', 'title']);
            $table->timestamps();
        });
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reference_paper_id')->constrained();
            $table->foreignId('subject_id')->nullable()->constrained();
            $table->string('topic', 120)->nullable();
            $table->text('statement')->nullable();
            $table->unsignedTinyInteger('correct_position')->nullable();
            $table->text('explanation')->nullable();
            $table->boolean('active')->default(false);
            $table->string('seed_key')->nullable()->unique();
            $table->timestamps();
        });
        Schema::create('alternatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->text('body');
            $table->unique(['question_id', 'position']);
        });
        Schema::create('simulations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('notice_id')->constrained();
            $table->uuid('request_key');
            $table->json('configuration');
            $table->unsignedSmallInteger('total');
            $table->unsignedInteger('duration');
            $table->unique(['user_id', 'request_key']);
            $table->index(['user_id', 'id']);
            $table->timestamps();
        });
        Schema::create('simulation_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->unsignedSmallInteger('position');
            $table->json('snapshot');
            $table->unique(['simulation_id', 'position']);
            $table->unique(['simulation_id', 'question_id']);
        });
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ends_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('answers', function (Blueprint $table) {
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('simulation_question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('choice');
            $table->primary(['attempt_id', 'simulation_question_id']);
            $table->timestamps();
        });
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->json('metrics')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['results', 'answers', 'attempts', 'simulation_questions', 'simulations', 'alternatives', 'questions', 'reference_papers', 'notice_subject', 'subjects', 'notices', 'competitions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
