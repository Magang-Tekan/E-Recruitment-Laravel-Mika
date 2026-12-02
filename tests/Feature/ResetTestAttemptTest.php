<?php

use App\Livewire\Admin\TestEvaluationTable;
use App\Livewire\Applicant\ApplicantOnlineTest;
use App\Models\ApplicantProfile;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\Department;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\TestCategory;
use App\Models\User;
use Livewire\Livewire;

function seedResetAttemptFixture(array $overrides = []): array
{
    $admin = User::factory()->create(['role_id' => 1, 'name' => 'HR Admin']);
    $recruiter = User::factory()->create(['role_id' => 2, 'name' => 'Recruiter Teknis']);

    $company = Company::create(['name' => 'PT Reset Sesi']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Finance']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Staff Accounting',
        'title_en'        => 'Accounting Staff',
        'description'     => 'Deskripsi pekerjaan',
        'description_en'  => 'Job description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 2,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $category = TestCategory::create(['name' => 'FAT']);
    $test = Test::create([
        'job_id'           => $job->id,
        'department_id'    => $dept->id,
        'category_id'      => $category->id,
        'title'            => 'Tes FAT Paket',
        'duration_minutes' => 60,
        'passing_score'    => 61,
        'total_questions'  => 1,
        'test_type'        => 'recruitment',
    ]);
    $job->tests()->attach($test->id);

    $question = QuestionBank::create([
        'category_id'   => $category->id,
        'question'      => 'Apa itu neraca?',
        'question_type' => 'multiple_choice',
        'points'        => 100,
    ]);
    $option = QuestionOption::create([
        'question_id' => $question->id,
        'option_text' => 'Laporan posisi keuangan',
        'is_correct'  => true,
    ]);
    $test->questions()->attach($question->id, ['order_number' => 1]);

    $applicant = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Rina Kusuma',
        'email'   => uniqid('rina_') . '@example.test',
    ]);
    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicant->id],
        [
            'full_name' => 'Rina Kusuma',
            'nik'       => '337401010101' . random_int(1000, 9999),
        ]
    );

    $application = JobApplication::create(array_merge([
        'job_id'           => $job->id,
        'profile_id'       => $profile->id,
        'status'           => 'Reviewed',
        'applied_at'       => now()->subDay(),
        'test_deadline_at' => now()->addDays(2),
    ], $overrides['application'] ?? []));

    $attempt = TestAttempt::create(array_merge([
        'user_id'            => $applicant->id,
        'job_application_id' => $application->id,
        'test_id'            => $test->id,
        'attempt_type'       => 'applicant',
        'package_id'         => 1,
        'duration_minutes'   => 240,
        'question_ids'       => [$question->id],
        'started_at'         => now()->subMinutes(5),
        'status'             => 'in_progress',
    ], $overrides['attempt'] ?? []));

    return compact('admin', 'recruiter', 'applicant', 'application', 'test', 'question', 'option', 'attempt');
}

test('admin can reset an in-progress FAT attempt so applicant can re-select package and retake test', function () {
    $fx = seedResetAttemptFixture();

    $this->actingAs($fx['admin'])
        ->put(route('admin.test_evaluation.reset', $fx['attempt']->id), [
            'reset_reason'    => 'Pelamar salah memilih Paket 1',
            'extend_deadline' => '0',
            'send_email'      => '0',
        ])
        ->assertRedirect(route('admin.test_evaluation'))
        ->assertSessionHas('update');

    $trashed = TestAttempt::withTrashed()->find($fx['attempt']->id);
    expect($trashed)->not->toBeNull()
        ->and($trashed->trashed())->toBeTrue()
        ->and($trashed->reset_by)->toBe($fx['admin']->id)
        ->and($trashed->reset_reason)->toBe('Pelamar salah memilih Paket 1')
        ->and($trashed->reset_at)->not->toBeNull();

    $history = ApplicationStatusHistory::where('job_applications_id', $fx['application']->id)->latest('id')->first();
    expect($history)->not->toBeNull()
        ->and($history->notes)->toContain('Reset Sesi Tes')
        ->and($history->notes)->toContain('Paket 1')
        ->and($history->notes)->toContain('Pelamar salah memilih Paket 1');

    // Applicant sees intro screen again and can select Package 3
    $this->actingAs($fx['applicant']);
    $component = Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['test']->id,
    ]);

    $component->assertSet('testState', 'intro')
        ->assertSet('selectedPkg', null)
        ->set('selectedPkg', 3)
        ->call('startTest', 3)
        ->assertSet('testState', 'taking')
        ->assertSet('selectedPkg', 3);

    $newAttempt = TestAttempt::where('job_application_id', $fx['application']->id)->first();
    expect($newAttempt)->not->toBeNull()
        ->and($newAttempt->id)->not->toBe($fx['attempt']->id)
        ->and((int) $newAttempt->package_id)->toBe(3)
        ->and((int) $newAttempt->duration_minutes)->toBe(120);
});

test('resetting a completed failed attempt resets approvals, restores Reviewed status, extends deadline, and updates evaluation table', function () {
    $fx = seedResetAttemptFixture([
        'application' => [
            'status'                     => 'Rejected',
            'test_expired_failed_at'     => now()->subHour(),
            'test_deadline_at'           => now()->subHours(2),
            'test_recruiter_approval'    => 'rejected',
            'test_recruiter_notes'       => 'Nilai di bawah KKM',
            'test_recruiter_approved_at' => now()->subMinutes(30),
            'test_admin_approval'        => 'rejected',
            'test_admin_notes'           => 'Tidak lolos',
            'test_admin_approved_at'     => now()->subMinutes(15),
        ],
        'attempt' => [
            'finished_at' => now()->subMinutes(40),
            'total_score' => 20,
            'status'      => 'failed',
        ],
    ]);

    TestAnswer::create([
        'attempt_id'  => $fx['attempt']->id,
        'question_id' => $fx['question']->id,
        'option_id'   => $fx['option']->id,
        'score'       => 20,
    ]);

    $this->actingAs($fx['admin'])
        ->put(route('admin.test_evaluation.reset', $fx['attempt']->id), [
            'reset_reason'    => 'Kendala teknis saat mengerjakan tes',
            'extend_deadline' => '1',
            'extend_mode'     => '24h',
            'send_email'      => '0',
        ])
        ->assertRedirect(route('admin.test_evaluation'))
        ->assertSessionHas('update');

    $app = $fx['application']->fresh();
    expect($app->status)->toBe('Reviewed')
        ->and($app->test_expired_failed_at)->toBeNull()
        ->and($app->test_recruiter_approval)->toBe('pending')
        ->and($app->test_recruiter_notes)->toBeNull()
        ->and($app->test_admin_approval)->toBe('pending')
        ->and($app->test_admin_notes)->toBeNull()
        ->and($app->test_deadline_at->isFuture())->toBeTrue()
        ->and((int) $app->test_deadline_extended_count)->toBe(1);

    // Clear session flash before rendering Livewire table so flash text doesn't mask table assertions
    session()->forget('update');

    // Evaluation table hides reset attempt in by_attempt and shows application in unfinished_expired
    $this->actingAs($fx['admin']);
    Livewire::test(TestEvaluationTable::class)
        ->set('viewMode', 'by_attempt')
        ->assertDontSee('Rina Kusuma')
        ->assertSee('Belum ada data pengerjaan tes pelamar.');

    Livewire::test(TestEvaluationTable::class)
        ->set('viewMode', 'by_applicant')
        ->set('status', 'unfinished_expired')
        ->assertSee('Rina Kusuma');
});

test('non-admin recruiter and applicant cannot reset attempt and cannot see reset action', function () {
    $fx = seedResetAttemptFixture();

    $this->actingAs($fx['recruiter'])
        ->put(route('admin.test_evaluation.reset', $fx['attempt']->id), [
            'reset_reason' => 'Coba reset oleh recruiter',
        ])
        ->assertForbidden();

    $this->actingAs($fx['applicant'])
        ->put(route('admin.test_evaluation.reset', $fx['attempt']->id), [
            'reset_reason' => 'Coba reset oleh pelamar',
        ])
        ->assertForbidden();

    expect(TestAttempt::find($fx['attempt']->id))->not->toBeNull();

    // Non-admin recruiter does not see Reset Sesi button trigger in table
    $this->actingAs($fx['recruiter']);
    Livewire::test(TestEvaluationTable::class)
        ->set('viewMode', 'by_attempt')
        ->assertDontSee('@click="openResetAttemptModal(')
        ->assertDontSee('Reset Sesi Tes (Izinkan Pelamar Mengerjakan Ulang)');
});

test('cannot reset attempt when application already reached Interview or Accepted or when attempt is employee', function () {
    $fx = seedResetAttemptFixture([
        'application' => ['status' => 'Interview'],
    ]);

    $this->actingAs($fx['admin'])
        ->put(route('admin.test_evaluation.reset', $fx['attempt']->id), [
            'reset_reason' => 'Sudah wawancara tapi dicoba reset',
        ])
        ->assertRedirect(route('admin.test_evaluation'))
        ->assertSessionHas('error');

    expect(TestAttempt::find($fx['attempt']->id))->not->toBeNull();

    $empUser = User::factory()->create(['role_id' => 4]);
    $empAttempt = TestAttempt::create([
        'user_id'      => $empUser->id,
        'test_id'      => $fx['test']->id,
        'attempt_type' => 'employee',
        'started_at'   => now(),
        'status'       => 'in_progress',
    ]);

    $this->actingAs($fx['admin'])
        ->put(route('admin.test_evaluation.reset', $empAttempt->id), [
            'reset_reason' => 'Coba reset asesmen karyawan',
        ])
        ->assertRedirect(route('admin.test_evaluation'))
        ->assertSessionHas('error');

    expect(TestAttempt::find($empAttempt->id))->not->toBeNull();
});
