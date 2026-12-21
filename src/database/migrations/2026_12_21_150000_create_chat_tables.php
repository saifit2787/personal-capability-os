<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150)->nullable();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('mode', 30)->default('general'); // general | learning | coach | work_execution (disiapkan untuk Workflows)
            $table->timestamps();

            $table->index('updated_at');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->string('role', 20); // user | assistant
            $table->longText('content');
            $table->string('provider_name', 50)->nullable(); // diisi untuk pesan assistant: model mana yang menjawab
            $table->string('model_key', 120)->nullable();
            $table->unsignedInteger('actual_tokens')->nullable(); // hanya dari data resmi provider
            $table->unsignedInteger('estimated_tokens')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
