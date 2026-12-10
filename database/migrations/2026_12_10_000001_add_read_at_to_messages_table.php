<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->timestamp('read_at')->nullable();
            $table->index(['conversation_id', 'read_at']);
        });

        // There is no read history for messages sent before this feature.
        DB::table('messages')->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['conversation_id', 'read_at']);
            $table->dropColumn('read_at');
        });
    }
};
