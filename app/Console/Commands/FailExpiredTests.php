<?php

namespace App\Console\Commands;

use App\Models\JobApplication;
use Illuminate\Console\Command;

class FailExpiredTests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fail-expired-tests {--dry-run : Simulasi tanpa mengubah data di database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menandai lamaran Reviewed yang melewati batas waktu tes online sebagai gagal otomatis (Rejected)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info('Memeriksa lamaran Reviewed yang melewati batas waktu pengerjaan tes...');

        $preview = JobApplication::syncExpiredTestFailures(dryRun: true);

        if ($preview->isEmpty()) {
            $this->info('Tidak ada lamaran yang perlu ditandai gagal otomatis.');

            return self::SUCCESS;
        }

        $this->warn("Ditemukan {$preview->count()} lamaran yang melewati batas waktu tes:");
        foreach ($preview as $app) {
            $name = $app->applicantProfile?->full_name ?? ('Pelamar #' . $app->profile_id);
            $jobTitle = $app->job?->title ?? ('Lowongan #' . $app->job_id);
            $deadlineWib = $app->test_deadline_at?->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB';
            $this->line(" - [ID: {$app->id}] {$name} | {$jobTitle} (Batas: {$deadlineWib})");
        }

        if ($isDryRun) {
            $this->info('[DRY RUN] Tidak ada perubahan data yang disimpan ke database.');

            return self::SUCCESS;
        }

        $processed = JobApplication::syncExpiredTestFailures(dryRun: false);

        $this->info("Berhasil menandai {$processed->count()} lamaran sebagai gagal otomatis karena melewati batas waktu tes.");

        return self::SUCCESS;
    }
}
