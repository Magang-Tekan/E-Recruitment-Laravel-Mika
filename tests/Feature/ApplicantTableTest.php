<?php

use App\Livewire\Admin\ApplicantTable;
use App\Models\ApplicantProfile;
use App\Models\Company;
use App\Models\Degree;
use App\Models\Department;
use App\Models\Education;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Livewire\Livewire;

function seedApplicantTableFixtures(): array
{
    $admin = User::factory()->create(['role_id' => 1]);
    $company = Company::create(['name' => 'PT Maju Jaya']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Operasional']);

    $job = Job::create([
        'company_id'      => $company->id,
        'department_id'   => $dept->id,
        'title'           => 'Staff Logistik',
        'title_en'        => 'Logistics Staff',
        'description'     => 'Deskripsi',
        'description_en'  => 'Description',
        'employment_type' => 'Full-time',
        'location'        => 'Semarang',
        'quota'           => 3,
        'deadline'        => now()->addDays(10)->toDateString(),
        'status'          => 'Open',
    ]);

    $degree = Degree::create(['name' => 'S1', 'rank' => 1]);

    $people = [
        ['name' => 'Andi Wijaya', 'city' => 'Semarang', 'status' => 'Submitted', 'school' => 'UNDIP'],
        ['name' => 'Rina Kusuma', 'city' => 'Surabaya', 'status' => 'Reviewed', 'school' => 'ITS'],
    ];

    $applications = [];
    foreach ($people as $idx => $person) {
        $u = User::factory()->create([
            'role_id' => 3,
            'name'    => $person['name'],
            'email'   => "applicant{$idx}@example.test",
        ]);
        $profile = ApplicantProfile::updateOrCreate(
            ['user_id' => $u->id],
            [
                'full_name' => $person['name'],
                'nik'       => '337402020202000' . ($idx + 1),
                'city'      => $person['city'],
            ]
        );
        Education::create([
            'profile_id'  => $profile->id,
            'school_name' => $person['school'],
            'degree_id'   => $degree->id,
            'degree'      => 'S1',
            'major'       => 'Teknik Industri',
            'start_year'  => 2018,
            'end_year'    => 2022,
        ]);
        $applications[] = JobApplication::create([
            'job_id'     => $job->id,
            'profile_id' => $profile->id,
            'status'     => $person['status'],
            'applied_at' => now(),
        ]);
    }

    return compact('admin', 'applications');
}

test('applicant table renders without heavy profile payload and supports search, filters, sort, and lazy detail modal', function () {
    $fx = seedApplicantTableFixtures();
    $this->actingAs($fx['admin']);

    $component = Livewire::test(ApplicantTable::class)
        ->set('perPage', 25)
        ->assertSee('Andi Wijaya')
        ->assertSee('Rina Kusuma')
        ->assertSee('fetchAndOpenDetailModal(' . $fx['applications'][0]->id . ')')
        ->assertDontSee('"school_name":"UNDIP"');

    $component->set('search', 'Andi')
        ->assertSee('Andi Wijaya')
        ->assertDontSee('Rina Kusuma');

    $component->set('search', '')
        ->set('statusFilter', 'reviewed')
        ->assertSee('Rina Kusuma')
        ->assertDontSee('Andi Wijaya');

    $component->set('statusFilter', '')
        ->set('cityFilter', 'Semarang')
        ->set('degreeFilter', 'S1')
        ->call('sortBy', 'applicant')
        ->assertSee('Andi Wijaya')
        ->assertDontSee('Rina Kusuma');

    $detail = $component->instance()->getApplicationDetailPayload($fx['applications'][0]->id);

    expect($detail['id'])->toBe($fx['applications'][0]->id)
        ->and($detail['applicant_profile']['full_name'])->toBe('Andi Wijaya')
        ->and($detail['applicant_profile']['educations'])->toHaveCount(1)
        ->and($detail['applicant_profile']['educations'][0]['school_name'])->toBe('UNDIP');
});

test('unauthorized applicant cannot fetch application detail payload', function () {
    $fx = seedApplicantTableFixtures();
    $applicant = User::factory()->create(['role_id' => 3]);
    $this->actingAs($applicant);

    expect(fn () => (new ApplicantTable())->getApplicationDetailPayload($fx['applications'][0]->id))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
