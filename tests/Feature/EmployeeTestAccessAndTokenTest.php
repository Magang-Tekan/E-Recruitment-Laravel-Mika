<?php

use App\Livewire\Admin\EmployeeTestTable;
use App\Livewire\Employee\EmployeeAssessmentPortal;
use App\Livewire\Employee\EmployeeOnlineTest;
use App\Livewire\Employee\EmployeeSidebar;
use App\Models\Company;
use App\Models\Department;
use App\Models\EmployeeProfile;
use App\Models\EmployeeTestAccess;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\TestCategory;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Livewire;

function seedEmployeeAccessFixture(bool $requireToken = false): array
{
    $admin = User::factory()->create(['role_id' => 1, 'name' => 'Admin HR']);
    $company = Company::create(['name' => 'PT Uji Akses']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Operasional']);
    $category = TestCategory::create(['name' => 'Teknis']);

    $test = Test::create([
        'test_type'                 => 'employee',
        'department_id'             => $dept->id,
        'target_employee_type'      => 'all',
        'category_id'               => $category->id,
        'title'                     => 'Tes Wajib Kantor',
        'duration_minutes'          => 60,
        'passing_score'             => 70,
        'total_questions'           => 1,
        'is_active'                 => true,
        'require_session_token'     => $requireToken,
        'session_token_ttl_minutes' => 15,
    ]);

    $q = QuestionBank::create([
        'category_id'   => $category->id,
        'question'      => 'Pertanyaan uji 1',
        'question_type' => 'multiple_choice',
        'points'        => 100,
    ]);
    QuestionOption::create(['question_id' => $q->id, 'option_text' => 'Benar', 'is_correct' => true]);
    $test->questions()->attach($q->id, ['order_number' => 1]);

    $empAbsent = User::factory()->create(['role_id' => 4, 'name' => 'Karyawan Tidak Hadir', 'email' => uniqid('abs_') . '@example.test']);
    EmployeeProfile::updateOrCreate(
        ['user_id' => $empAbsent->id],
        [
            'full_name'     => 'Karyawan Tidak Hadir',
            'company_id'    => $company->id,
            'department_id' => $dept->id,
            'employee_type' => 'permanent',
            'birth_date'    => '1995-01-01',
        ]
    );

    $empPresent = User::factory()->create(['role_id' => 4, 'name' => 'Karyawan Hadir', 'email' => uniqid('prs_') . '@example.test']);
    EmployeeProfile::updateOrCreate(
        ['user_id' => $empPresent->id],
        [
            'full_name'     => 'Karyawan Hadir',
            'company_id'    => $company->id,
            'department_id' => $dept->id,
            'employee_type' => 'permanent',
            'birth_date'    => '1996-05-05',
        ]
    );

    return compact('admin', 'company', 'dept', 'category', 'test', 'empAbsent', 'empPresent');
}

test('admin can mark employee absent to block test access and reactivate when present', function () {
    $fx = seedEmployeeAccessFixture(requireToken: false);

    $this->actingAs($fx['admin']);
    Livewire::test(EmployeeTestTable::class)
        ->call('openAccessModal', $fx['test']->id)
        ->set('blockReasonInput', 'Tidak hadir — wajib susulan di kantor')
        ->call('setEmployeeAttendance', $fx['empAbsent']->id, EmployeeTestAccess::ATTENDANCE_ABSENT)
        ->call('setEmployeeAttendance', $fx['empPresent']->id, EmployeeTestAccess::ATTENDANCE_PRESENT);

    $absentAccess = EmployeeTestAccess::where('test_id', $fx['test']->id)
        ->where('user_id', $fx['empAbsent']->id)
        ->first();

    expect($absentAccess)->not->toBeNull()
        ->and($absentAccess->is_blocked)->toBeTrue()
        ->and($absentAccess->attendance_status)->toBe(EmployeeTestAccess::ATTENDANCE_ABSENT);

    // Karyawan tidak hadir: tetap melihat kartu dalam status Terkunci, sidebar count = 0, URL langsung diblokir
    $this->actingAs($fx['empAbsent']);
    Livewire::test(EmployeeAssessmentPortal::class)
        ->assertSee('Tes Wajib Kantor')
        ->assertSee('Terkunci')
        ->assertSee('Tidak hadir');

    Livewire::test(EmployeeSidebar::class)
        ->assertViewHas('availableTestsCount', 0);

    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->assertRedirect(route('employee.dashboard'));

    // Karyawan hadir: bisa memulai tes
    $this->actingAs($fx['empPresent']);
    Livewire::test(EmployeeSidebar::class)
        ->assertViewHas('availableTestsCount', 1);

    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->call('startTest')
        ->assertSet('testState', 'taking');

    // Admin mengaktifkan kembali karyawan yang sebelumnya tidak hadir
    $this->actingAs($fx['admin']);
    Livewire::test(EmployeeTestTable::class)
        ->call('openAccessModal', $fx['test']->id)
        ->call('setEmployeeAttendance', $fx['empAbsent']->id, EmployeeTestAccess::ATTENDANCE_PRESENT);

    $this->actingAs($fx['empAbsent']);
    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->call('startTest')
        ->assertSet('testState', 'taking');
});

test('session token expires after 15 minutes for new attempts but in-progress attempts can continue', function () {
    $fx = seedEmployeeAccessFixture(requireToken: true);

    // Admin generate token 15 menit
    $this->actingAs($fx['admin']);
    Livewire::test(EmployeeTestTable::class)
        ->call('openAccessModal', $fx['test']->id)
        ->call('generateToken', 15);

    $fx['test']->refresh();
    $token = $fx['test']->session_token;
    expect($token)->not->toBeEmpty()
        ->and($fx['test']->hasValidSessionToken())->toBeTrue();

    // Karyawan gagal mulai tanpa token atau dengan token salah
    $this->actingAs($fx['empPresent']);
    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->call('startTest')
        ->assertHasErrors('sessionTokenInput')
        ->assertSet('testState', 'intro');

    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->set('sessionTokenInput', 'SALAH1')
        ->call('startTest')
        ->assertHasErrors('sessionTokenInput')
        ->assertSet('testState', 'intro');

    // Karyawan berhasil mulai dengan token yang benar
    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->set('sessionTokenInput', $token)
        ->call('startTest')
        ->assertHasNoErrors('sessionTokenInput')
        ->assertSet('testState', 'taking');

    expect(TestAttempt::where('user_id', $fx['empPresent']->id)->count())->toBe(1);

    // Simulasikan waktu maju 16 menit (token kadaluarsa)
    Carbon::setTestNow(now()->addMinutes(16));

    // Karyawan yang sudah in_progress tetap bisa melanjutkan tanpa token ulang
    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->assertSet('testState', 'taking');

    // Karyawan lain yang belum mulai ditolak karena token sudah kadaluarsa
    $this->actingAs($fx['empAbsent']);
    Livewire::test(EmployeeOnlineTest::class, ['testId' => $fx['test']->id])
        ->set('sessionTokenInput', $token)
        ->call('startTest')
        ->assertHasErrors('sessionTokenInput')
        ->assertSet('testState', 'intro');

    Carbon::setTestNow();
});
