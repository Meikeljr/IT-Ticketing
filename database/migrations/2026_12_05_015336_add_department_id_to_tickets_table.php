<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('department_id')
                ->nullable()
                ->after('category_id')
                ->constrained()
                ->restrictOnDelete();
        });

        DB::table('tickets')
            ->whereNull('department_id')
            ->update([
                'department_id' => DB::raw(
                    '(SELECT users.department_id FROM users WHERE users.id = tickets.created_by)',
                ),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('department_id');
        });
    }
};
