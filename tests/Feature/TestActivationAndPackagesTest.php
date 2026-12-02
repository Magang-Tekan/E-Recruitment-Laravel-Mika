<?php

use App\Livewire\Admin\EmployeeTestTable;
use App\Livewire\Admin\TestEvaluationTable;
use App\Livewire\Admin\TestTable;
use App\Livewire\Applicant\ApplicantOnlineTest;
use App\Livewire\Employee\EmployeeAssessmentPortal;
use App\Livewire\Employee\EmployeeOnlineTest;
use App\Livewire\Employee\EmployeeSidebar;
use App\Models\ApplicantProfile;
use App\Models\Company;
use App\Models\Department;
use App\Models\EmployeeProfile;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\TestCategory;
use App\Models\User;
use App\Services\TestSequenceService;
use Livewire\Livewire;

function seedActivationFixture(bool $isFat = true): array
{
    $admin = User::factory()->create(['role_id' => 1, 'name' => 'HR Admin']);
    $company = Company::create(['name' => 'PT Aktivasi Tes']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Finance']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Finance Staff',
        'title_en'        => 'Finance Staff',
        'description'     => 'Deskripsi pekerjaan',
        'description_en'  => 'Job description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 2,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $category = TestCategory::create(['name' => $isFat ? 'FAT' : 'Teknis']);
    $test = Test::create([
        'job_id'           => $job->id,
        'department_id'    => $dept->id,
        'category_id'      => $category->id,
        'title'            => $isFat ? 'Tes FAT Seleksi' : 'Tes Teknis Umum',
        'duration_minutes' => 60,
        'passing_score'    => 61,
        'total_questions'  => 1,
        'test_type'        => 'recruitment',
        'is_active'        => true,
        'enabled_packages' => null,
    ]);
    $job->tests()->attach($test->id, ['created_at' => now()->subMinutes(10), 'updated_at' => now()->subMinutes(10)]);

    $q = QuestionBank::create([
        'category_id'   => $category->id,
        'question'      => 'Soal aktivasi 1',
        'question_type' => 'multiple_choice',
        'points'        => 100,
    ]);
    $opt = QuestionOption::create(['question_id' => $q->id, 'option_text' => 'Benar', 'is_correct' => true]);
    $test->questions()->attach($q->id, ['order_number' => 1]);

    $applicant = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Pelamar Aktivasi',
        'email'   => uniqid('act_') . '@example.test',
    ]);
    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicant->id],
        ['full_name' => 'Pelamar Aktivasi', 'nik' => '337401010101' . random_int(1000, 9999)]
    );

    $application = JobApplication::create([
        'job_id'           => $job->id,
        'profile_id'       => $profile->id,
        'status'           => 'Reviewed',
        'applied_at'       => now()->subDay(),
        'test_deadline_at' => now()->addDay(),
    ]);

    return compact('admin', 'company', 'dept', 'job', 'category', 'test', 'q', 'opt', 'applicant', 'application');
}

test('admin can toggle test active status and filter active/inactive tests in TestTable and EmployeeTestTable', function () {
    $fx = seedActivationFixture(isFat: false);

    $empTest = Test::create([
        'test_type'            => 'employee',
        'department_id'        => $fx['dept']->id,
        'target_employee_type' => 'all',
        'category_id'          => $fx['category']->id,
        'title'                => 'Asesmen Karyawan Aktivasi',
        'duration_minutes'     => 30,
        'passing_score'        => 70,
        'total_questions'      => 1,
        'is_active'            => true,
    ]);

    $this->actingAs($fx['admin']);

    Livewire::test(TestTable::class)
        ->call('toggleActive', $fx['test']->id)
        ->assertSet('statusFilter', '');

    expect($fx['test']->fresh()->is_active)->toBeFalse();

    Livewire::test(TestTable::class)
        ->set('statusFilter', 'inactive')
        ->assertSee('Tes Teknis Umum')
        ->set('statusFilter', 'active')
        ->assertDontSee('Tes Teknis Umum');

    Livewire::test(EmployeeTestTable::class)
        ->call('toggleActive', $empTest->id);

    expect($empTest->fresh()->is_active)->toBeFalse();

    Livewire::test(EmployeeTestTable::class)
        ->set('statusFilter', 'inactive')
        ->assertSee('Asesmen Karyawan Aktivasi')
        ->set('statusFilter', 'active')
        ->assertDontSee('Asesmen Karyawan Aktivasi');
});

test('deactivating a test hides it from sequence/deadlines and blocks unstarted applicants while keeping existing evaluations', function () {
    $fx = seedActivationFixture(isFat: false);

    $fx['test']->update(['is_active' => false]);
    $fx['application']->update(['test_deadline_at' => now()->subHour()]);

    expect(TestSequenceService::getOrderedTests($fx['job']))->toHaveCount(0)
        ->and($fx['application']->fresh()->canExtendTestDeadline())->toBeFalse();

    // Auto-fail expired sync ignores job with no active tests
    $expired = JobApplication::syncExpiredTestFailures(dryRun: true);
    expect($expired->pluck('id')->all())->not->toContain($fx['application']->id);

    // Unstarted applicant cannot access deactivated test URL
    $this->actingAs($fx['applicant']);
    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['test']->id,
    ])->assertRedirect(route('profile', ['tab' => 'riwayat']));

    // Existing completed attempt stays visible in evaluation table even when test is deactivated
    $attempt = TestAttempt::create([
        'user_id'            => $fx['applicant']->id,
        'job_application_id' => $fx['application']->id,
        'test_id'            => $fx['test']->id,
        'attempt_type'       => 'applicant',
        'started_at'         => now()->subMinutes(10),
        'finished_at'        => now(),
        'total_score'        => 100,
        'status'             => 'passed',
    ]);

    $this->actingAs($fx['admin']);
    Livewire::test(TestEvaluationTable::class)
        ->set('viewMode', 'by_attempt')
        ->assertSee('Pelamar Aktivasi');

    // Completed applicant can still open completed summary screen
    $this->actingAs($fx['applicant']);
    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['test']->id,
    ])->assertSet('testState', 'completed');

    expect(TestAttempt::find($attempt->id))->not->toBeNull();
});

test('FAT enabled_packages restricts selectable packages and auto-selects when only one package is enabled', function () {
    $fx = seedActivationFixture(isFat: true);

    // Enable only Package 2 and Package 3 via TestController update
    $this->actingAs($fx['admin'])
        ->put(route('admin.test.update', $fx['test']->id), [
            'job_ids'                    => [$fx['job']->id],
            'category_id'                => $fx['category']->id,
            'title'                      => 'Tes FAT Seleksi',
            'duration_minutes'           => 180,
            'passing_score'              => 61,
            'total_questions'            => 75,
            'is_active'                  => '1',
            'enabled_packages_submitted' => '1',
            'enabled_packages'           => ['2', '3'],
            'selected_questions'         => [$fx['q']->id],
        ])
        ->assertRedirect(route('admin.test'))
        ->assertSessionHas('update');

    $fx['test']->refresh();
    expect($fx['test']->enabled_packages)->toBe([2, 3]);

    // Applicant cannot start disabled Package 1
    $this->actingAs($fx['applicant']);
    $component = Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['test']->id,
    ]);

    $component->assertSet('selectedPkg', null)
        ->call('startTest', 1)
        ->assertSet('testState', 'intro');

    expect(TestAttempt::where('job_application_id', $fx['application']->id)->count())->toBe(0);

    // Applicant can start enabled Package 2
    $component->call('startTest', 2)
        ->assertSet('testState', 'taking')
        ->assertSet('selectedPkg', 2);

    // When only 1 FAT package is enabled, selectedPkg is auto-selected
    $fx['test']->update(['enabled_packages' => [3]]);
    TestAttempt::where('job_application_id', $fx['application']->id)->forceDelete();

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['test']->id,
    ])->assertSet('selectedPkg', 3);
});

test('employee portal and sidebar hide inactive tests and employee FAT respects enabled_packages', function () {
    $fx = seedActivationFixture(isFat: true);

    $employee = User::factory()->create(['role_id' => 4, 'email' => uniqid('emp_') . '@example.test']);
    EmployeeProfile::updateOrCreate(
        ['user_id' => $employee->id],
        [
            'full_name'     => 'Karyawan Uji',
            'company_id'    => $fx['company']->id,
            'department_id' => $fx['dept']->id,
            'employee_type' => 'permanent',
        ]
    );

    $empTest = Test::create([
        'test_type'            => 'employee',
        'department_id'        => $fx['dept']->id,
        'target_employee_type' => 'all',
        'category_id'          => $fx['category']->id,
        'title'                => 'Asesmen FAT Karyawan',
        'duration_minutes'     => 120,
        'passing_score'        => 61,
        'total_questions'      => 1,
        'is_active'            => true,
        'enabled_packages'     => [4],
    ]);
    $empTest->questions()->attach($fx['q']->id, ['order_number' => 1]);

    $this->actingAs($employee);

    // Active test appears in portal and sidebar count = 1, and auto-selects Package 4
    Livewire::test(EmployeeAssessmentPortal::class)
        ->assertSee('Asesmen FAT Karyawan');

    Livewire::test(EmployeeSidebar::class)
        ->assertViewHas('availableTestsCount', 1);

    Livewire::test(EmployeeOnlineTest::class, ['testId' => $empTest->id])
        ->assertSet('selectedPkg', 4);

    // Deactivating hides it from portal/sidebar and blocks unstarted access
    $empTest->update(['is_active' => false]);

    Livewire::test(EmployeeAssessmentPortal::class)
        ->assertDontSee('Asesmen FAT Karyawan');

    Livewire::test(EmployeeSidebar::class)
        ->assertViewHas('availableTestsCount', 0);

    Livewire::test(EmployeeOnlineTest::class, ['testId' => $empTest->id])
        ->assertRedirect(route('employee.dashboard'));
});
