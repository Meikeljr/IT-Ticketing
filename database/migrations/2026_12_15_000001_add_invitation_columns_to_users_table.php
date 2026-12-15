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
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('invited_at')->nullable()->after('is_active');
            $table->timestamp('password_set_at')->nullable()->after('invited_at');
            $table->string('invitation_token', 64)->nullable()->after('password_set_at');
        });

        // Akun yang sudah ada sebelum mekanisme undangan dianggap sudah aktif.
        DB::table('users')
            ->whereNull('password_set_at')
            ->update(['password_set_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['invited_at', 'password_set_at', 'invitation_token']);
        });
    }
};
