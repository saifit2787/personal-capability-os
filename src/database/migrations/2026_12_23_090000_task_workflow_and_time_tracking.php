<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->text('description')->nullable()->after('title');
            $table->date('due_date')->nullable()->after('priority');
            $table->string('status_note', 255)->nullable()->after('status'); // alasan tunda / batal
        });

        // Alur status baru: proposed -> approved -> in_progress <-> paused -> done,
        // plus deferred (ditunda) dan cancelled (tidak jadi).
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->string('status', 30)->default('approved')->change();
        });

        // Data lama: "pending/todo" = siap dikerjakan, "blocked" = tidak dikerjakan sekarang.
        DB::table('project_tasks')->whereIn('status', ['pending', 'todo'])->update(['status' => 'approved']);
        DB::table('project_tasks')->where('status', 'blocked')->update(['status' => 'deferred']);

        Schema::create('task_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_task_id')->constrained('project_tasks')->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable(); // null = timer sedang berjalan
            $table->timestamps();

            $table->index(['project_task_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_time_entries');

        DB::table('project_tasks')->where('status', 'approved')->update(['status' => 'pending']);

        Schema::table('project_tasks', function (Blueprint $table) {
            $table->string('status', 30)->default('pending')->change();
            $table->dropColumn(['description', 'due_date', 'status_note']);
        });
    }
};
