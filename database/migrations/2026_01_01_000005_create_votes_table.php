<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_schedule_id')->constrained('election_schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('module_type', 20);
            $table->timestamp('voted_at');

            $table->unique(
                ['election_schedule_id', 'user_id', 'module_type'],
                'votes_unique_user_module_schedule'
            );
            $table->index(['election_schedule_id', 'candidate_id'], 'votes_schedule_candidate_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};
