<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedSmallInteger('sla_response_hours')->nullable()->after('is_active');
            $table->unsignedSmallInteger('sla_resolution_hours')->nullable()->after('sla_response_hours');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('sla_reminded_at')->nullable()->after('closed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('sla_reminded_at');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['sla_response_hours', 'sla_resolution_hours']);
        });
    }
};
