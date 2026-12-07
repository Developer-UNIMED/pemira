<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_schedule_id')->constrained('election_schedules')->cascadeOnDelete();
            $table->string('module_type', 20)->index();
            $table->foreignId('faculty_id')->nullable()->constrained('faculties')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('nim', 50);
            $table->string('photo_path', 255)->nullable();
            $table->timestamps();

            $table->index(
                ['election_schedule_id', 'module_type', 'faculty_id'],
                'candidates_schedule_module_faculty_idx'
            );
            $table->unique(
                ['election_schedule_id', 'module_type', 'nim'],
                'candidates_unique_nim_per_module_schedule'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
