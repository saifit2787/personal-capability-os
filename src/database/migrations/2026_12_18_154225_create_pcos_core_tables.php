<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ai_providers — konfigurasi provider
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique(); // openrouter, gemini, openai, opencode, anthropic, custom
            $table->string('base_url')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('priority')->default(100); // makin kecil makin diprioritaskan
            $table->string('type', 20)->default('api'); // api | web_manual
            $table->timestamps();
        });

        // 2. ai_models — daftar model per provider
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_key', 120);
            $table->string('capability_tier', 30)->default('standard'); // lightweight | standard | reasoning | coding
            $table->decimal('input_cost', 12, 6)->default(0);  // biaya per 1M token (atau satuan pilihanmu)
            $table->decimal('output_cost', 12, 6)->default(0);
            $table->boolean('is_free')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['provider_id', 'model_key']);
        });

        // 3. ai_usage_logs — pencatatan token (sesuai aturan kejujuran data + UsageTracker)
        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->foreignId('model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->string('provider_name', 50)->index();
            $table->string('model_key', 120)->nullable();
            $table->string('task_type', 50)->default('general')->index();
            $table->string('priority', 20)->default('normal'); // low | normal | high
            $table->unsignedInteger('actual_tokens')->nullable(); // hanya diisi jika provider mengembalikan data resmi
            $table->unsignedInteger('estimated_tokens')->default(0);
            $table->string('source_type', 20)->default('estimated')->index(); // actual | estimated
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->unsignedInteger('latency_ms')->default(0);
            $table->boolean('is_fallback')->default(false);
            $table->string('status', 20)->index(); // success | failed
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // 4. ai_quota_snapshots — kuota yang diamati
        Schema::create('ai_quota_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->unsignedBigInteger('observed_remaining')->nullable();
            $table->timestamp('reset_at')->nullable();
            $table->string('source', 30)->default('manual_input'); // api | manual_input
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5a. projects — target & status proyek
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('goal')->nullable();
            $table->string('status', 30)->default('active')->index(); // planned | active | paused | completed
            $table->string('priority', 20)->default('normal'); // low | normal | high
            $table->date('target_date')->nullable();
            $table->timestamps();
        });

        // 5b. project_tasks — tahapan & bukti hasil kerja
        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->string('status', 30)->default('pending')->index(); // pending | in_progress | done | blocked
            $table->string('priority', 20)->default('normal'); // low | normal | high
            $table->string('evidence_url')->nullable();
            $table->text('evidence_text')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // 6. memories — 4 kelompok (personal/competency/project/activity)
        Schema::create('memories', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->index(); // personal | competency | project | activity
            $table->text('content');
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->boolean('is_editable')->default(true);
            $table->timestamps();
        });

        // 7. assessments — tes kecil & evaluasi 2 mingguan
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->string('competency_area', 100)->index();
            $table->unsignedTinyInteger('score')->nullable(); // 0 - 100
            $table->string('independence_level', 30)->index(); // mandiri | dibantu_ai | ikut_instruksi
            $table->text('evidence')->nullable();
            $table->timestamp('assessed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('memories');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('ai_quota_snapshots');
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};