<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal Pengiriman Email Rekomendasi Lowongan Kerja Sesuai Pilihan Pelamar
Schedule::command('app:send-job-recommendations Harian')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('app:send-job-recommendations Mingguan')->weeklyOn(1, '08:00')->withoutOverlapping(); // Setiap Senin jam 08:00
Schedule::command('app:send-job-recommendations Bulanan')->monthlyOn(1, '08:00')->withoutOverlapping();  // Tanggal 1 setiap bulan jam 08:00

// Jadwal Otomatis Penutupan Lowongan yang Melewati Batas Tanggal (Deadline)
Schedule::command('app:close-expired-jobs')->hourly()->withoutOverlapping();

// Jadwal Penanda Kontrak Karyawan yang Sudah Berakhir (role akun tidak diubah)
Schedule::command('app:mark-expired-contracts')->dailyAt('00:10')->withoutOverlapping();

// Jadwal Otomatis Penandaan Gagal bagi Pelamar yang Melewati Batas Waktu Tes Online
Schedule::command('app:fail-expired-tests')->everyThirtyMinutes()->withoutOverlapping();

// Jadwal Pengingat Konfirmasi Kehadiran Wawancara H-1 (Email & WhatsApp)
Schedule::command('app:send-interview-reminders')->hourly()->withoutOverlapping();

