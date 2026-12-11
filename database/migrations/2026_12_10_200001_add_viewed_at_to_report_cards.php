<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When a guardian first opened the signed report link (Fase 1D).
     */
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->timestamp('viewed_at')->nullable()->after('sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropColumn('viewed_at');
        });
    }
};
