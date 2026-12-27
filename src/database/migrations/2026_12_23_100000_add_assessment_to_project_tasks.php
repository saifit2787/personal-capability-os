<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->unsignedTinyInteger('urgency')->nullable();            // 1..5
            $table->unsignedTinyInteger('difficulty')->nullable();         // 1..5
            $table->unsignedInteger('estimate_min_minutes')->nullable();   // rentang estimasi (menit)
            $table->unsignedInteger('estimate_max_minutes')->nullable();
            $table->json('key_points')->nullable();                        // {concepts:[], risks:[], done_criteria:[]}
            $table->text('assessment_reason')->nullable();                 // alasan penilaian agent
            $table->string('assessed_by', 20)->nullable();                 // agent | user_corrected | user
            $table->string('assessed_model', 150)->nullable();             // provider/model yang menilai
            $table->timestamp('assessed_at')->nullable();
        });

        // Koreksi pengguna terhadap nilai agent: bahan belajar agar penilaian berikutnya lebih tepat.
        Schema::create('task_assessment_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_task_id')->constrained('project_tasks')->cascadeOnDelete();
            $table->string('field', 30);                 // urgency | difficulty | estimate_min_minutes | estimate_max_minutes
            $table->unsignedInteger('agent_value')->nullable();
            $table->unsignedInteger('user_value')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_assessment_corrections');

        Schema::table('project_tasks', function (Blueprint $table) {
            $table->dropColumn([
                'urgency', 'difficulty', 'estimate_min_minutes', 'estimate_max_minutes',
                'key_points', 'assessment_reason', 'assessed_by', 'assessed_model', 'assessed_at',
            ]);
        });
    }
};
