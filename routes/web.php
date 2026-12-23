<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ApplicantCvDownloadController;
use App\Http\Controllers\CareerTrackController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyShowcaseController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\DegreeController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeTestController;
use App\Http\Controllers\FrontendCompanyController;
use App\Http\Controllers\FrontendJobController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterviewConfirmationController;
use App\Http\Controllers\InterviewScheduleController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\MajorController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\PromoteToEmployeeController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TestCategoryController;
use App\Http\Controllers\TestSubCategoryController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TestEvaluationController;
use App\Http\Controllers\CandidateProfilePdfController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\RoleMiddleware;
use App\Livewire\Applicant\ApplicantOnlineTest;
use App\Livewire\Employee\EmployeeOnlineTest;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('tentang-kami', [AboutController::class, 'index'])->name('about');
Route::get('perusahaan/{id}', [FrontendCompanyController::class, 'show'])->name('companies.show');
Route::get('lowongan', [FrontendJobController::class, 'index'])->name('jobs.index');
Route::get('lowongan/{id}', [FrontendJobController::class, 'show'])->name('jobs.show');
Route::post('lowongan/{id}/apply', [JobApplicationController::class, 'store'])->middleware(['auth'])->name('jobs.apply');

// Konfirmasi Kehadiran Wawancara (Tautan bertoken dari Email & WhatsApp)
Route::get('wawancara/konfirmasi/{token}', [InterviewConfirmationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('interview.confirm.show');
Route::post('wawancara/konfirmasi/{token}', [InterviewConfirmationController::class, 'submit'])
    ->middleware('throttle:30,1')
    ->name('interview.confirm.submit');
Route::get('wawancara/konfirmasi/{token}/whatsapp', [InterviewConfirmationController::class, 'redirectToWhatsappHrd'])
    ->middleware('throttle:30,1')
    ->name('interview.wa_hrd');

// Preview CV pelamar dengan nama file asli (bukan nama hash di storage)
Route::get('cv/{profile}/{filename}', [ApplicantCvDownloadController::class, 'preview'])
    ->middleware(['auth', 'verified'])
    ->name('cv.preview');

// Session Heartbeat (Sliding Refresh di balik layar saat pengguna aktif)
Route::post('session/keep-alive', function () {
    return response()->json(['status' => 'active', 'timestamp' => time()]);
})->middleware(['auth'])->name('session.keep_alive');

// Language Switcher (Ganti Bahasa ID / EN) - High performance & anti-bug
Route::match(['GET', 'POST'], 'lang/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    if (!in_array($locale, ['id', 'en'], true)) {
        $locale = 'id';
    }

    session()->put('locale', $locale);
    session()->save();
    \Illuminate\Support\Facades\App::setLocale($locale);

    $cookie = cookie()->forever('locale', $locale, '/', null, false, false);

    // Fast JSON response for AJAX / fetch switches (instant reload on client)
    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => true,
            'locale' => $locale,
        ])->withCookie($cookie);
    }

    // Direct return URL support (prevents missing Referer issues)
    $returnUrl = $request->query('return') ?: $request->input('return');
    if ($returnUrl) {
        $appUrl = url('/');
        if (\Illuminate\Support\Str::startsWith($returnUrl, [$appUrl, '/'])) {
            return redirect()->to($returnUrl)->withCookie($cookie);
        }
    }

    $referer = $request->headers->get('referer');
    if ($referer && !str_contains($referer, '/lang/')) {
        return redirect()->to($referer)->withCookie($cookie);
    }

    return redirect()->to(url('/'))->withCookie($cookie);
})->name('lang.switch');

// Multi-user dashboard redirect based on role
Route::get('dashboard', function () {
    $user = auth()->user();
    if (! $user) {
        return redirect()->route('login');
    }

    $roleName = strtolower($user->role?->name ?? '');

    if ($user->role_id == 1 || in_array($roleName, ['admin', 'superadmin'])) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->role_id == 4 || $roleName === 'employee') {
        return redirect()->route('employee.dashboard');
    }

    if ($user->role_id == 2 || $roleName === 'recruiter' || (bool) $user->is_recruiter) {
        return redirect()->route('recruiter.dashboard');
    }

    // Role 3 or applicant/pelamar
    return redirect()->route('profile');
})->middleware(['auth'])->name('dashboard');

// Employee Group Routes (/employee/*)
Route::middleware(['auth', 'verified', RoleMiddleware::class.':employee'])
    ->prefix('employee')
    ->name('employee.')
    ->group(function () {
        Route::view('dashboard', 'profile')->name('dashboard');
    });

// Recruiter Group Routes (/recruiter/*)
Route::middleware(['auth', 'verified', RoleMiddleware::class.':recruiter'])
    ->prefix('recruiter')
    ->name('recruiter.')
    ->group(function () {
        Route::view('dashboard', 'livewire.admin.dashboard.index')->name('dashboard');
        Route::view('applicants', 'livewire.admin.applicants.index')->name('application');
        Route::put('applicants/{id}', [JobApplicationController::class, 'update'])->name('application.update');
        Route::delete('applicants/{id}', [JobApplicationController::class, 'destroy'])->name('application.destroy');
        Route::get('applicants/{id}/profile-pdf', [CandidateProfilePdfController::class, 'downloadApplicantPdf'])->name('application.profile_pdf');
        Route::view('candidates', 'livewire.admin.candidates.index')->name('candidate');
        Route::get('candidates/{id}/pdf', [CandidateProfilePdfController::class, 'downloadCandidatePdf'])->name('candidate.pdf');
        // Evaluation & Essay Grading / Evaluasi Hasil & Nilai Ujian
        Route::view('test-evaluations', 'livewire.admin.test-evaluation.index')->name('test_evaluation');
        Route::put('test-evaluations/{id}/grade', [TestEvaluationController::class, 'updateGrade'])->name('test_evaluation.grade');
        Route::get('test-evaluations/{id}/disc-pdf', [TestEvaluationController::class, 'downloadDiscPdf'])->name('test_evaluation.disc_pdf');
        Route::get('test-evaluations/{id}/papi-pdf', [TestEvaluationController::class, 'downloadPapiPdf'])->name('test_evaluation.papi_pdf');
        Route::get('test-evaluations/{id}/result-pdf', [TestEvaluationController::class, 'downloadResultPdf'])->name('test_evaluation.result_pdf');

        // Employee Assessment Results (Khusus Admin - Recruiter dialihkan ke dashboard)
        Route::get('employee-test-evaluations', function () {
            return redirect()->route('recruiter.dashboard');
        })->name('employee_test_evaluation');

        // Interview Schedules (Monitoring & evaluasi untuk Recruiter, pembuatan jadwal oleh HR/Admin)
        Route::view('interview-schedules', 'livewire.admin.interview-schedule.index')->name('interview_schedule');
        Route::view('offering-letters', 'livewire.admin.offering-letter.index')->name('offering_letter');
        Route::get('offering-letter-templates', \App\Livewire\Admin\OfferingLetterTemplate\Index::class)->name('offering_letter_template');
        Route::get('offering-letter-templates/create', \App\Livewire\Admin\OfferingLetterTemplate\Editor::class)->name('offering_letter_template.create');
        Route::get('offering-letter-templates/{id}/edit', \App\Livewire\Admin\OfferingLetterTemplate\Editor::class)->name('offering_letter_template.edit');
        Route::put('interview-schedules/{id}', [InterviewScheduleController::class, 'update'])->name('interview_schedule.update');
        Route::delete('interview-schedules/{id}', [InterviewScheduleController::class, 'destroy'])->name('interview_schedule.destroy');

        Route::view('profile', 'profile')->name('profile');
    });

// Admin Group Routes (/admin/*)
Route::middleware(['auth', 'verified', RoleMiddleware::class.':admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('dashboard', 'livewire.admin.dashboard.index')->name('dashboard');
        Route::view('profile', 'profile')->name('profile');

        // Recruitment Management - Selection CV & Candidate View
        Route::view('applicants', 'livewire.admin.applicants.index')->name('application');
        Route::put('applicants/{id}', [JobApplicationController::class, 'update'])->name('application.update');
        Route::put('applicants/{id}/extend-test-deadline', [JobApplicationController::class, 'extendTestDeadline'])->name('application.extend_test_deadline');
        Route::put('applicants/{id}/review-test-reopen', [JobApplicationController::class, 'reviewTestReopen'])->name('application.review_test_reopen');
        Route::delete('applicants/{id}', [JobApplicationController::class, 'destroy'])->name('application.destroy');
        Route::post('applicants/{id}/promote', [PromoteToEmployeeController::class, 'promote'])->name('application.promote');
        Route::get('applicants/{id}/profile-pdf', [CandidateProfilePdfController::class, 'downloadApplicantPdf'])->name('application.profile_pdf');
        Route::view('candidates', 'livewire.admin.candidates.index')->name('candidate');
        Route::get('candidates/{id}/pdf', [CandidateProfilePdfController::class, 'downloadCandidatePdf'])->name('candidate.pdf');

        // Interview Schedules
        Route::view('interview-schedules', 'livewire.admin.interview-schedule.index')->name('interview_schedule');
        Route::view('offering-letters', 'livewire.admin.offering-letter.index')->name('offering_letter');
        Route::get('offering-letter-templates', \App\Livewire\Admin\OfferingLetterTemplate\Index::class)->name('offering_letter_template');
        Route::get('offering-letter-templates/create', \App\Livewire\Admin\OfferingLetterTemplate\Editor::class)->name('offering_letter_template.create');
        Route::get('offering-letter-templates/{id}/edit', \App\Livewire\Admin\OfferingLetterTemplate\Editor::class)->name('offering_letter_template.edit');
        Route::post('interview-schedules', [InterviewScheduleController::class, 'store'])->name('interview_schedule.store');
        Route::put('interview-schedules/{id}', [InterviewScheduleController::class, 'update'])->name('interview_schedule.update');
        Route::delete('interview-schedules/{id}', [InterviewScheduleController::class, 'destroy'])->name('interview_schedule.destroy');

        // Employee Assessment Management (Admin)
        Route::view('employee-tests', 'livewire.admin.employee-test.index')->name('employee_test');
        Route::post('employee-tests', [EmployeeTestController::class, 'store'])->name('employee_test.store');
        Route::put('employee-tests/{id}', [EmployeeTestController::class, 'update'])->name('employee_test.update');
        Route::delete('employee-tests/{id}', [EmployeeTestController::class, 'destroy'])->name('employee_test.destroy');
        Route::view('employee-test-evaluations', 'livewire.admin.employee-test-evaluation.index')->name('employee_test_evaluation');
        Route::view('employees', 'livewire.admin.employee.index')->name('employee');

        // Admin-Only Routes
        Route::middleware([RoleMiddleware::class.':admin'])->group(function () {
            // User & Role Management
            Route::view('users', 'livewire.admin.user.index')->name('user');
            Route::post('users', [UserController::class, 'store'])->name('user.store');
            Route::put('users/{id}', [UserController::class, 'update'])->name('user.update');
            Route::delete('users/{id}', [UserController::class, 'destroy'])->name('user.destroy');

            Route::view('roles', 'livewire.admin.role.index')->name('role');
            Route::post('roles', [RoleController::class, 'store'])->name('role.store');
            Route::put('roles/{id}', [RoleController::class, 'update'])->name('role.update');
            Route::delete('roles/{id}', [RoleController::class, 'destroy'])->name('role.destroy');

            // Passkey Registrasi Karyawan
            Route::view('passkeys', 'livewire.admin.passkey.index')->name('passkey');

            // Recruitment Management (Jobs)
            Route::view('jobs', 'livewire.admin.jobs.index')->name('job');
            Route::post('jobs', [JobController::class, 'store'])->name('job.store');
            Route::put('jobs/{id}', [JobController::class, 'update'])->name('job.update');
            Route::delete('jobs/{id}', [JobController::class, 'destroy'])->name('job.destroy');

            // Data Master Company
            Route::view('companies', 'livewire.admin.company.index')->name('company');
            Route::post('companies', [CompanyController::class, 'store'])->name('company.store');
            Route::put('companies/{id}', [CompanyController::class, 'update'])->name('company.update');
            Route::delete('companies/{id}', [CompanyController::class, 'destroy'])->name('company.destroy');

            // Data Master Showcase / Kegiatan Acara
            Route::view('showcases', 'livewire.admin.showcase.index')->name('showcase');
            Route::post('showcases', [CompanyShowcaseController::class, 'store'])->name('showcase.store');
            Route::put('showcases/{id}', [CompanyShowcaseController::class, 'update'])->name('showcase.update');
            Route::delete('showcases/{id}', [CompanyShowcaseController::class, 'destroy'])->name('showcase.destroy');

            // Data Master Jalur Karir (Career Tracks)
            Route::view('career-tracks', 'livewire.admin.career-tracks.index')->name('career-track');
            Route::post('career-tracks', [CareerTrackController::class, 'store'])->name('career-track.store');
            Route::put('career-tracks/{id}', [CareerTrackController::class, 'update'])->name('career-track.update');
            Route::delete('career-tracks/{id}', [CareerTrackController::class, 'destroy'])->name('career-track.destroy');

            // Pengaturan Hero Banner Beranda
            Route::view('hero-settings', 'livewire.admin.hero.index')->name('hero');

            // Konten Beranda: Alur Pendaftaran & Seleksi
            Route::view('registration-flow', 'livewire.admin.registration-flow.index')->name('registration-flow');

            // Data Master Department
            Route::view('departments', 'livewire.admin.department.index')->name('department');
            Route::post('departments', [DepartmentController::class, 'store'])->name('department.store');
            Route::put('departments/{id}', [DepartmentController::class, 'update'])->name('department.update');
            Route::delete('departments/{id}', [DepartmentController::class, 'destroy'])->name('department.destroy');

            // Data Master Position / Jabatan
            Route::view('positions', 'livewire.admin.position.index')->name('position');
            Route::post('positions', [PositionController::class, 'store'])->name('position.store');
            Route::put('positions/{id}', [PositionController::class, 'update'])->name('position.update');
            Route::delete('positions/{id}', [PositionController::class, 'destroy'])->name('position.destroy');

            // Data Master Major / Jurusan
            Route::view('majors', 'livewire.admin.major.index')->name('major');
            Route::post('majors', [MajorController::class, 'store'])->name('major.store');
            Route::put('majors/{id}', [MajorController::class, 'update'])->name('major.update');
            Route::delete('majors/{id}', [MajorController::class, 'destroy'])->name('major.destroy');

            // Data Master Degree / Tingkat Pendidikan
            Route::view('degrees', 'livewire.admin.degree.index')->name('degree');
            Route::post('degrees', [DegreeController::class, 'store'])->name('degree.store');
            Route::put('degrees/{id}', [DegreeController::class, 'update'])->name('degree.update');
            Route::delete('degrees/{id}', [DegreeController::class, 'destroy'])->name('degree.destroy');

            // Data Master Template Pesan Status Pelamar
            Route::view('message-templates', 'livewire.admin.message-template.index')->name('message_template');

            // Data Master Test Category / Kategori Soal
            Route::view('test-categories', 'livewire.admin.test-category.index')->name('test_category');
            Route::post('test-categories', [TestCategoryController::class, 'store'])->name('test_category.store');
            Route::put('test-categories/{id}', [TestCategoryController::class, 'update'])->name('test_category.update');
            Route::delete('test-categories/{id}', [TestCategoryController::class, 'destroy'])->name('test_category.destroy');

            // Data Master Test Sub-Category / Sub-Kategori Soal
            Route::view('test-sub-categories', 'livewire.admin.test-sub-category.index')->name('test_sub_category');
            Route::post('test-sub-categories', [TestSubCategoryController::class, 'store'])->name('test_sub_category.store');
            Route::put('test-sub-categories/{id}', [TestSubCategoryController::class, 'update'])->name('test_sub_category.update');
            Route::delete('test-sub-categories/{id}', [TestSubCategoryController::class, 'destroy'])->name('test_sub_category.destroy');

            // Data Master Question Bank / Bank Soal
            Route::view('question-banks', 'livewire.admin.question-bank.index')->name('question_bank');
            Route::post('question-banks', [QuestionBankController::class, 'store'])->name('question_bank.store');
            Route::post('question-banks/import', [QuestionBankController::class, 'import'])->name('question_bank.import');
            Route::get('question-banks/download-template', [QuestionBankController::class, 'downloadTemplate'])->name('question_bank.download_template');
            Route::get('question-banks/download-fat-template', [QuestionBankController::class, 'downloadFatTemplate'])->name('question_bank.download_fat_template');
            Route::get('question-banks/download-tkk-template', [QuestionBankController::class, 'downloadTkkTemplate'])->name('question_bank.download_tkk_template');
            Route::put('question-banks/{id}', [QuestionBankController::class, 'update'])->name('question_bank.update');
            Route::delete('question-banks/{id}', [QuestionBankController::class, 'destroy'])->name('question_bank.destroy');

            // Recruitment Tests / Merakit Paket Ujian
            Route::view('tests', 'livewire.admin.test.index')->name('test');
            Route::post('tests', [TestController::class, 'store'])->name('test.store');
            Route::put('tests/{id}', [TestController::class, 'update'])->name('test.update');
            Route::delete('tests/{id}', [TestController::class, 'destroy'])->name('test.destroy');
            Route::put('settings/test-deadline', [TestController::class, 'updateDefaultDeadline'])->name('settings.test_deadline');

            // Evaluation & Essay Grading / Evaluasi Hasil & Nilai Ujian
            Route::view('test-evaluations', 'livewire.admin.test-evaluation.index')->name('test_evaluation');
            Route::put('test-evaluations/{id}/grade', [TestEvaluationController::class, 'updateGrade'])->name('test_evaluation.grade');
            Route::put('test-evaluations/{id}/reset', [TestEvaluationController::class, 'resetAttempt'])->name('test_evaluation.reset');
            Route::get('test-evaluations/{id}/disc-pdf', [TestEvaluationController::class, 'downloadDiscPdf'])->name('test_evaluation.disc_pdf');
            Route::get('test-evaluations/{id}/papi-pdf', [TestEvaluationController::class, 'downloadPapiPdf'])->name('test_evaluation.papi_pdf');
            Route::get('test-evaluations/{id}/result-pdf', [TestEvaluationController::class, 'downloadResultPdf'])->name('test_evaluation.result_pdf');
        });
    });

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('applicant/offering-letter/{id}', \App\Livewire\Applicant\OfferingLetterView::class)
    ->middleware(['auth'])
    ->name('applicant.offering_letter.show');

Route::get('offering-letters/{id}/download', function (int $id) {
    $offeringLetter = \App\Models\OfferingLetter::with([
        'jobApplication.applicantProfile',
        'jobApplication.user',
        'jobApplication.job.company',
        'jobApplication.job.department',
        'creator',
        'template',
    ])->findOrFail($id);
    $user = auth()->user();
    $ownerUserId = $offeringLetter->jobApplication?->applicantProfile?->user_id
        ?? $offeringLetter->jobApplication?->user?->id;
    $isStaff = in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin', 'hr', 'recruiter']) || in_array((int) $user->role_id, [1, 2]);
    abort_if(
        (int) $ownerUserId !== (int) $user->id && !$isStaff,
        403
    );

    $tplSettings = $offeringLetter->template?->settings ?? [];
    $requestedPaper = strtolower((string) request()->query('paper', ''));
    $paperSize = in_array($requestedPaper, ['a4', 'f4', 'letter'], true)
        ? $requestedPaper
        : strtolower((string) ($tplSettings['paperSize'] ?? 'a4'));
    $orientation = strtolower((string) ($tplSettings['orientation'] ?? 'portrait')) === 'landscape' ? 'landscape' : 'portrait';

    [$dompdfPaper, $paperWidthCm, $paperHeightCm, $cssPageSize] = match ($paperSize) {
        'letter' => ['letter', 21.59, 27.94, '215.9mm 279.4mm'],
        'legal' => ['legal', 21.59, 35.56, '215.9mm 355.6mm'],
        'f4' => [[0, 0, 609.45, 935.43], 21.5, 33.0, '215mm 330mm'], // F4/Folio Indonesia 215mm x 330mm
        'a4' => ['a4', 21.0, 29.7, '210mm 297mm'],
        default => [
            [
                0,
                0,
                (float) ($tplSettings['pageWidthCm'] ?? 21) * 28.3464567,
                (float) ($tplSettings['pageHeightCm'] ?? 29.7) * 28.3464567,
            ],
            (float) ($tplSettings['pageWidthCm'] ?? 21),
            (float) ($tplSettings['pageHeightCm'] ?? 29.7),
            ((float) ($tplSettings['pageWidthCm'] ?? 21) * 10) . 'mm ' . ((float) ($tplSettings['pageHeightCm'] ?? 29.7) * 10) . 'mm',
        ],
    };

    if ($orientation === 'landscape' && $paperWidthCm < $paperHeightCm) {
        [$paperWidthCm, $paperHeightCm] = [$paperHeightCm, $paperWidthCm];
        $cssPageSize = ($paperWidthCm * 10) . 'mm ' . ($paperHeightCm * 10) . 'mm';
    }

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.offering-letter', compact(
        'offeringLetter',
        'paperSize',
        'orientation',
        'paperWidthCm',
        'paperHeightCm',
        'cssPageSize'
    ))
        ->setPaper($dompdfPaper, $orientation)
        ->setOption([
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'DejaVu Sans',
        ]);
    $filename = 'Offering-Letter-' . str_replace('/', '-', $offeringLetter->letter_number) . '.pdf';

    // Default ke inline preview di browser, jika ada query ?download=1 lakukan direct download
    if (request()->query('download') == '1') {
        return $pdf->download($filename);
    }

    $response = $pdf->stream($filename);
    $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
    $response->headers->set('Pragma', 'no-cache');
    $response->headers->set('Expires', '0');

    return $response;
})->middleware(['auth'])->name('offering_letter.download');

Route::get('test-evaluations/{id}/disc-pdf', [TestEvaluationController::class, 'downloadDiscPdf'])
    ->middleware(['auth'])
    ->name('test_evaluation.disc_pdf');

Route::get('test-evaluations/{id}/papi-pdf', [TestEvaluationController::class, 'downloadPapiPdf'])
    ->middleware(['auth'])
    ->name('test_evaluation.papi_pdf');

Route::get('test-evaluations/{id}/result-pdf', [TestEvaluationController::class, 'downloadResultPdf'])
    ->middleware(['auth'])
    ->name('test_evaluation.result_pdf');

Route::get('employee/test/{testId}', EmployeeOnlineTest::class)
    ->middleware(['auth'])
    ->name('employee.test');

Route::get('profile/test/{applicationId}/{testId?}', ApplicantOnlineTest::class)
    ->middleware(['auth'])
    ->name('applicant.test');

Route::get('profile/cv/preview', [CvController::class, 'preview'])
    ->middleware(['auth'])
    ->name('profile.cv.preview');

require __DIR__.'/auth.php';
