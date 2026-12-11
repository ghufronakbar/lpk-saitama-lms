<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1C: the head of the LPK may give a reason when approving or
 * rejecting a proposed warning letter (K-084).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warning_letters', function (Blueprint $table) {
            $table->string('decision_note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('warning_letters', function (Blueprint $table) {
            $table->dropColumn('decision_note');
        });
    }
};
