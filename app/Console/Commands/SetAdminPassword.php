<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class SetAdminPassword extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:password
        {--email= : Email akun Admin yang diubah (default dari konfigurasi)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Atur ulang password akun Admin bersama (minimal 14 karakter)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->option('email') ?: config('ticketing.admin.email');

        $admin = User::query()
            ->where('email', $email)
            ->where('role', UserRole::Admin)
            ->first();

        if ($admin === null) {
            $this->error("Akun Admin dengan email [{$email}] tidak ditemukan.");

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password baru (minimal 14 karakter)');
        $confirmation = (string) $this->secret('Ulangi password baru');

        if ($password !== $confirmation) {
            $this->error('Konfirmasi password tidak sama.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', Password::min(14)]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin->forceFill([
            'password' => $password,
            'password_set_at' => now(),
        ])->save();

        $this->info('Password akun Admin berhasil diperbarui.');

        return self::SUCCESS;
    }
}
