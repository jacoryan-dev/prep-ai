<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simulations keep a snapshot of each question, so a question (or its whole reference paper)
 * can be removed from the catalog without breaking past simulations: the link is set to null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('simulation_questions', function (Blueprint $table) {
            $table->dropForeign(['question_id']);
        });
        Schema::table('simulation_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('question_id')->nullable()->change();
            $table->foreign('question_id')->references('id')->on('questions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('simulation_questions', function (Blueprint $table) {
            $table->dropForeign(['question_id']);
        });
        Schema::table('simulation_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('question_id')->nullable(false)->change();
            $table->foreign('question_id')->references('id')->on('questions');
        });
    }
};
