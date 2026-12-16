<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('status', 40)->index();
            $table->string('title', 120);
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            // Lolos Berkas (Reviewed)
            [
                'status'     => 'Reviewed',
                'title'      => 'Standar (Batas Waktu Tes)',
                'body'       => 'Selamat! Anda lolos seleksi berkas administrasi. Mohon segera kerjakan ujian online dalam waktu {days} hari kerja ({days} x 24 jam kerja, Senin-Jumat) melalui menu Riwayat Lamaran sebelum batas waktu yang tertera.',
                'sort_order' => 1,
            ],
            [
                'status'     => 'Reviewed',
                'title'      => 'Ramah & Memotivasi',
                'body'       => 'Halo {name}, terima kasih telah melamar posisi {job}. Berkas Anda dinyatakan lolos seleksi administrasi! Silakan akses ujian online pada menu Riwayat Lamaran maksimal {days} hari kerja ke depan. Semoga sukses!',
                'sort_order' => 2,
            ],
            [
                'status'     => 'Reviewed',
                'title'      => 'Formal & Ringkas',
                'body'       => 'Dengan hormat, berkas lamaran Anda untuk posisi {job} telah memenuhi kualifikasi administrasi. Anda diundang mengikuti tahap Ujian Online dengan batas waktu {days} hari kerja melalui portal pelamar.',
                'sort_order' => 3,
            ],

            // Lolos Ujian (Shortlisted)
            [
                'status'     => 'Shortlisted',
                'title'      => 'Standar Lolos Ujian',
                'body'       => 'Selamat! Anda dinyatakan lolos tahap seleksi ujian online dan masuk ke dalam daftar kandidat terpilih (Shortlisted). Tim HR kami akan segera menginformasikan jadwal tahap wawancara.',
                'sort_order' => 1,
            ],
            [
                'status'     => 'Shortlisted',
                'title'      => 'Apresiasi Hasil Baik',
                'body'       => 'Halo {name}, hasil evaluasi ujian online Anda untuk posisi {job} memenuhi standar kualifikasi kami. Profil Anda kini masuk tahap Shortlisted dan tim HR akan menghubungi Anda untuk penjadwalan wawancara.',
                'sort_order' => 2,
            ],
            [
                'status'     => 'Shortlisted',
                'title'      => 'Siap Jadwal Wawancara',
                'body'       => 'Selamat, Anda telah berhasil melewati tahapan psikotes/ujian online untuk posisi {job}. Mohon pantau email, WhatsApp, serta menu Riwayat Lamaran secara berkala untuk undangan wawancara.',
                'sort_order' => 3,
            ],

            // Wawancara (Interview)
            [
                'status'     => 'Interview',
                'title'      => 'Undangan Umum',
                'body'       => 'Anda diundang untuk mengikuti tahap wawancara untuk posisi {job}. Silakan periksa detail waktu, lokasi atau link meeting, serta lakukan konfirmasi kehadiran pada akun Anda.',
                'sort_order' => 1,
            ],
            [
                'status'     => 'Interview',
                'title'      => 'Wajib Konfirmasi Kehadiran',
                'body'       => 'Halo {name}, jadwal wawancara Anda untuk posisi {job} telah tersedia. Harap segera melakukan konfirmasi kehadiran melalui tautan di email/WhatsApp atau portal Riwayat Lamaran sebelum sesi dimulai.',
                'sort_order' => 2,
            ],
            [
                'status'     => 'Interview',
                'title'      => 'Persiapan Wawancara',
                'body'       => 'Selamat memasuki tahap wawancara posisi {job}. Mohon hadir/bergabung 10 menit sebelum jadwal dan siapkan dokumen identitas serta portofolio pendukung bila diperlukan.',
                'sort_order' => 3,
            ],

            // Diterima (Accepted)
            [
                'status'     => 'Accepted',
                'title'      => 'Standar Penerimaan',
                'body'       => 'Selamat! Anda dinyatakan DITERIMA untuk bergabung bersama kami pada posisi {job}. Tim HR akan segera menghubungi Anda terkait proses offering letter dan administrasi onboarding.',
                'sort_order' => 1,
            ],
            [
                'status'     => 'Accepted',
                'title'      => 'Sambutan Hangat',
                'body'       => 'Kabar gembira {name}! Setelah melalui seluruh rangkaian seleksi, Anda resmi dinyatakan DITERIMA untuk posisi {job}. Selamat bergabung dan nantikan informasi offering resmi dari tim HR kami.',
                'sort_order' => 2,
            ],
            [
                'status'     => 'Accepted',
                'title'      => 'Koordinasi Offering & Mulai Kerja',
                'body'       => 'Dengan senang hati kami sampaikan bahwa Anda lolos seleksi akhir dan DITERIMA sebagai {job}. Tim HR akan mengirimkan Offering Letter serta jadwal mulai kerja dalam waktu dekat.',
                'sort_order' => 3,
            ],

            // Ditolak (Rejected)
            [
                'status'     => 'Rejected',
                'title'      => 'Sopan & Standar',
                'body'       => 'Terima kasih atas partisipasi Anda dalam proses seleksi posisi {job}. Saat ini kualifikasi Anda belum sesuai dengan kriteria yang kami butuhkan. Tetap semangat dan sukses untuk kesempatan berikutnya.',
                'sort_order' => 1,
            ],
            [
                'status'     => 'Rejected',
                'title'      => 'Simpan Profil untuk Peluang Lain',
                'body'       => 'Halo {name}, terima kasih telah mengikuti seleksi untuk posisi {job}. Untuk saat ini kami memilih kandidat lain yang lebih sesuai dengan kebutuhan tim, namun profil Anda akan kami simpan untuk peluang berikutnya.',
                'sort_order' => 2,
            ],
            [
                'status'     => 'Rejected',
                'title'      => 'Formal & Ringkas',
                'body'       => 'Dengan berat hati kami informasikan bahwa lamaran Anda untuk posisi {job} belum dapat kami lanjutkan ke tahap berikutnya. Kami sangat menghargai waktu serta antusiasme Anda selama proses seleksi.',
                'sort_order' => 3,
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('message_templates')->insert([
                'status'     => $row['status'],
                'title'      => $row['title'],
                'body'       => $row['body'],
                'is_active'  => true,
                'sort_order' => $row['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
    }
};
