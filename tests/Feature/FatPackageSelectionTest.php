<?php

use App\Livewire\Applicant\ApplicantOnlineTest;
use App\Livewire\Employee\EmployeeOnlineTest;
use App\Models\ApplicantProfile;
use App\Models\Company;
use App\Models\Department;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\TestCategory;
use App\Models\User;
use Livewire\Livewire;

function seedFatPackageFixture(bool $isFat = true): array
{
    $company = Company::create(['name' => 'PT Paket FAT']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Finance']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Finance Accounting',
        'title_en'        => 'Finance Accounting',
        'description'     => 'Deskripsi',
        'description_en'  => 'Description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 1,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $category = TestCategory::create(['name' => $isFat ? 'FAT' : 'Teknis']);

    $test = Test::create([
        'job_id'           => $job->id,
        'department_id'    => $dept->id,
        'category_id'      => $category->id,
        'title'            => $isFat ? 'Tes FAT Paket' : 'Tes Kemampuan Kerja',
        'duration_minutes' => 45,
        'passing_score'    => 60,
        'total_questions'  => 1,
        'test_type'        => 'recruitment',
    ]);
    $job->tests()->attach($test->id);

    $q = QuestionBank::create([
        'category_id'   => $category->id,
        'question'      => 'Soal contoh 1',
        'question_type' => 'multiple_choice',
        'points'        => 1,
    ]);
    QuestionOption::create(['question_id' => $q->id, 'option_text' => 'Benar', 'is_correct' => true]);
    $test->questions()->attach($q->id, ['order_number' => 1]);

    $applicant = User::factory()->create(['role_id' => 3, 'email' => uniqid('app_') . '@example.test']);
    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicant->id],
        ['full_name' => 'Peserta FAT', 'nik' => '337401010101' . random_int(1000, 9999)]
    );

    $application = JobApplication::create([
        'job_id'           => $job->id,
        'profile_id'       => $profile->id,
        'status'           => 'Reviewed',
        'applied_at'       => now(),
        'test_deadline_at' => now()->addDays(3),
    ]);

    $employee = User::factory()->create(['role_id' => 4, 'email' => uniqid('emp_') . '@example.test']);

    return compact('test', 'applicant', 'application', 'employee');
}

test('applicant FAT defaults to unselected package and requires choosing a package before starting', function () {
    $fx = seedFatPackageFixture(isFat: true);
    $this->actingAs($fx['applicant']);

    $component = Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['test']->id,
    ]);

    $component
        ->assertSet('selectedPkg', null)
        ->assertSet('testState', 'intro')
        ->assertSee('BELUM DIPILIH')
        ->assertSee('Wajib pilih salah satu')
        ->assertSee('Pilih paket jumlah soal & waktu terlebih dahulu');

    $component->call('startTest')
        ->assertSet('testState', 'intro')
        ->assertSee('Silakan pilih paket jumlah soal dan waktu ujian terlebih dahulu.');

    expect(TestAttempt::where('job_application_id', $fx['application']->id)->count())->toBe(0);

    $component->set('selectedPkg', 3)
        ->call('startTest', 3)
        ->assertSet('testState', 'taking')
        ->assertSet('selectedPkg', 3);

    $attempt = TestAttempt::where('job_application_id', $fx['application']->id)->first();
    expect($attempt)->not->toBeNull()
        ->and((int) $attempt->package_id)->toBe(3)
        ->and((int) $attempt->duration_minutes)->toBe(120);
});

test('non-FAT applicant test still starts normally without selecting a package', function () {
    $fx = seedFatPackageFixture(isFat: false);
    $this->actingAs($fx['applicant']);

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['test']->id,
    ])
        ->assertSet('selectedPkg', null)
        ->call('startTest')
        ->assertSet('testState', 'taking');

    expect(TestAttempt::where('job_application_id', $fx['application']->id)->count())->toBe(1);
});

test('employee FAT defaults to unselected package and requires choosing a package before starting', function () {
    $fx = seedFatPackageFixture(isFat: true);
    $this->actingAs($fx['employee']);

    $component = Livewire::test(EmployeeOnlineTest::class, [
        'testId' => $fx['test']->id,
    ]);

    $component
        ->set('participantAge', 25)
        ->assertSet('selectedPkg', null)
        ->assertSet('testState', 'intro')
        ->assertSee('BELUM DIPILIH')
        ->assertSee('Wajib pilih salah satu')
        ->assertSee('Pilih paket jumlah soal & waktu terlebih dahulu');

    $component->call('startTest')
        ->assertSet('testState', 'intro')
        ->assertSee('Silakan pilih paket jumlah soal dan waktu ujian terlebih dahulu.');

    expect(TestAttempt::where('user_id', $fx['employee']->id)->count())->toBe(0);

    $component->set('selectedPkg', 4)
        ->call('startTest', 4)
        ->assertSet('testState', 'taking')
        ->assertSet('selectedPkg', 4);

    $attempt = TestAttempt::where('user_id', $fx['employee']->id)->first();
    expect($attempt)->not->toBeNull()
        ->and((int) $attempt->package_id)->toBe(4)
        ->and((int) $attempt->duration_minutes)->toBe(60);
});
