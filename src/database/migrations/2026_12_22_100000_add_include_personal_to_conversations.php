<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            // Privasi: memori personal & aktivitas HANYA dikirim ke AI jika dinyalakan per percakapan.
            $table->boolean('include_personal')->default(false)->after('mode');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('include_personal');
        });
    }
};
