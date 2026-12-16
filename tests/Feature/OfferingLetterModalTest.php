<?php

use App\Livewire\Admin\OfferingLetter\Table as OfferingLetterTable;
use App\Models\ApplicantProfile;
use App\Models\Company;
use App\Models\Department;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Livewire\Livewire;

test('offering letter modal auto-fills candidate fields, shows auto-fill reminder, renders modal without top margin gap, and auto-dismisses flash alert', function () {
    $admin = User::factory()->create(['role_id' => 1, 'name' => 'HR Admin']);
    $company = Company::create(['name' => 'PT Maju Jaya', 'city' => 'Semarang']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Engineering']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Hardware Engineer',
        'title_en'        => 'Hardware Engineer',
        'description'     => 'Deskripsi pekerjaan',
        'description_en'  => 'Job description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 1,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $applicantUser = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Farel Hendra',
        'email'   => 'farel@example.test',
    ]);

    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicantUser->id],
        [
            'full_name' => 'Farel Hendra',
            'nik'       => '3374010101010099',
            'phone'     => '081234567891',
            'city'      => 'Semarang',
        ]
    );

    $application = JobApplication::create([
        'job_id'     => $job->id,
        'profile_id' => $profile->id,
        'status'     => 'Accepted',
        'applied_at' => now(),
    ]);

    $this->actingAs($admin);

    $component = Livewire::test(OfferingLetterTable::class)
        ->call('openCreateModal')
        ->assertSet('showCreateModal', true)
        ->assertSeeHtml('fixed inset-0 !mt-0 z-[100]')
        ->set('job_application_id', $application->id)
        ->assertSet('position_title', 'Hardware Engineer')
        ->assertSet('department', 'Engineering')
        ->assertSet('work_location', 'Semarang')
        ->assertSee('Diisi otomatis')
        ->assertSee('telah diisi otomatis dari data lamaran pelamar');

    // Deselecting candidate clears auto-filled fields on create mode
    $component->set('job_application_id', null)
        ->assertSet('position_title', '')
        ->assertSet('department', '')
        ->assertSet('work_location', '');

    // Select candidate again and save draft -> auto-dismiss flash notice appears
    $component->set('job_application_id', $application->id)
        ->set('salary_amount', '5500000')
        ->set('join_date', now()->addDays(7)->format('Y-m-d'))
        ->call('save', false)
        ->assertHasNoErrors()
        ->assertSet('showCreateModal', false)
        ->assertSee('Draft Offering Letter berhasil disimpan.')
        ->assertSeeHtml('setTimeout(() => show = false, 5000)')
        ->assertSeeHtml('@click.self="closeCreateModal()"')
        ->assertSeeHtml('@click.self="closeDetailModal()"');

    // Instant Alpine submission via saveFromForm
    $component->call('saveFromForm', [
        'job_application_id'  => $application->id,
        'position_title'      => 'Hardware Engineer',
        'department'          => 'Engineering',
        'salary_amount'       => '6200000',
        'join_date'           => now()->addDays(10)->format('Y-m-d'),
        'work_location'       => 'Semarang',
        'expired_at'          => now()->addDays(7)->format('Y-m-d\TH:i'),
        'checklist_questions' => ['Saya bersedia bergabung tepat waktu.'],
    ], false)->assertHasNoErrors();

    expect(\App\Models\OfferingLetter::count())->toBe(2);

    $offering = \App\Models\OfferingLetter::first();

    // Default PDF route streams inline preview (matches Candidate/Test Evaluation PDF behavior)
    $previewResp = $this->get(route('offering_letter.download', $offering->id));
    $previewResp->assertOk();
    expect(strtolower((string) $previewResp->headers->get('content-type')))->toContain('application/pdf');
    expect(strtolower((string) $previewResp->headers->get('content-disposition')))->toStartWith('inline;');

    // Query ?download=1 forces direct attachment download
    $downloadResp = $this->get(route('offering_letter.download', ['id' => $offering->id, 'download' => 1]));
    $downloadResp->assertOk();
    expect(strtolower((string) $downloadResp->headers->get('content-disposition')))->toStartWith('attachment;');

    // Custom send & delete modals replace direct click / native wire:confirm and flash shows only once (no double notif)
    $component
        ->assertDontSeeHtml('wire:confirm=')
        ->assertDontSeeHtml('wire:click="sendOffering(')
        ->assertSeeHtml('openSendModal(')
        ->assertSeeHtml('Kirim Offering Letter?')
        ->assertSeeHtml('@click.self="closeSendModal()"')
        ->assertSeeHtml('openDeleteModal(')
        ->assertSeeHtml('Hapus Offering Letter?')
        ->call('deleteOffering', $offering->id)
        ->assertSee('Offering Letter berhasil dihapus.')
        ->set('search', 'nonexistent-filter')
        ->assertDontSee('Offering Letter berhasil dihapus.');
});

test('offering letter email renders branded details and applicant view supports tidy sign and reject flow', function () {
    $admin = User::factory()->create(['role_id' => 1, 'name' => 'HR Admin']);
    $company = Company::create(['name' => 'PT Mitra Karya Analitika', 'city' => 'Semarang']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'PRODUK & MARKETING']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'BE AS2 IBD SG4',
        'title_en'        => 'Backend Developer',
        'description'     => 'Deskripsi pekerjaan',
        'description_en'  => 'Job description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 1,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $applicantUser = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Muhammad Mail',
        'email'   => 'mail@example.test',
    ]);

    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicantUser->id],
        [
            'full_name' => 'Muhammad Mail',
            'nik'       => '3374010101010077',
            'phone'     => '081234567877',
            'city'      => 'Semarang',
        ]
    );

    $application = JobApplication::create([
        'job_id'     => $job->id,
        'profile_id' => $profile->id,
        'status'     => 'Accepted',
        'applied_at' => now(),
    ]);

    $offering = \App\Models\OfferingLetter::create([
        'job_application_id' => $application->id,
        'created_by'         => $admin->id,
        'letter_number'      => 'OL/2026/12/0099',
        'position_title'     => 'BE AS2 IBD SG4',
        'department'         => 'PRODUK & MARKETING',
        'salary_amount'      => 4000000,
        'benefits'           => 'BPJS Kesehatan & Ketenagakerjaan',
        'join_date'          => now()->addDays(14)->format('Y-m-d'),
        'work_location'      => 'Semarang',
        'expired_at'         => now()->addDays(7),
        'notes'              => 'Harap konfirmasi sebelum batas waktu.',
        'checklist_items'    => [
            ['question' => 'Saya siap mulai bekerja pada tanggal yang tercantum.', 'agreed' => false],
        ],
        'status'             => 'sent',
    ]);

    // Email HTML + Plain Text rendering
    $mailable = new \App\Mail\OfferingLetterSentMail($offering);
    $html = $mailable->render();
    expect($html)
        ->toContain('Muhammad Mail')
        ->toContain('PT Mitra Karya Analitika')
        ->toContain('OL/2026/12/0099')
        ->toContain('Rp 4.000.000 / bulan')
        ->toContain('PRODUK &amp; MARKETING')
        ->toContain(route('applicant.offering_letter.show', $offering->id));

    $mailable->assertSeeInText('OL/2026/12/0099');
    $mailable->assertSeeInText('PT Mitra Karya Analitika');

    // Applicant OfferingLetterView tidy UI & fast reject validation/action
    $this->actingAs($applicantUser);
    Livewire::test(\App\Livewire\Applicant\OfferingLetterView::class, ['id' => $offering->id])
        ->assertSee('Ringkasan Penawaran Kerja')
        ->assertSee('Konfirmasi Persetujuan')
        ->assertSee('Tanda Tangan Digital')
        ->assertSee('0 / 1 disetujui')
        ->assertSeeHtml('@click.self="closeRejectClientModal()"')
        ->call('rejectOfferingDirect', 'abc')
        ->assertHasErrors('rejectionReason')
        ->call('rejectOfferingDirect', 'Saya memutuskan menunda pindah kerja terlebih dahulu.')
        ->assertHasNoErrors()
        ->assertSee('Offering Letter Ditolak');

    expect($offering->fresh()->status)->toBe('rejected');
});

test('applicant can switch to upload photo signature mode, upload signature image, and sign offering letter', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    $admin = User::factory()->create(['role_id' => 1, 'name' => 'HR Admin']);
    $company = Company::create(['name' => 'PT Maju Karya', 'city' => 'Semarang']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'IT']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'QA Engineer',
        'title_en'        => 'QA Engineer',
        'description'     => 'Deskripsi pekerjaan',
        'description_en'  => 'Job description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 1,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $applicantUser = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Rina Sari',
        'email'   => 'rina@example.test',
    ]);

    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicantUser->id],
        [
            'full_name' => 'Rina Sari',
            'nik'       => '3374010101010088',
            'phone'     => '081234567888',
            'city'      => 'Semarang',
        ]
    );

    $application = JobApplication::create([
        'job_id'     => $job->id,
        'profile_id' => $profile->id,
        'status'     => 'Accepted',
        'applied_at' => now(),
    ]);

    $offering = \App\Models\OfferingLetter::create([
        'job_application_id' => $application->id,
        'created_by'         => $admin->id,
        'letter_number'      => 'OL/2026/12/0100',
        'position_title'     => 'QA Engineer',
        'department'         => 'IT',
        'salary_amount'      => 5000000,
        'join_date'          => now()->addDays(10)->format('Y-m-d'),
        'work_location'      => 'Semarang',
        'expired_at'         => now()->addDays(7),
        'checklist_items'    => [
            ['question' => 'Saya siap mulai bekerja.', 'agreed' => false],
        ],
        'status'             => 'sent',
    ]);

    $fakeSignature = \Illuminate\Http\UploadedFile::fake()->image('ttd.png', 300, 120);

    $this->actingAs($applicantUser);
    Livewire::test(\App\Livewire\Applicant\OfferingLetterView::class, ['id' => $offering->id])
        ->assertSeeHtml('wire:key="sig-mode-draw"')
        ->set('signatureMode', 'upload')
        ->assertSeeHtml('wire:key="sig-mode-upload"')
        ->set('agreedItems.0', true)
        ->set('signatureUpload', $fakeSignature)
        ->assertSee('Foto TTD siap dikirim')
        ->call('acceptAndSign')
        ->assertHasNoErrors()
        ->assertSee('Offering Letter berhasil ditandatangani! Selamat bergabung.');

    $offering->refresh();
    expect($offering->status)->toBe('accepted');
    expect($offering->signature_path)->not->toBeNull();
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($offering->signature_path);
});

test('offering letter pdf template renders corporate letterhead, complete terms, signature audit, and zero slop placeholders', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    $admin = User::factory()->create(['role_id' => 1, 'name' => 'Siti Rahma']);
    $company = Company::create([
        'name'    => 'PT Nusantara Presisi',
        'tagline' => 'Precision Manufacturing Partner',
        'address' => 'Jl. Industri Raya No. 88',
        'city'    => 'Semarang',
        'phone'   => '024-7600123',
        'email'   => 'hr@nusantara.test',
    ]);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Produksi']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Production Supervisor',
        'title_en'        => 'Production Supervisor',
        'description'     => 'Deskripsi pekerjaan',
        'description_en'  => 'Job description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 1,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $applicantUser = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Budi Santoso',
        'email'   => 'budi@example.test',
    ]);

    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicantUser->id],
        [
            'full_name' => 'Budi Santoso, S.T.',
            'nik'       => '3374010101010077',
            'phone'     => '081234567000',
            'city'      => 'KOTA SEMARANG',
        ]
    );

    $application = JobApplication::create([
        'job_id'     => $job->id,
        'profile_id' => $profile->id,
        'status'     => 'Accepted',
        'applied_at' => now(),
    ]);

    $sigFile = \Illuminate\Http\UploadedFile::fake()->image('budi-sign.png', 240, 100);
    $sigPath = $sigFile->store('signatures', 'public');

    $offering = \App\Models\OfferingLetter::create([
        'job_application_id' => $application->id,
        'created_by'         => $admin->id,
        'letter_number'      => 'OL/2026/12/0250',
        'position_title'     => 'Production Supervisor',
        'department'         => 'Produksi',
        'salary_amount'      => 8500000,
        'benefits'           => "BPJS Kesehatan & Ketenagakerjaan\nTunjangan Makan & Transport",
        'join_date'          => '2027-01-04',
        'work_location'      => 'Plant Semarang',
        'expired_at'         => now()->addDays(5),
        'notes'              => 'Harap membawa ijazah asli saat hari pertama orientasi.',
        'checklist_items'    => [
            ['question' => 'Saya siap mulai bekerja pada tanggal yang tercantum.', 'agreed' => true],
        ],
        'status'             => 'accepted',
        'signature_path'     => $sigPath,
        'signed_at'          => now(),
        'signed_ip'          => '127.0.0.1',
    ])->load([
        'jobApplication.applicantProfile',
        'jobApplication.user',
        'jobApplication.job.company',
        'jobApplication.job.department',
        'creator',
    ]);

    $html = view('pdf.offering-letter', ['offeringLetter' => $offering])->render();

    expect($html)
        ->toContain('PT Nusantara Presisi')
        ->toContain('Jl. Industri Raya No. 88')
        ->toContain('Budi Santoso, S.T.')
        ->toContain('OL/2026/12/0250')
        ->toContain('Rp 8.500.000')
        ->toContain('Full-time')
        ->toContain('Harap membawa ijazah asli saat hari pertama orientasi.')
        ->toContain('Otorisasi Elektronik Resmi')
        ->toContain('Verifikasi Tanda Tangan Elektronik:')
        ->toContain('Siti Rahma')
        ->not->toContain('(TTD Digital Perusahaan)')
        ->not->toContain('—');

    $this->actingAs($applicantUser);
    $pdfResp = $this->get(route('offering_letter.download', $offering->id));
    $pdfResp->assertOk();
    expect(strtolower((string) $pdfResp->headers->get('content-type')))->toContain('application/pdf');

    $dompdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.offering-letter', ['offeringLetter' => $offering])
        ->setPaper('a4', 'portrait')
        ->setOption(['isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
        ->getDomPDF();
    $dompdf->render();
    expect($dompdf->getCanvas()->get_page_count())->toBe(1);
});

test('full-time job defaults offering to permanent, supports contract with end date validation, renders contract period on 1-page pdf, and prefills promote modal', function () {
    $admin = User::factory()->create(['role_id' => 1, 'name' => 'HR Manager']);
    $company = Company::create(['name' => 'PT Karya Mandiri', 'city' => 'Semarang']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Operasional']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Staff Operasional',
        'title_en'        => 'Operational Staff',
        'description'     => 'Deskripsi',
        'description_en'  => 'Description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 1,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $applicantUser = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Dina Pertiwi',
        'email'   => 'dina@example.test',
    ]);

    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicantUser->id],
        [
            'full_name' => 'Dina Pertiwi',
            'nik'       => '3374010101010055',
            'phone'     => '081234567555',
            'city'      => 'Semarang',
        ]
    );

    $application = JobApplication::create([
        'job_id'     => $job->id,
        'profile_id' => $profile->id,
        'status'     => 'Accepted',
        'applied_at' => now(),
    ]);

    $this->actingAs($admin);

    $component = Livewire::test(OfferingLetterTable::class)
        ->call('openCreateModal')
        ->set('job_application_id', $application->id)
        ->assertSet('employee_type', 'permanent');

    // Contract requires contract_end_date
    $component
        ->set('employee_type', 'contract')
        ->set('salary_amount', '5000000')
        ->set('join_date', '2027-01-04')
        ->set('contract_end_date', '')
        ->call('save', false)
        ->assertHasErrors(['contract_end_date']);

    // Contract end date must be after join_date
    $component
        ->set('contract_end_date', '2027-01-01')
        ->call('save', false)
        ->assertHasErrors(['contract_end_date']);

    // Valid contract offering saves cleanly
    $component
        ->set('contract_end_date', '2028-01-04')
        ->call('save', false)
        ->assertHasNoErrors();

    $offering = \App\Models\OfferingLetter::where('job_application_id', $application->id)->firstOrFail();
    expect($offering->employee_type)->toBe('contract');
    expect($offering->contract_end_date?->format('Y-m-d'))->toBe('2028-01-04');

    $offering->load([
        'jobApplication.applicantProfile',
        'jobApplication.user',
        'jobApplication.job.company',
        'jobApplication.job.department',
        'creator',
    ]);

    $html = view('pdf.offering-letter', ['offeringLetter' => $offering])->render();
    expect($html)
        ->toContain('Karyawan Kontrak (PKWT)')
        ->toContain('Full-time')
        ->toContain('04 Januari 2028')
        ->toContain('12 bulan');

    $dompdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.offering-letter', ['offeringLetter' => $offering])
        ->setPaper('a4', 'portrait')
        ->setOption(['isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
        ->getDomPDF();
    $dompdf->render();
    expect($dompdf->getCanvas()->get_page_count())->toBe(1);

    // ApplicantTable payload includes offering prefill for Promote to Employee modal
    Livewire::test(\App\Livewire\Admin\ApplicantTable::class)
        ->assertSeeHtml('"offering_employee_type":"contract"')
        ->assertSeeHtml('"offering_join_date":"2027-01-04"')
        ->assertSeeHtml('"offering_contract_end_date":"2028-01-04"');

    // Switching offering back to permanent clears contract_end_date
    $component->call('saveFromForm', [
        'editingId'           => $offering->id,
        'job_application_id'  => $application->id,
        'position_title'      => 'Staff Operasional',
        'employee_type'       => 'permanent',
        'department'          => 'Operasional',
        'salary_amount'       => '5000000',
        'join_date'           => '2027-01-04',
        'contract_end_date'   => '2028-01-04',
        'work_location'       => 'Semarang',
        'expired_at'          => now()->addDays(7)->format('Y-m-d\TH:i'),
        'checklist_questions' => ['Saya bersedia bergabung.'],
    ], false)->assertHasNoErrors();

    expect($offering->fresh()->employee_type)->toBe('permanent');
    expect($offering->fresh()->contract_end_date)->toBeNull();
});

test('admin or designated recruiter can draw, upload, and reuse saved signature on offering letter and pdf', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    // Designated recruiter/admin (employee with is_recruiter = true)
    $designatedAdmin = User::factory()->create([
        'role_id'      => 4,
        'is_recruiter' => true,
        'name'         => 'Andi Wijaya (HR)',
    ]);

    $company = Company::create(['name' => 'PT Sinar Abadi', 'city' => 'Semarang']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'HR']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'HR Generalist',
        'title_en'        => 'HR Generalist',
        'description'     => 'Deskripsi',
        'description_en'  => 'Description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 1,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $applicantUser = User::factory()->create(['role_id' => 3, 'name' => 'Maya Putri', 'email' => 'maya@example.test']);
    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicantUser->id],
        ['full_name' => 'Maya Putri', 'nik' => '3374010101010044', 'phone' => '081234567444', 'city' => 'Semarang']
    );
    $application = JobApplication::create([
        'job_id'     => $job->id,
        'profile_id' => $profile->id,
        'status'     => 'Accepted',
        'applied_at' => now(),
    ]);

    $fakeDrawnFile = \Illuminate\Http\UploadedFile::fake()->image('drawn-hr.png', 180, 60);
    $drawnBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($fakeDrawnFile->getRealPath()));

    $this->actingAs($designatedAdmin);

    // 1. Draw signature and save as default account signature
    $component = Livewire::test(OfferingLetterTable::class)
        ->call('saveFromForm', [
            'job_application_id'        => $application->id,
            'position_title'            => 'HR Generalist',
            'employee_type'             => 'permanent',
            'department'                => 'HR',
            'salary_amount'             => '6000000',
            'join_date'                 => '2027-02-01',
            'work_location'             => 'Semarang',
            'expired_at'                => now()->addDays(7)->format('Y-m-d\TH:i'),
            'admin_sig_mode'            => 'draw',
            'admin_signature_data'      => $drawnBase64,
            'save_as_default_signature' => true,
            'checklist_questions'       => ['Saya bersedia bergabung.'],
        ], false)
        ->assertHasNoErrors();

    $offering = \App\Models\OfferingLetter::where('job_application_id', $application->id)->firstOrFail();
    $designatedAdmin->refresh();

    expect($offering->admin_signature_path)->not->toBeNull();
    expect($designatedAdmin->signature_path)->toBe($offering->admin_signature_path);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($offering->admin_signature_path);

    // 2. Upload new signature image in edit mode
    $uploadedSig = \Illuminate\Http\UploadedFile::fake()->image('upload-hr.png', 200, 70);
    $component
        ->set('adminSignatureUpload', $uploadedSig)
        ->call('saveFromForm', [
            'editingId'                 => $offering->id,
            'job_application_id'        => $application->id,
            'position_title'            => 'HR Generalist',
            'employee_type'             => 'permanent',
            'department'                => 'HR',
            'salary_amount'             => '6000000',
            'join_date'                 => '2027-02-01',
            'work_location'             => 'Semarang',
            'expired_at'                => now()->addDays(7)->format('Y-m-d\TH:i'),
            'admin_sig_mode'            => 'upload',
            'save_as_default_signature' => true,
            'checklist_questions'       => ['Saya bersedia bergabung.'],
        ], false)
        ->assertHasNoErrors();

    $offering->refresh();
    $designatedAdmin->refresh();
    expect($offering->admin_signature_path)->toBe($designatedAdmin->signature_path);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($offering->admin_signature_path);

    // 3. PDF renders uploaded admin signature (instead of Otorisasi Elektronik Resmi fallback) on 1 page
    $offering->load(['jobApplication.applicantProfile', 'jobApplication.user', 'jobApplication.job.company', 'creator']);
    $html = view('pdf.offering-letter', ['offeringLetter' => $offering])->render();
    expect($html)
        ->toContain('alt="Tanda Tangan Perusahaan"')
        ->toContain('Andi Wijaya (HR)')
        ->not->toContain('Otorisasi Elektronik Resmi');

    $dompdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.offering-letter', ['offeringLetter' => $offering])
        ->setPaper('a4', 'portrait')
        ->setOption(['isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans'])
        ->getDomPDF();
    $dompdf->render();
    expect($dompdf->getCanvas()->get_page_count())->toBe(1);

    // 4. Applicant view displays issuer signature
    $offering->update(['status' => 'sent']);
    $this->actingAs($applicantUser);
    Livewire::test(\App\Livewire\Applicant\OfferingLetterView::class, ['id' => $offering->id])
        ->assertSee('Diterbitkan & Ditandatangani Oleh')
        ->assertSee('Andi Wijaya (HR)')
        ->assertSeeHtml('alt="Tanda Tangan Perusahaan"');
});
