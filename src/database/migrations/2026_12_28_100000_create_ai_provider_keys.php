<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_providers', function (Blueprint $table) {
            // Nilai yang dipakai: openai_compatible | gemini (divalidasi di model/FormRequest).
            $table->string('driver', 30)->default('openai_compatible');
            $table->unsignedInteger('timeout')->default(30);
        });

        Schema::create('ai_provider_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('label', 60);
            $table->text('api_key'); // ciphertext, dienkripsi cast 'encrypted' + APP_KEY
            $table->unsignedInteger('priority')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamp('cooldown_until')->nullable();
            $table->string('last_test_status', 30)->nullable();
            $table->timestamp('last_test_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            // Mempercepat pencarian key aktif urut prioritas untuk rotasi (Tahap 2/5).
            $table->index(['provider_id', 'is_active', 'priority'], 'ai_provider_keys_rotation_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_provider_keys');

        Schema::table('ai_providers', function (Blueprint $table) {
            $table->dropColumn(['driver', 'timeout']);
        });
    }
};
