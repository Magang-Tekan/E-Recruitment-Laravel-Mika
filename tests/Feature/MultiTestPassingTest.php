<?php

use App\Livewire\Admin\TestEvaluationTable;
use App\Livewire\Applicant\ApplicantOnlineTest;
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
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function seedMultiTestScenario(bool $withEssaySecondTest = false): array
{
    $admin = User::factory()->create(['role_id' => 1]);
    $company = Company::create(['name' => 'PT Multi Tes']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Operations']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Magang MIKA',
        'title_en'        => 'MIKA Intern',
        'description'     => 'Deskripsi magang',
        'description_en'  => 'Intern description',
        'employment_type' => 'Internship',
        'location'        => 'Semarang',
        'quota'           => 2,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $category = TestCategory::create(['name' => 'Teknis']);

    $tkk = Test::create([
        'job_id'           => $job->id,
        'category_id'      => $category->id,
        'title'            => 'Tes Kemampuan Kerja (TKK)',
        'duration_minutes' => 30,
        'passing_score'    => 60,
        'total_questions'  => 1,
        'test_type'        => 'recruitment',
    ]);
    $job->tests()->attach($tkk->id, ['created_at' => now()->subMinutes(10), 'updated_at' => now()->subMinutes(10)]);

    $tkkQ = QuestionBank::create([
        'category_id'   => $category->id,
        'question'      => 'Soal TKK 1',
        'question_type' => 'multiple_choice',
        'points'        => 1,
    ]);
    $tkkCorrect = QuestionOption::create(['question_id' => $tkkQ->id, 'option_text' => 'Benar', 'is_correct' => true]);
    $tkkWrong = QuestionOption::create(['question_id' => $tkkQ->id, 'option_text' => 'Salah', 'is_correct' => false]);
    $tkk->questions()->attach($tkkQ->id, ['order_number' => 1]);

    $fat = Test::create([
        'job_id'           => $job->id,
        'category_id'      => $category->id,
        'title'            => 'Tes FAT (MAGANG)',
        'duration_minutes' => 30,
        'passing_score'    => 60,
        'total_questions'  => 1,
        'test_type'        => 'recruitment',
    ]);
    $job->tests()->attach($fat->id, ['created_at' => now()->subMinutes(5), 'updated_at' => now()->subMinutes(5)]);

    $fatQ = QuestionBank::create([
        'category_id'   => $category->id,
        'question'      => $withEssaySecondTest ? 'Soal Esai FAT' : 'Soal PG FAT',
        'question_type' => $withEssaySecondTest ? 'essay' : 'multiple_choice',
        'points'        => 100,
    ]);
    $fatCorrect = null;
    $fatWrong = null;
    if (! $withEssaySecondTest) {
        $fatCorrect = QuestionOption::create(['question_id' => $fatQ->id, 'option_text' => 'Benar', 'is_correct' => true]);
        $fatWrong = QuestionOption::create(['question_id' => $fatQ->id, 'option_text' => 'Salah', 'is_correct' => false]);
    }
    $fat->questions()->attach($fatQ->id, ['order_number' => 1]);

    $applicant = User::factory()->create(['role_id' => 3, 'name' => 'Bima', 'email' => 'bima@example.test']);
    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicant->id],
        ['full_name' => 'Bima Pratama', 'nik' => '3374010101019999']
    );

    $application = JobApplication::create([
        'job_id'           => $job->id,
        'profile_id'       => $profile->id,
        'status'           => 'Reviewed',
        'applied_at'       => now()->subDay(),
        'test_deadline_at' => now()->addDay(),
    ]);

    return compact(
        'admin', 'applicant', 'application', 'job',
        'tkk', 'tkkQ', 'tkkCorrect', 'tkkWrong',
        'fat', 'fatQ', 'fatCorrect', 'fatWrong'
    );
}

test('passing TKK alone does not promote to Shortlisted while FAT is unfinished and expired auto-fail still works', function () {
    $fx = seedMultiTestScenario();
    $this->actingAs($fx['applicant']);

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['tkk']->id,
    ])
        ->call('startTest')
        ->call('saveAnswer', $fx['tkkQ']->id, $fx['tkkCorrect']->id)
        ->call('finishTest');

    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Reviewed');

    $outcome = $fx['application']->evaluateOnlineTestOutcome();
    expect($outcome['all_tests_completed'])->toBeFalse()
        ->and($outcome['all_kkm_passed'])->toBeFalse()
        ->and($outcome['missing_test_titles'])->toBe(['Tes FAT (MAGANG)']);

    // Jika tenggat terlewat sebelum FAT dikerjakan, syncExpiredTestFailures tetap bisa menggugurkannya
    $fx['application']->update(['test_deadline_at' => now()->subMinute()]);
    JobApplication::syncExpiredTestFailures(profileId: $fx['application']->profile_id, sendEmail: false);

    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Rejected')
        ->and($fx['application']->test_expired_failed_at)->not->toBeNull();
});

test('passing TKK then failing FAT keeps status at Reviewed instead of Shortlisted', function () {
    $fx = seedMultiTestScenario();
    $this->actingAs($fx['applicant']);

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['tkk']->id,
    ])
        ->call('startTest')
        ->call('saveAnswer', $fx['tkkQ']->id, $fx['tkkCorrect']->id)
        ->call('finishTest');

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['fat']->id,
    ])
        ->call('startTest', 4)
        ->call('saveAnswer', $fx['fatQ']->id, $fx['fatWrong']->id)
        ->call('finishTest');

    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Reviewed')
        ->and($fx['application']->notes)->toContain('di bawah KKM')
        ->and($fx['application']->notes)->toContain('Tes FAT (MAGANG)');

    $outcome = $fx['application']->evaluateOnlineTestOutcome();
    expect($outcome['all_tests_completed'])->toBeTrue()
        ->and($outcome['has_failed_test'])->toBeTrue()
        ->and($outcome['all_kkm_passed'])->toBeFalse();

    // Admin detail payload & normal approval guard
    $this->actingAs($fx['admin']);
    $tkkAttempt = TestAttempt::where('job_application_id', $fx['application']->id)
        ->where('test_id', $fx['tkk']->id)
        ->firstOrFail();

    $payload = (new TestEvaluationTable())->getAttemptDetailPayload($tkkAttempt->id);
    expect($payload['multi_test_summary']['has_failed_test'])->toBeTrue();

    // Normal Double Approval tidak boleh meloloskan lamaran yang masih punya tes failed
    $response = $this->put(route('admin.test_evaluation.grade', $tkkAttempt->id), [
        'test_decision'      => 'approved',
        'application_status' => 'Shortlisted',
        'send_email'         => 0,
    ]);
    $response->assertSessionHas('error');

    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Reviewed');

    // Tetapi Admin Override tetap bisa meloloskan bila HR mengaktifkan Hak Veto
    $overrideResponse = $this->put(route('admin.test_evaluation.grade', $tkkAttempt->id), [
        'test_decision'      => 'override_shortlisted',
        'application_status' => 'Shortlisted',
        'send_email'         => 0,
    ]);
    $overrideResponse->assertSessionHas('update');

    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Shortlisted');
});

test('passing both TKK and FAT promotes application to Shortlisted automatically', function () {
    $fx = seedMultiTestScenario();
    $this->actingAs($fx['applicant']);

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['tkk']->id,
    ])
        ->call('startTest')
        ->call('saveAnswer', $fx['tkkQ']->id, $fx['tkkCorrect']->id)
        ->call('finishTest');

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['fat']->id,
    ])
        ->call('startTest', 4)
        ->call('saveAnswer', $fx['fatQ']->id, $fx['fatCorrect']->id)
        ->call('finishTest');

    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Shortlisted');
});

test('pending essay prevents premature Shortlisted until graded above KKM', function () {
    $fx = seedMultiTestScenario(withEssaySecondTest: true);
    $this->actingAs($fx['applicant']);

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['tkk']->id,
    ])
        ->call('startTest')
        ->call('saveAnswer', $fx['tkkQ']->id, $fx['tkkCorrect']->id)
        ->call('finishTest');

    Livewire::test(ApplicantOnlineTest::class, [
        'applicationId' => $fx['application']->id,
        'testId'        => $fx['fat']->id,
    ])
        ->call('startTest', 4)
        ->set('answers.' . $fx['fatQ']->id, 'Jawaban esai pelamar')
        ->call('finishTest');

    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Reviewed')
        ->and($fx['application']->evaluateOnlineTestOutcome()['has_pending_essay'])->toBeTrue();

    // Admin menilai esai di bawah KKM -> tetap tidak Shortlisted via persetujuan normal
    $this->actingAs($fx['admin']);
    $fatAttempt = TestAttempt::where('job_application_id', $fx['application']->id)
        ->where('test_id', $fx['fat']->id)
        ->with('answers')
        ->firstOrFail();

    $answerId = $fatAttempt->answers->first()->id;

    $failGrade = $this->put(route('admin.test_evaluation.grade', $fatAttempt->id), [
        'essay_scores'       => [$answerId => 20],
        'test_decision'      => 'approved',
        'send_email'         => 0,
    ]);
    $failGrade->assertSessionHas('error');
    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Reviewed');

    // Admin menilai ulang esai di atas KKM & menyetujui -> naik ke Shortlisted
    $passGrade = $this->put(route('admin.test_evaluation.grade', $fatAttempt->id), [
        'essay_scores'       => [$answerId => 85],
        'test_decision'      => 'approved',
        'send_email'         => 0,
    ]);
    $passGrade->assertSessionHas('update');
    $fx['application']->refresh();
    expect($fx['application']->status)->toBe('Shortlisted');
});
