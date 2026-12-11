<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Rebuild the demo installation from scratch (K-098). Demo dates are
 * relative to the day the seeder runs, so a demo left for days shows stale
 * "today" sessions; run this before a presentation, or nightly through the
 * scheduler with LMS_DEMO_AUTO_RESET=true. Refuses to run in production.
 */
class DemoReset extends Command
{
    protected $signature = 'lms:demo-reset {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Hapus semua data dan isi ulang data demo (bukan untuk produksi)';

    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('Ditolak: APP_ENV=production. Perintah ini menghapus semua data dan hanya untuk instalasi demo.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Semua data akan dihapus dan diisi ulang dengan data demo. Lanjutkan?')) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->call('optimize:clear');

        $this->info('Data demo dibuat ulang per '.now()->translatedFormat('j F Y H:i').'. Semua pengguna perlu login lagi.');

        return self::SUCCESS;
    }
}
