<?php

use App\Livewire\Admin\TestEvaluationTable;
use App\Models\ApplicantProfile;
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

function seedEvaluationFixtures(): array
{
    $admin = User::factory()->create(['role_id' => 1]);
    $company = Company::create(['name' => 'PT Uji Performa']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Engineering']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Backend Engineer',
        'title_en'        => 'Backend Engineer',
        'description'     => 'Deskripsi pekerjaan',
        'description_en'  => 'Job description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 2,
        'deadline'        => now()->addDays(14)->toDateString(),
        'status'          => 'Open',
    ]);

    $category = TestCategory::create(['name' => 'Teknis']);
    $test = Test::create([
        'job_id'           => $job->id,
        'category_id'      => $category->id,
        'title'            => 'Tes Kemampuan Teknis',
        'duration_minutes' => 30,
        'passing_score'    => 60,
        'total_questions'  => 1,
    ]);
    $job->tests()->attach($test->id);

    $question = QuestionBank::create([
        'category_id'   => $category->id,
        'question'      => 'Apa kepanjangan SQL?',
        'question_type' => 'multiple_choice',
        'points'        => 10,
    ]);
    $option = QuestionOption::create([
        'question_id' => $question->id,
        'option_text' => 'Structured Query Language',
        'is_correct'  => true,
    ]);

    $names = ['Budi Santoso', 'Siti Rahma'];
    $attempts = [];

    foreach ($names as $idx => $fullName) {
        $applicantUser = User::factory()->create([
            'role_id' => 3,
            'name'    => $fullName,
            'email'   => "pelamar{$idx}@example.test",
        ]);
        $profile = ApplicantProfile::updateOrCreate(
            ['user_id' => $applicantUser->id],
            [
                'full_name' => $fullName,
                'nik'       => '337401010101000' . ($idx + 1),
            ]
        );
        $application = JobApplication::create([
            'job_id'     => $job->id,
            'profile_id' => $profile->id,
            'status'     => 'Reviewed',
            'applied_at' => now(),
        ]);
        $attempt = TestAttempt::create([
            'job_application_id' => $application->id,
            'test_id'            => $test->id,
            'attempt_type'       => 'applicant',
            'question_ids'       => [$question->id],
            'started_at'         => now()->subMinutes(10),
            'finished_at'        => now(),
            'objective_score'    => 10,
            'total_score'        => 10,
            'status'             => 'passed',
        ]);
        TestAnswer::create([
            'attempt_id'  => $attempt->id,
            'question_id' => $question->id,
            'option_id'   => $option->id,
            'score'       => 10,
        ]);

        $attempts[] = $attempt;
    }

    return compact('admin', 'attempts', 'question');
}

test('by_applicant mode renders without heavy answer json and supports search, filter, sort, and lazy modal detail', function () {
    $fx = seedEvaluationFixtures();
    $this->actingAs($fx['admin']);

    $component = Livewire::test(TestEvaluationTable::class)
        ->set('viewMode', 'by_applicant')
        ->set('perPage', 25)
        ->assertSee('Budi Santoso')
        ->assertSee('Siti Rahma')
        ->assertSee('fetchAndOpenGradingModal(' . $fx['attempts'][0]->id)
        ->assertDontSee('Structured Query Language');

    $component->set('search', 'Budi')
        ->assertSee('Budi Santoso')
        ->assertDontSee('Siti Rahma');

    $component->set('search', '')
        ->set('status', 'passed')
        ->call('sortBy', 'applicant')
        ->assertSee('Budi Santoso')
        ->assertSee('Siti Rahma');

    $payload = $component->instance()->getAttemptDetailPayload($fx['attempts'][0]->id);

    expect($payload['id'])->toBe($fx['attempts'][0]->id)
        ->and($payload['answers'])->toHaveCount(1)
        ->and($payload['answers'][0]['question']['question'])->toBe('Apa kepanjangan SQL?')
        ->and($payload['aspect_evaluation'])->toBeArray();
});

test('unauthorized user cannot fetch attempt detail payload', function () {
    $fx = seedEvaluationFixtures();
    $applicant = User::factory()->create(['role_id' => 3]);
    $this->actingAs($applicant);

    expect(fn () => (new TestEvaluationTable())->getAttemptDetailPayload($fx['attempts'][0]->id))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
