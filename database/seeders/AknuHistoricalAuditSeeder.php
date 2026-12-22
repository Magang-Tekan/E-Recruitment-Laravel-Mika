<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Degree;
use App\Models\Department;
use App\Models\Job;
use App\Models\Major;
use App\Models\OfferingLetter;
use App\Models\OfferingLetterTemplate;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeder data historis pra-sistem untuk Aknu Hendri Handoko (berdasarkan CV).
 *
 * TIDAK didaftarkan di DatabaseSeeder.php agar tidak otomatis jalan saat fresh seed / CI/CD.
 * Jalankan manual:
 *   php artisan db:seed --class=AknuHistoricalAuditSeeder --force
 *
 * PENTING: Sebelum dijalankan di production/VPS, sesuaikan bagian KONFIGURASI di bawah
 * (terutama NIK, nominal gaji, posisi/lowongan, nomor surat, dan tipe kepegawaian)
 * agar sesuai dengan dokumen Offering Letter fisik asli.
 */
class AknuHistoricalAuditSeeder extends Seeder
{
    public function run(): void
    {
        // =====================================================================
        // KONFIGURASI (Sesuaikan dengan data fisik asli sebelum run di VPS)
        // =====================================================================
        $appTz = config('app.timezone', 'Asia/Jakarta');

        $accountCreatedAt = Carbon::parse('2026-07-27 09:00:00', 'Asia/Jakarta')->timezone($appTz);
        $reviewedAt = Carbon::parse('2026-07-28 08:30:00', 'Asia/Jakarta')->timezone($appTz);
        $testDate = Carbon::parse('2026-07-28 09:00:00', 'Asia/Jakarta')->timezone($appTz);
        $interviewDate = Carbon::parse('2026-07-30 10:00:00', 'Asia/Jakarta')->timezone($appTz);
        $offeringLetterAt = Carbon::parse('2026-07-31 10:00:00', 'Asia/Jakarta')->timezone($appTz);
        $offeringExpiredAt = Carbon::parse('2026-08-02 23:59:59', 'Asia/Jakarta')->timezone($appTz);
        $joinDate = '2026-08-03';
        $contractEndDate = null; // Isi mis. '2027-08-02' jika status kontrak (PKWT)

        $interviewLocation = null; // null = pakai alamat perusahaan / lokasi lowongan
        $interviewMeetingLink = null; // Isi URL jika wawancara dilakukan online
        $interviewerUserId = null; // null = fallback ke user admin

        $nik = null; // Isi 16 digit NIK asli jika tersedia
        $email = 'aknuhandoko@gmail.com';
        $fullName = 'Aknu Hendri Handoko';
        $phone = '+62 899 5211 658';

        $letterNumber = 'OL/2026/07/0001';
        $targetJobTitle = 'Field Engineer';
        $targetCompanyName = 'PT Autentik Karya Analitika';
        $targetDepartmentKeyword = 'FIELD';
        $newJobEmploymentType = 'Contract'; // 'Contract' | 'Full-time' (dipakai jika lowongan belum ada)
        $templateName = 'Offering Letter Formal (Tanpa Tabel)';

        $salaryAmount = 3700000; // Rp 3.700.000
        $benefits = null; // Opsional: isi tunjangan/benefit sesuai OL fisik
        $employeeTypeOverride = null; // null = ikuti lowongan, atau 'permanent' | 'contract' | 'probation' | 'internship'
        $workLocationOverride = null; // null = ikuti lokasi lowongan

        // Tanda tangan (relatif terhadap storage/app/public/)
        // Disarankan upload langsung ke volume VPS, atau (khusus repo PRIVATE) taruh di database/seeders/assets/:
        //   - Pelamar   : database/seeders/assets/aknu-hendri-handoko.png
        //   - HRD/Admin : database/seeders/assets/hrd-admin.png
        $applicantSignaturePath = 'signatures/aknu-hendri-handoko.png';
        $applicantSignatureSeedAsset = database_path('seeders/assets/aknu-hendri-handoko.png');

        $adminSignaturePath = 'signatures/admin/hrd-admin.png';
        $adminSignatureSeedAsset = database_path('seeders/assets/hrd-admin.png');
        // Fallback jika file hrd-admin.png tidak ada: isi path manual atau null = pakai signature_path milik user admin
        $adminSignaturePathOverride = null;
        // Tanggal tanda tangan sesuai dokumen OL fisik asli (ubah jika berbeda)
        $signedAt = Carbon::parse('2026-07-31 15:00:00', 'Asia/Jakarta')->timezone($appTz);

        $migrationNote = 'Data historis / migrasi arsip pra-sistem (Offering Letter fisik tertanggal 31 Juli 2026, mulai masuk 3 Agustus 2026).';

        // =====================================================================
        // LOOKUP RELASI MASTER
        // =====================================================================
        $applicantRoleId = Role::whereRaw('LOWER(name) = ?', ['applicant'])->value('id') ?? 3;
        $adminUserId = User::whereHas('role', fn ($q) => $q->whereRaw('LOWER(name) = ?', ['admin']))
            ->whereNotNull('signature_path')
            ->orderBy('id')
            ->value('id')
            ?? User::whereHas('role', fn ($q) => $q->whereRaw('LOWER(name) = ?', ['admin']))
                ->orderBy('id')
                ->value('id')
            ?? User::where('role_id', 1)->orderBy('id')->value('id')
            ?? User::orderBy('id')->value('id');

        if (! $adminUserId) {
            $this->command?->error('Admin user tidak ditemukan. Pastikan data user admin sudah ada.');
            return;
        }

        // Cari lowongan Field Engineer; jika belum ada, buat sebagai arsip (status Closed)
        $job = Job::with(['company', 'department'])
            ->whereRaw('LOWER(title) = ?', [strtolower($targetJobTitle)])
            ->first();

        if (! $job) {
            $company = Company::whereRaw('LOWER(name) = ?', [strtolower($targetCompanyName)])->first()
                ?? Company::orderBy('id')->first();
            $department = Department::where('company_id', $company?->id)
                ->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($targetDepartmentKeyword) . '%'])
                ->first()
                ?? Department::where('company_id', $company?->id)->first();

            if (! $company || ! $department) {
                $this->command?->error('Company atau Department tidak ditemukan untuk membuat lowongan Field Engineer.');
                return;
            }

            $job = Job::create([
                'company_id' => $company->id,
                'department_id' => $department->id,
                'title' => $targetJobTitle,
                'description' => 'Lowongan historis pra-sistem untuk posisi Field Engineer (arsip migrasi audit).',
                'employment_type' => $newJobEmploymentType,
                'location' => $company->city ?: 'Semarang',
                'salary_min' => $salaryAmount,
                'salary_max' => $salaryAmount,
                'quota' => 1,
                'deadline' => '2026-07-30',
                'status' => 'Closed',
            ]);
            $job->load(['company', 'department']);
            $this->command?->info("Lowongan arsip '{$job->title}' dibuat (status Closed, {$company->name} / {$department->name}).");
        }

        $template = OfferingLetterTemplate::firstOrCreate(
            ['name' => $templateName],
            [
                'employee_type' => null,
                'header_html' => '<img src="/images/offering-header.png" style="width:100%;height:auto;display:block;">',
                'footer_html' => '<img src="/images/offering-footer.png" style="width:100%;height:auto;display:block;">',
                'settings' => [
                    'paperSize' => 'a4',
                    'paperLabel' => 'A4',
                    'pageWidthCm' => 21,
                    'pageHeightCm' => 29.7,
                    'orientation' => 'portrait',
                    'marginTop' => 2.54,
                    'marginBottom' => 2.54,
                    'marginLeft' => 2.54,
                    'marginRight' => 2.54,
                    'lineSpacing' => '1.15',
                    'showHeader' => true,
                    'showFooter' => true,
                    'pageNumberPos' => 'bottom',
                ],
                'content' => '<h2 style="text-align: center;">SURAT PENAWARAN KERJA (OFFERING LETTER)</h2><p style="text-align: center;">Nomor: <span style="color: rgb(220, 38, 38);">{{nomor_surat}}</span></p><p>Kepada Yth,<br><span style="color: rgb(220, 38, 38);"><strong>{{nama_kandidat}}</strong></span><br><span style="color: rgb(220, 38, 38);">{{email_kandidat}}</span><br>Di Tempat</p><p>Dengan hormat,</p><p style="text-align: justify;">Sehubungan dengan proses seleksi yang telah Anda ikuti di <span style="color: rgb(220, 38, 38);"><strong>{{nama_perusahaan}}</strong></span>, kami dengan senang hati menyampaikan penawaran kerja kepada Anda untuk bergabung dengan rincian sebagai berikut:</p><p><strong>Rincian Penawaran Kerja:</strong></p><ul><li><p><strong>Posisi / Jabatan:</strong> <span style="color: rgb(220, 38, 38);">{{posisi}}</span></p></li><li><p><strong>Departemen:</strong> <span style="color: rgb(220, 38, 38);">{{departemen}}</span></p></li><li><p><strong>Status Kepegawaian:</strong> <span style="color: rgb(220, 38, 38);">{{tipe_karyawan}}</span></p></li><li><p><strong>Gaji Pokok:</strong> <span style="color: rgb(220, 38, 38);">{{gaji}}</span> per bulan</p></li><li><p><strong>Tunjangan &amp; Benefit:</strong> <span style="color: rgb(220, 38, 38);">{{benefit}}</span></p></li><li><p><strong>Tanggal Bergabung:</strong> <span style="color: rgb(220, 38, 38);">{{tanggal_masuk}}</span></p></li><li><p><strong>Lokasi Kerja:</strong> <span style="color: rgb(220, 38, 38);">{{lokasi_kerja}}</span></p></li></ul><p style="text-align: justify;">Penawaran ini berlaku hingga tanggal <span style="color: rgb(220, 38, 38);"><strong>{{batas_respon}}</strong></span>. Apabila Anda menyetujui seluruh syarat dan ketentuan di atas, silakan menandatangani surat penawaran ini sebagai bentuk konfirmasi penerimaan.</p><p>Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p><table data-sig-grid="true" style="min-width: 50px;"><colgroup><col style="min-width: 25px;"><col style="min-width: 25px;"></colgroup><tbody><tr><td><p style="text-align: center;"><strong>Pihak Perusahaan,</strong><br>HRD / Management<br><br><br><br>_________________________<br><strong>HRD </strong><span style="color: rgb(220, 38, 38);"><strong>{{nama_perusahaan}}</strong></span></p></td><td><p style="text-align: center;"><strong>Menyetujui,</strong><br>Kandidat / Pelamar<br><br><br><br>_________________________<br><span style="color: rgb(220, 38, 38);"><strong>{{nama_kandidat}}</strong></span></p></td></tr></tbody></table>',
                'is_active' => true,
                'created_by' => $adminUserId,
            ]
        );
        if ($template->wasRecentlyCreated) {
            $this->command?->info("Template '{$template->name}' dibuat otomatis di database (id={$template->id}).");
        }

        $degreeId = Degree::where('name', 'like', '%S1%')->value('id');
        $majorId = Major::whereRaw('LOWER(name) = ?', ['teknik sipil'])->value('id');

        $employeeType = $employeeTypeOverride ?: OfferingLetter::inferEmployeeTypeFromJob($job->employment_type);
        $workLocation = $workLocationOverride ?: ($job->location ?: 'Semarang');

        // Jika file TTD ada di database/seeders/assets/, salin ke public disk (volume app_storage)
        $copySeedSignature = function (?string $relativeTarget, string $seedAsset, string $label): bool {
            if (! $relativeTarget || ! is_file($seedAsset)) {
                return false;
            }

            $bytes = @file_get_contents($seedAsset);
            if ($bytes === false || $bytes === '') {
                $this->command?->error("Gagal membaca file aset TTD {$label}: {$seedAsset}");
                return false;
            }

            $absTarget = storage_path('app/public/' . ltrim($relativeTarget, '/'));
            $written = Storage::disk('public')->put($relativeTarget, $bytes);

            if (! $written || ! is_file($absTarget) || (int) @filesize($absTarget) === 0) {
                $dir = dirname($absTarget);
                if (! is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $written = @file_put_contents($absTarget, $bytes) !== false;
            }

            if ($written && is_file($absTarget) && (int) @filesize($absTarget) > 0) {
                @chmod($absTarget, 0644);
                $size = (int) @filesize($absTarget);
                $this->command?->info("File TTD {$label} berhasil disalin ke storage/app/public/{$relativeTarget} ({$size} bytes).");
                return true;
            }

            $this->command?->error("GAGAL menyalin file TTD {$label} ke {$absTarget} (cek permission/owner storage/app/public/signatures).");
            return false;
        };

        $copySeedSignature($applicantSignaturePath, $applicantSignatureSeedAsset, 'pelamar');
        $adminAssetCopied = $copySeedSignature($adminSignaturePath, $adminSignatureSeedAsset, 'HRD/Admin');

        $adminUser = User::find($adminUserId);
        $resolvedApplicantSig = OfferingLetter::resolvePublicStorageFilePath($applicantSignaturePath)
            ? $applicantSignaturePath
            : null;
        $candidateAdminSig = $adminAssetCopied
            ? $adminSignaturePath
            : ($adminSignaturePathOverride
                ?: (OfferingLetter::resolvePublicStorageFilePath($adminSignaturePath) ? $adminSignaturePath : ($adminUser?->signature_path ?: null)));
        $resolvedAdminSig = OfferingLetter::resolvePublicStorageFilePath($candidateAdminSig)
            ? $candidateAdminSig
            : null;

        if ($applicantSignaturePath && ! $resolvedApplicantSig) {
            $this->command?->warn("File TTD pelamar belum ditemukan di storage/app/public/{$applicantSignaturePath} maupun database/seeders/assets/.");
        }
        if (! $resolvedAdminSig) {
            $this->command?->warn("File TTD HRD/Admin belum ditemukan di database/seeders/assets/hrd-admin.png maupun pada profil user admin.");
        }

        DB::transaction(function () use (
            $accountCreatedAt,
            $reviewedAt,
            $testDate,
            $interviewDate,
            $offeringLetterAt,
            $offeringExpiredAt,
            $joinDate,
            $contractEndDate,
            $interviewLocation,
            $interviewMeetingLink,
            $interviewerUserId,
            $nik,
            $email,
            $fullName,
            $phone,
            $letterNumber,
            $salaryAmount,
            $benefits,
            $employeeType,
            $workLocation,
            $resolvedApplicantSig,
            $resolvedAdminSig,
            $signedAt,
            $migrationNote,
            $applicantRoleId,
            $adminUserId,
            $job,
            $template,
            $degreeId,
            $majorId
        ) {
            // 1. Users (created_at = 27 Juli 2026)
            $existingUser = DB::table('users')->where('email', $email)->first();

            if ($existingUser) {
                $userId = $existingUser->id;
                DB::table('users')->where('id', $userId)->update([
                    'name' => $fullName,
                    'nik' => $nik ?? $existingUser->nik,
                    'created_at' => $accountCreatedAt,
                    'updated_at' => $accountCreatedAt,
                ]);
            } else {
                $userId = DB::table('users')->insertGetId([
                    'role_id' => $applicantRoleId,
                    'nik' => $nik,
                    'name' => $fullName,
                    'email' => $email,
                    'email_verified_at' => $accountCreatedAt,
                    'password' => Hash::make(Str::random(32)),
                    'created_at' => $accountCreatedAt,
                    'updated_at' => $accountCreatedAt,
                ]);
            }

            // 2. Applicant Profile (sesuai CV)
            $profileData = [
                'nik' => $nik,
                'full_name' => $fullName,
                'gender' => 'Laki-laki',
                'phone' => $phone,
                'city' => 'Kabupaten Semarang',
                'province' => 'Jawa Tengah',
                'about_me' => 'Saya berpengalaman dalam menyelenggarakan event dan kegiatan online maupun offline sebagai ketua dan divisi acara dalam kegiatan organisasi. Saya juga berpengalaman dalam membuat laporan, menganalisis dan mengevaluasi data. Terlatih menggunakan software pengolah data (Microsoft Office), AutoCad, SketchUp, Inventor, Solidwork, SAP2000, Photoshop, CorelDraw. Terbiasa dengan lingkungan yang baru dan mudah beradaptasi, dapat melakukan pekerjaan secara individu dan kelompok.',
                'created_at' => $accountCreatedAt,
                'updated_at' => $offeringLetterAt,
            ];

            $existingProfile = DB::table('applicant_profile')->where('user_id', $userId)->first();

            if ($existingProfile) {
                $profileId = $existingProfile->id;
                DB::table('applicant_profile')->where('id', $profileId)->update($profileData);
            } else {
                $profileId = DB::table('applicant_profile')->insertGetId(array_merge(
                    ['user_id' => $userId],
                    $profileData
                ));
            }

            // Bersihkan child records profil milik Aknu saja agar seeder idempotent
            DB::table('educations')->where('profile_id', $profileId)->delete();
            DB::table('work_experiences')->where('profile_id', $profileId)->delete();
            DB::table('organizations')->where('profile_id', $profileId)->delete();
            DB::table('trainings')->where('profile_id', $profileId)->delete();
            DB::table('skills')->where('profile_id', $profileId)->delete();
            DB::table('social_medias')->where('profile_id', $profileId)->delete();
            DB::table('languages')->where('profile_id', $profileId)->delete();

            // 3. Pendidikan (CV: Universitas Semarang 2018-2022, S1 Teknik Sipil, IPK 3.35)
            DB::table('educations')->insert([
                'profile_id' => $profileId,
                'school_name' => 'Universitas Semarang',
                'degree' => 'S1',
                'degree_id' => $degreeId,
                'major' => 'Teknik Sipil',
                'major_id' => $majorId,
                'study_program' => 'Teknik Sipil',
                'start_year' => 2018,
                'end_year' => 2022,
                'gpa' => 3.35,
                'description' => implode("\n", [
                    '- Mempelajari tentang bidang teknik sipil seperti struktur bangunan, struktur jalan dan jembatan, manajemen konstruksi, rekayasa pengairan, geoteknik, perencanaan proyek, analisis teknis, K3.',
                    '- Mempelajari dan mampu mengoperasikan aplikasi AutoCAD dan SAP2000.',
                    '- Mempelajari dan mampu mengoperasikan aplikasi Microsoft Office dan Microsoft 365.',
                ]),
            ]);

            // 4. Pengalaman Kerja (6 entri sesuai CV)
            DB::table('work_experiences')->insert([
                [
                    'profile_id' => $profileId,
                    'company_name' => 'PT Tarunakusuma Purinusa',
                    'company_address' => 'Ungaran',
                    'position' => 'Staff Sipil',
                    'employment_type' => 'Full-time',
                    'start_date' => '2025-09-01',
                    'end_date' => '2026-05-31',
                    'currently_working' => false,
                    'description' => implode("\n", [
                        '- Mengawasi proyek pembangunan gedung mesin dan melakukan inspeksi pelaporan serta standar di setiap progres pekerjaan.',
                        '- Membuat gambar teknis maupun desain gambar bangunan secara 2D dan 3D pada setiap project.',
                        '- Melakukan perbaikan dan pemeliharaan bangunan maupun utilitas lainnya dalam menunjang sarana prasarana proses produksi.',
                    ]),
                ],
                [
                    'profile_id' => $profileId,
                    'company_name' => 'PT Indo Makmur Foods',
                    'company_address' => 'Ungaran',
                    'position' => 'Teknisi Drafter',
                    'employment_type' => 'Full-time',
                    'start_date' => '2025-06-01',
                    'end_date' => '2025-08-31',
                    'currently_working' => false,
                    'description' => implode("\n", [
                        '- Membuat gambar teknis berupa 2D dan 3D yang detail, mencakup dimensi, bahan, dan spesifikasi lainnya untuk berbagai komponen mesin atau sistem yang diproduksi.',
                        '- Memahami dan menafsirkan spesifikasi desain yang diberikan oleh manajemen atau vendor, dan menerjemahkan ke dalam gambar teknis yang jelas dan akurat.',
                        '- Bekerja sama dengan manajemen, vendor, dan personel produksi untuk memastikan bahwa gambar yang dibuat sesuai dengan kebutuhan dan standar produksi makanan frozen foods.',
                    ]),
                ],
                [
                    'profile_id' => $profileId,
                    'company_name' => 'Eduprima Tutor Center',
                    'company_address' => 'Semarang',
                    'position' => 'Freelance Tutor',
                    'employment_type' => 'Freelance',
                    'start_date' => '2025-08-01',
                    'end_date' => '2025-09-30',
                    'currently_working' => false,
                    'description' => implode("\n", [
                        '- Melakukan pembelajaran secara freelance secara online atau offline kepada para siswa melalui platform Eduprima.',
                        '- Pembelajaran materi dasar-dasar AutoCAD 2D dan 3D.',
                        '- Membuat hasil laporan evaluasi pembelajaran terhadap perkembangan siswa.',
                    ]),
                ],
                [
                    'profile_id' => $profileId,
                    'company_name' => 'Dinas Perumahan dan Kawasan Permukiman',
                    'company_address' => 'Salatiga',
                    'position' => 'Tenaga Surveyor Database',
                    'employment_type' => 'Contract',
                    'start_date' => '2023-03-01',
                    'end_date' => '2025-04-30',
                    'currently_working' => false,
                    'description' => implode("\n", [
                        '- Melakukan survey pengukuran Prasarana, Sarana, dan Utilitas (PSU) pada perumahan atau kaveling yang masuk dalam database.',
                        '- Membuat siteplan hasil pengukuran PSU dan potongan jalan.',
                        '- Membuat hasil laporan berupa formulir survey dan formulir gambar terhadap perumahan atau kaveling yang sudah disurvey.',
                    ]),
                ],
                [
                    'profile_id' => $profileId,
                    'company_name' => 'PT Semarang Herbal Indoplant',
                    'company_address' => 'Ungaran',
                    'position' => 'Helper Produksi',
                    'employment_type' => 'Full-time',
                    'start_date' => '2022-10-01',
                    'end_date' => '2023-02-28',
                    'currently_working' => false,
                    'description' => implode("\n", [
                        '- Membantu proses produksi jamu grabahan, serta melakukan penuangan dan pembuangan ampas grabahan.',
                        '- Menjaga kebersihan lingkungan ruang produksi dari serpihan debu grabahan maupun debu mesin produksi.',
                    ]),
                ],
                [
                    'profile_id' => $profileId,
                    'company_name' => 'PT Borobudur Entana Cipta',
                    'company_address' => 'Semarang',
                    'position' => 'Magang Kerja Praktek',
                    'employment_type' => 'Magang / Internship',
                    'start_date' => '2021-07-01',
                    'end_date' => '2021-10-31',
                    'currently_working' => false,
                    'description' => implode("\n", [
                        '- Mengawasi pekerjaan pembangunan struktur gedung 3 lantai di Politeknik Kesehatan Kemenkes Semarang.',
                        '- Membuat laporan pekerjaan harian dan mingguan mengenai progres pekerjaan pembangunan proyek tersebut.',
                    ]),
                ],
            ]);

            // 5. Organisasi / Aktivitas
            DB::table('organizations')->insert([
                'profile_id' => $profileId,
                'name' => 'Himpunan Mahasiswa Jurusan Teknik Sipil Universitas Semarang',
                'position' => 'Koordinator Departemen Dalam Negeri',
                'description' => implode("\n", [
                    '- Mengoordinir anggota dan bertanggung jawab mengenai berbagai kegiatan atau aktivitas di lingkup jurusan.',
                    '- Berkomunikasi dengan pihak jurusan dan pihak mahasiswa mengenai berbagai kegiatan atau permasalahan di lingkup jurusan.',
                ]),
                'is_active' => false,
                'start_month' => '-',
                'start_year' => 2019,
                'end_month' => '-',
                'end_year' => 2020,
            ]);

            // 6. Pelatihan
            DB::table('trainings')->insert([
                [
                    'profile_id' => $profileId,
                    'name' => 'Microsoft Office 2013 dan Microsoft 365 (2021) - Mempelajari perangkat lunak perkantoran dan aplikasi cloud Microsoft.',
                    'certificate_path' => null,
                ],
                [
                    'profile_id' => $profileId,
                    'name' => 'AutoCad dan SAP2000 (2022) - Menggambar desain 2D/3D digital dan analisis struktur bangunan.',
                    'certificate_path' => null,
                ],
            ]);

            // 7. Keterampilan (Softskills = general, Hardskills = computer)
            $softSkills = [
                'Leadership',
                'Komunikasi yang baik',
                'Bekerjasama dalam tim',
                'Kritis',
                'Kemampuan analisis yang baik',
                'Problem Solving',
                'Public Speaking',
            ];

            $hardSkills = [
                'Microsoft Office (Word, Excel, Powerpoint)',
                'Microsoft 365',
                'Adobe Photoshop',
                'AutoCAD',
                'SAP2000',
                'Sketch Up',
                'Solidwork',
                'Inventor',
                'Corel Draw',
            ];

            $skillRows = [];
            foreach ($softSkills as $skill) {
                $skillRows[] = [
                    'profile_id' => $profileId,
                    'category' => 'general',
                    'name' => $skill,
                ];
            }
            foreach ($hardSkills as $skill) {
                $skillRows[] = [
                    'profile_id' => $profileId,
                    'category' => 'computer',
                    'name' => $skill,
                ];
            }
            DB::table('skills')->insert($skillRows);

            // 8. Media Sosial (LinkedIn)
            DB::table('social_medias')->insert([
                'profile_id' => $profileId,
                'platform_name' => 'LinkedIn',
                'url' => 'https://www.linkedin.com/in/aknuhendrihandoko',
            ]);

            // 9. Bahasa
            DB::table('languages')->insert([
                'profile_id' => $profileId,
                'name' => 'Bahasa Indonesia',
                'oral' => 'baik',
                'written' => 'baik',
                'conversation' => 'baik',
            ]);

            // 10. Job Application (applied_at = 27 Juli 2026, status = Accepted)
            // Jika sebelumnya seeder sempat mengaitkan OL ke lowongan lain, pindahkan ke job_id terbaru agar tidak duplikat.
            $existingOl = DB::table('offering_letters')
                ->where('letter_number', $letterNumber)
                ->first();

            $existingApp = DB::table('job_applications')
                ->where('profile_id', $profileId)
                ->when(
                    $existingOl,
                    fn ($q) => $q->where(function ($sub) use ($job, $existingOl) {
                        $sub->where('job_id', $job->id)
                            ->orWhere('id', $existingOl->job_application_id);
                    }),
                    fn ($q) => $q->where('job_id', $job->id)
                )
                ->first();

            $jobAppData = [
                'job_id' => $job->id,
                'status' => 'Accepted',
                'applied_at' => $accountCreatedAt,
                'notes' => $migrationNote,
            ];

            if ($existingApp) {
                $jobAppId = $existingApp->id;
                DB::table('job_applications')->where('id', $jobAppId)->update($jobAppData);
            } else {
                $jobAppId = DB::table('job_applications')->insertGetId(array_merge([
                    'profile_id' => $profileId,
                ], $jobAppData));
            }

            // 11. Application Status History (idempotent per job_applications_id)
            // Timeline pra-sistem: Daftar (27 Jul) -> Berkas & Tes (28 Jul) -> Wawancara (30 Jul) -> OL / Diterima (31 Jul)
            // Catatan audit: tes DISC & PAPI tidak diisi jawaban/skor rekaan agar integritas data tetap terjaga.
            DB::table('application_status_history')
                ->where('job_applications_id', $jobAppId)
                ->delete();

            DB::table('application_status_history')->insert([
                [
                    'job_applications_id' => $jobAppId,
                    'status' => 'Submitted',
                    'notes' => 'Registrasi & pencatatan data historis pelamar pra-sistem.',
                    'changed_by' => $userId,
                    'changed_at' => $accountCreatedAt,
                ],
                [
                    'job_applications_id' => $jobAppId,
                    'status' => 'Reviewed',
                    'notes' => 'Lolos seleksi berkas/administrasi pra-sistem (arsip historis).',
                    'changed_by' => $adminUserId,
                    'changed_at' => $reviewedAt,
                ],
                [
                    'job_applications_id' => $jobAppId,
                    'status' => 'Shortlisted',
                    'notes' => 'Tahap tes (DISC & PAPI Kostick) dilaksanakan pra-sistem pada 28 Juli 2026. Lembar jawaban/skor asli tidak diinput ke sistem (arsip historis).',
                    'changed_by' => $adminUserId,
                    'changed_at' => $testDate,
                ],
                [
                    'job_applications_id' => $jobAppId,
                    'status' => 'Interview',
                    'notes' => 'Wawancara dilaksanakan pra-sistem pada 30 Juli 2026 (arsip historis).',
                    'changed_by' => $adminUserId,
                    'changed_at' => $interviewDate,
                ],
                [
                    'job_applications_id' => $jobAppId,
                    'status' => 'Accepted',
                    'notes' => $migrationNote,
                    'changed_by' => $adminUserId,
                    'changed_at' => $offeringLetterAt,
                ],
            ]);

            // 11b. Interview Schedule (idempotent per job_applications_id)
            $interviewData = [
                'job_applications_id' => $jobAppId,
                'users_id' => $interviewerUserId ?: $adminUserId,
                'interview_date' => $interviewDate,
                'location' => $interviewLocation ?: ($job->company?->formatted_address ?: $workLocation),
                'meeting_link' => $interviewMeetingLink,
                'status' => 'Completed',
                'notes' => 'Wawancara historis pra-sistem (30 Juli 2026). Tidak ada log undangan email/WA karena dilakukan sebelum sistem digunakan.',
                'confirmation_status' => 'confirmed',
                'confirmation_channel' => null,
                'confirmation_notes' => null,
                'confirmed_at' => null,
                'email_invitation_sent_at' => null,
                'whatsapp_invitation_sent_at' => null,
                'reminder_sent_at' => null,
            ];

            $existingInterview = DB::table('interview_schedule')
                ->where('job_applications_id', $jobAppId)
                ->first();

            if ($existingInterview) {
                DB::table('interview_schedule')->where('id', $existingInterview->id)->update($interviewData);
            } else {
                DB::table('interview_schedule')->insert($interviewData);
            }

            // 12. Offering Letter (created_at = 31 Juli 2026, join_date = 3 Agustus 2026)
            $checklistItems = [
                ['question' => 'Saya siap mulai bekerja pada tanggal yang tercantum.', 'agreed' => true],
                ['question' => 'Saya menyetujui paket kompensasi/gaji yang ditawarkan.', 'agreed' => true],
                ['question' => 'Saya menyetujui seluruh ketentuan dan peraturan perusahaan.', 'agreed' => true],
            ];

            $renderedContent = null;
            if ($template) {
                $renderedContent = $this->renderTemplateContent($template, [
                    'candidate_name' => $fullName,
                    'candidate_email' => $email,
                    'letter_number' => $letterNumber,
                    'position_title' => $job->title,
                    'department' => $job->department?->name ?? '-',
                    'employee_type' => $employeeType,
                    'salary_amount' => $salaryAmount,
                    'benefits' => $benefits,
                    'join_date' => $joinDate,
                    'contract_end_date' => $employeeType === 'permanent' ? null : $contractEndDate,
                    'work_location' => $workLocation,
                    'expired_at' => $offeringExpiredAt,
                    'company_name' => $job->company?->name ?? config('app.name'),
                ]);
            }

            $targetOl = $existingOl ?: DB::table('offering_letters')
                ->where('job_application_id', $jobAppId)
                ->first();

            $finalAdminSig = $resolvedAdminSig ?: ($targetOl->admin_signature_path ?? null);
            $finalApplicantSig = $resolvedApplicantSig ?: ($targetOl->signature_path ?? null);
            $finalSignedAt = $finalApplicantSig
                ? ($resolvedApplicantSig ? $signedAt : ($targetOl->signed_at ?? $signedAt))
                : null;

            $offeringData = [
                'job_application_id' => $jobAppId,
                'created_by' => $adminUserId,
                'offering_letter_template_id' => $template?->id,
                'letter_number' => $letterNumber,
                'position_title' => $job->title,
                'employee_type' => $employeeType,
                'department' => $job->department?->name,
                'salary_amount' => $salaryAmount,
                'benefits' => $benefits,
                'join_date' => $joinDate,
                'contract_end_date' => $employeeType === 'permanent' ? null : $contractEndDate,
                'work_location' => $workLocation,
                'expired_at' => $offeringExpiredAt,
                'notes' => $migrationNote,
                'rendered_content' => $renderedContent,
                'checklist_items' => json_encode($checklistItems),
                'status' => 'accepted',
                'admin_signature_path' => $finalAdminSig,
                'signature_path' => $finalApplicantSig,
                'signed_at' => $finalSignedAt,
                'signed_ip' => null, // Tidak memalsukan IP pra-sistem
                'created_at' => $offeringLetterAt,
                'updated_at' => $offeringLetterAt,
            ];

            if ($targetOl) {
                DB::table('offering_letters')->where('id', $targetOl->id)->update($offeringData);
            } else {
                DB::table('offering_letters')->insert($offeringData);
            }
        });

        $tplLabel = $template ? $template->name : 'Default Layout';
        $formattedSalary = 'Rp ' . number_format($salaryAmount, 0, ',', '.');
        $this->command?->info("Seeder selesai: {$fullName} ({$email}) | Akun: 27 Juli 2026 | Tes: 28 Juli 2026 (arsip pra-sistem) | Wawancara: 30 Juli 2026 (Completed) | OL ({$letterNumber}): 31 Juli 2026 | Masuk: 3 Agustus 2026 | Posisi: {$job->title} | Gaji: {$formattedSalary} | Template: {$tplLabel} | TTD Admin: " . ($resolvedAdminSig ?: 'NULL') . " | TTD Pelamar: " . ($resolvedApplicantSig ?: 'NULL') . ".");
    }

    protected function renderTemplateContent(OfferingLetterTemplate $template, array $data): string
    {
        $employeeTypeLabel = match ($data['employee_type'] ?? '') {
            'contract' => 'Karyawan Kontrak (PKWT)',
            'probation' => 'Masa Percobaan (Probation)',
            'internship' => 'Magang (Internship)',
            'permanent' => 'Karyawan Tetap (PKWTT)',
            default => ucfirst((string) ($data['employee_type'] ?? '-')),
        };

        $replacements = [
            '{{nama_kandidat}}' => e($data['candidate_name'] ?? '-'),
            '{{email_kandidat}}' => e($data['candidate_email'] ?? '-'),
            '{{nomor_surat}}' => e($data['letter_number'] ?? '-'),
            '{{posisi}}' => e($data['position_title'] ?? '-'),
            '{{departemen}}' => e($data['department'] ?? '-'),
            '{{tipe_karyawan}}' => e($employeeTypeLabel),
            '{{gaji}}' => 'Rp ' . number_format((int) ($data['salary_amount'] ?? 0), 0, ',', '.'),
            '{{benefit}}' => nl2br(e($data['benefits'] ?? '-')),
            '{{tanggal_masuk}}' => ! empty($data['join_date']) ? Carbon::parse($data['join_date'])->locale('id')->translatedFormat('d F Y') : '-',
            '{{tanggal_akhir_kontrak}}' => ! empty($data['contract_end_date']) ? Carbon::parse($data['contract_end_date'])->locale('id')->translatedFormat('d F Y') : '-',
            '{{lokasi_kerja}}' => e($data['work_location'] ?? '-'),
            '{{batas_respon}}' => ! empty($data['expired_at']) ? Carbon::parse($data['expired_at'])->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') . ' WIB' : '-',
            '{{nama_perusahaan}}' => e($data['company_name'] ?? config('app.name')),
        ];

        $content = preg_replace(
            '/<span[^>]*style="[^"]*color:\s*(?:#dc2626|rgb\(\s*220,\s*38,\s*38\s*\))[^"]*"[^>]*>(\s*(?:<strong>)?\s*\{\{[a-z_]+\}\}\s*(?:<\/strong>)?\s*)<\/span>/i',
            '$1',
            $template->content
        ) ?? $template->content;

        return strtr($content, $replacements);
    }
}
