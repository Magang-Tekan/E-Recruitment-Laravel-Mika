<?php

use App\Livewire\Admin\InterviewScheduleTable;
use App\Livewire\Applicant\Riwayat;
use App\Mail\InterviewInvitationMail;
use App\Models\ApplicantProfile;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\Department;
use App\Models\InterviewSchedule;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

function seedInterviewConfirmationFixtures(): array
{
    $admin = User::factory()->create(['role_id' => 1, 'name' => 'HR Admin']);
    $company = Company::create(['name' => 'PT Mika Nusantara', 'city' => 'Semarang']);
    $dept = Department::create(['company_id' => $company->id, 'name' => 'Technology']);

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

    $applicantUser = User::factory()->create([
        'role_id' => 3,
        'name'    => 'Budi Santoso',
        'email'   => 'budi@example.test',
    ]);

    $profile = ApplicantProfile::updateOrCreate(
        ['user_id' => $applicantUser->id],
        [
            'full_name' => 'Budi Santoso',
            'nik'       => '3374010101010001',
            'phone'     => '081234567890',
            'city'      => 'Semarang',
        ]
    );

    $application = JobApplication::create([
        'job_id'     => $job->id,
        'profile_id' => $profile->id,
        'status'     => 'Shortlisted',
        'applied_at' => now(),
    ]);

    return compact('admin', 'company', 'job', 'applicantUser', 'profile', 'application');
}

test('admin creating interview sends email invitation and provides hybrid wa.me fallback when gateway is not configured', function () {
    Mail::fake();
    config()->set('services.whatsapp.driver', 'log');
    config()->set('services.whatsapp.token', null);

    $fx = seedInterviewConfirmationFixtures();
    $this->actingAs($fx['admin']);

    $response = $this->post(route('admin.interview_schedule.store'), [
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDays(2)->setTime(10, 0)->format('Y-m-d\TH:i'),
        'interview_type'      => 'online',
        'location'            => 'Online (Google Meet)',
        'meeting_link'        => 'https://meet.google.com/abc-defg-hij',
        'notes'               => 'Siapkan portofolio terbaru.',
        'status'              => 'Scheduled',
    ]);

    $response->assertRedirect(route('admin.interview_schedule'));
    $response->assertSessionHas('wa_fallback_url');

    $schedule = InterviewSchedule::first();
    expect($schedule)->not->toBeNull();
    expect($schedule->confirmation_token)->not->toBeEmpty();
    expect($schedule->confirmation_status)->toBe('pending');
    expect($schedule->email_invitation_sent_at)->not->toBeNull();
    expect($schedule->whatsapp_invitation_sent_at)->toBeNull();

    $waUrl = session('wa_fallback_url');
    expect($waUrl)->toStartWith('https://wa.me/6281234567890?text=');
    expect(urldecode($waUrl))->toContain($schedule->confirmation_token);

    Mail::assertSent(InterviewInvitationMail::class, function (InterviewInvitationMail $mail) use ($fx) {
        return $mail->hasTo($fx['applicantUser']->email) && ! $mail->isReschedule && ! $mail->isReminder;
    });
});

test('admin creating interview sends whatsapp automatically when fonnte gateway is configured', function () {
    Mail::fake();
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => 'wa-123'], 200),
    ]);

    config()->set('services.whatsapp.driver', 'fonnte');
    config()->set('services.whatsapp.token', 'test-fonnte-token');

    $fx = seedInterviewConfirmationFixtures();
    $this->actingAs($fx['admin']);

    $response = $this->post(route('admin.interview_schedule.store'), [
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDays(2)->setTime(14, 0)->format('Y-m-d\TH:i'),
        'interview_type'      => 'offline',
        'location'            => 'Kantor Pusat Semarang',
        'status'              => 'Scheduled',
    ]);

    $response->assertRedirect(route('admin.interview_schedule'));
    $response->assertSessionMissing('wa_fallback_url');

    $schedule = InterviewSchedule::first();
    expect($schedule->whatsapp_invitation_sent_at)->not->toBeNull();

    Http::assertSent(function ($request) use ($schedule) {
        return $request->url() === 'https://api.fonnte.com/send'
            && $request['target'] === '6281234567890'
            && str_contains($request['message'], $schedule->confirmation_token);
    });
});

test('candidate can confirm or request reschedule via token link from email and whatsapp', function () {
    $fx = seedInterviewConfirmationFixtures();
    $schedule = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDays(2)->setTime(9, 30),
        'location'            => 'Online (Google Meet)',
        'meeting_link'        => 'https://meet.google.com/xyz-uvwx-yz',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'tokentest1234567890abcdef',
        'confirmation_status' => 'pending',
    ]);

    // GET page should display details without changing confirmation_status
    $this->get(route('interview.confirm.show', ['token' => $schedule->confirmation_token, 'channel' => 'email']))
        ->assertOk()
        ->assertSee('Backend Engineer')
        ->assertSee('Saya Konfirmasi Hadir');

    expect($schedule->fresh()->confirmation_status)->toBe('pending');

    // Declining/rescheduling without notes must fail validation
    $this->post(route('interview.confirm.submit', ['token' => $schedule->confirmation_token]), [
        'decision'           => 'reschedule_requested',
        'channel'            => 'whatsapp',
        'confirmation_notes' => '',
    ])->assertSessionHasErrors('confirmation_notes');

    // Valid reschedule request via WhatsApp link
    $this->post(route('interview.confirm.submit', ['token' => $schedule->confirmation_token]), [
        'decision'           => 'reschedule_requested',
        'channel'            => 'whatsapp',
        'confirmation_notes' => 'Bisa dijadwalkan ulang hari Kamis pukul 13.00 WIB?',
    ])->assertRedirect();

    $schedule->refresh();
    expect($schedule->confirmation_status)->toBe('reschedule_requested');
    expect($schedule->confirmation_channel)->toBe('whatsapp');
    expect($schedule->confirmation_notes)->toBe('Bisa dijadwalkan ulang hari Kamis pukul 13.00 WIB?');
    expect($schedule->confirmed_at)->not->toBeNull();

    // Confirm attendance via Email link
    $this->post(route('interview.confirm.submit', ['token' => $schedule->confirmation_token]), [
        'decision' => 'confirmed',
        'channel'  => 'email',
    ])->assertRedirect();

    $schedule->refresh();
    expect($schedule->confirmation_status)->toBe('confirmed');
    expect($schedule->confirmation_channel)->toBe('email');
    expect($schedule->confirmation_notes)->toBeNull();

    expect(ApplicationStatusHistory::where('job_applications_id', $fx['application']->id)->count())->toBe(2);
});

test('applicant can confirm attendance from portal riwayat and cannot modify another applicants schedule', function () {
    $fx = seedInterviewConfirmationFixtures();
    $schedule = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDay()->setTime(11, 0),
        'location'            => 'Ruang Meeting Lt. 2',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'portaltoken123456',
        'confirmation_status' => 'pending',
    ]);

    // Another applicant cannot confirm this schedule
    $otherUser = User::factory()->create(['role_id' => 3]);
    ApplicantProfile::updateOrCreate(
        ['user_id' => $otherUser->id],
        ['full_name' => 'Pelamar Lain', 'nik' => '3374010101010009']
    );

    $this->actingAs($otherUser);
    Livewire::test(Riwayat::class)
        ->call('confirmInterviewAttendance', $schedule->id);
    expect($schedule->fresh()->confirmation_status)->toBe('pending');

    // Owner applicant confirms via portal
    $this->actingAs($fx['applicantUser']);
    Livewire::test(Riwayat::class)
        ->call('confirmInterviewAttendance', $schedule->id)
        ->assertSee('Hadir');

    $schedule->refresh();
    expect($schedule->confirmation_status)->toBe('confirmed');
    expect($schedule->confirmation_channel)->toBe('portal');
    expect($schedule->confirmed_at)->not->toBeNull();
});

test('rescheduling interview resets attendance confirmation and sends updated email and whatsapp', function () {
    Mail::fake();
    config()->set('services.whatsapp.driver', 'log');

    $fx = seedInterviewConfirmationFixtures();
    $fx['application']->update(['status' => 'Interview']);

    $schedule = InterviewSchedule::create([
        'job_applications_id'  => $fx['application']->id,
        'users_id'             => $fx['admin']->id,
        'interview_date'       => now()->addDays(2)->setTime(10, 0),
        'location'             => 'Online (Google Meet)',
        'meeting_link'         => 'https://meet.google.com/old-link',
        'status'               => 'Scheduled',
        'confirmation_token'   => 'reschedtoken123',
        'confirmation_status'  => 'confirmed',
        'confirmation_channel' => 'email',
        'confirmed_at'         => now(),
        'reminder_sent_at'     => now()->subHours(2),
    ]);

    $this->actingAs($fx['admin']);
    $response = $this->put(route('admin.interview_schedule.update', $schedule->id), [
        'users_id'       => $fx['admin']->id,
        'interview_date' => now()->addDays(4)->setTime(15, 0)->format('Y-m-d\TH:i'),
        'interview_type' => 'online',
        'location'       => 'Online (Zoom)',
        'meeting_link'   => 'https://zoom.us/j/123456789',
        'status'         => 'Rescheduled',
        'notes'          => 'Diundur karena bentrok jadwal pewawancara.',
    ]);

    $response->assertRedirect(route('admin.interview_schedule'));
    $response->assertSessionHas('wa_fallback_url');

    $schedule->refresh();
    expect($schedule->confirmation_status)->toBe('pending');
    expect($schedule->confirmation_channel)->toBeNull();
    expect($schedule->confirmed_at)->toBeNull();
    expect($schedule->reminder_sent_at)->toBeNull();

    Mail::assertSent(InterviewInvitationMail::class, function (InterviewInvitationMail $mail) {
        return $mail->isReschedule === true;
    });
});

test('h-1 interview reminder command only notifies pending schedules within 24 hours once', function () {
    Mail::fake();
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
    ]);
    config()->set('services.whatsapp.driver', 'fonnte');
    config()->set('services.whatsapp.token', 'test-fonnte-token');

    $fx = seedInterviewConfirmationFixtures();

    // 1. Eligible H-1 pending schedule
    $eligible = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addHours(12),
        'location'            => 'Kantor Pusat',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'eligible-h1-token',
        'confirmation_status' => 'pending',
    ]);

    // 2. Already confirmed (should be skipped)
    $confirmed = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addHours(10),
        'location'            => 'Kantor Pusat',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'confirmed-h1-token',
        'confirmation_status' => 'confirmed',
    ]);

    // 3. Too far in the future (48 hours away, should be skipped)
    $farFuture = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addHours(48),
        'location'            => 'Kantor Pusat',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'future-token',
        'confirmation_status' => 'pending',
    ]);

    $this->artisan('app:send-interview-reminders')->assertExitCode(0);

    expect($eligible->fresh()->reminder_sent_at)->not->toBeNull();
    expect($confirmed->fresh()->reminder_sent_at)->toBeNull();
    expect($farFuture->fresh()->reminder_sent_at)->toBeNull();

    Mail::assertSent(InterviewInvitationMail::class, 1);
    Mail::assertSent(InterviewInvitationMail::class, function (InterviewInvitationMail $mail) {
        return $mail->isReminder === true;
    });

    // Running a second time should send nothing (idempotent)
    $this->artisan('app:send-interview-reminders')->assertExitCode(0);
    Mail::assertSent(InterviewInvitationMail::class, 1);
});

test('admin interview schedule table filters by confirmation status and supports markWhatsappSent', function () {
    $fx = seedInterviewConfirmationFixtures();
    $schedule = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDays(2),
        'location'            => 'Online (Google Meet)',
        'meeting_link'        => 'https://meet.google.com/tbl-test-123',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'table-test-token',
        'confirmation_status' => 'pending',
    ]);

    $this->actingAs($fx['admin']);

    Livewire::test(InterviewScheduleTable::class)
        ->set('confirmationFilter', 'pending')
        ->assertSee('Budi Santoso')
        ->assertSee('Menunggu Konfirmasi')
        ->set('confirmationFilter', 'confirmed')
        ->assertDontSee('Budi Santoso')
        ->assertDontSee('title="Kirim / Buka WhatsApp Konfirmasi"', false)
        ->call('markWhatsappSent', $schedule->id);

    expect($schedule->fresh()->whatsapp_invitation_sent_at)->not->toBeNull();

    // Admin can also toggle WA manual checkbox off and back on
    Livewire::test(InterviewScheduleTable::class)
        ->call('toggleWhatsappSent', $schedule->id);
    expect($schedule->fresh()->whatsapp_invitation_sent_at)->toBeNull();

    Livewire::test(InterviewScheduleTable::class)
        ->call('toggleWhatsappSent', $schedule->id);
    expect($schedule->fresh()->whatsapp_invitation_sent_at)->not->toBeNull();
});

test('applicant whatsapp confirmation uses default 6281770555554 and updates dynamically from admin setting', function () {
    $fx = seedInterviewConfirmationFixtures();
    $schedule = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDays(2)->setTime(10, 0),
        'location'            => 'Online (Google Meet)',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'hrd-wa-dynamic-token',
        'confirmation_status' => 'pending',
    ]);

    // Default HRD number is 6281770555554 via tracked redirect route
    $waRedirectRoute = route('interview.wa_hrd', ['token' => $schedule->confirmation_token]);
    $this->get(route('interview.confirm.show', ['token' => $schedule->confirmation_token]))
        ->assertOk()
        ->assertSee($waRedirectRoute)
        ->assertSee('+6281770555554');

    // Clicking the WA HRD template link automatically checks WA (sets whatsapp_invitation_sent_at) and redirects to wa.me/6281770555554
    expect($schedule->fresh()->whatsapp_invitation_sent_at)->toBeNull();
    $redirectRes = $this->get(route('interview.wa_hrd', [
        'token'    => $schedule->confirmation_token,
        'decision' => 'confirmed',
    ]));
    $redirectRes->assertRedirect();
    expect($redirectRes->headers->get('Location'))->toStartWith('https://wa.me/6281770555554?text=');
    expect(urldecode($redirectRes->headers->get('Location')))->toContain('HADIR');
    expect($schedule->fresh()->whatsapp_invitation_sent_at)->not->toBeNull();

    $this->post(route('interview.confirm.submit', ['token' => $schedule->confirmation_token]), [
        'decision' => 'confirmed',
        'channel'  => 'whatsapp',
    ])->assertSessionHas('wa_hrd_confirm_url', function ($url) use ($schedule) {
        return str_contains($url, '/wawancara/konfirmasi/' . $schedule->confirmation_token . '/whatsapp')
            && str_contains($url, 'decision=confirmed');
    });

    // Admin updates HRD WhatsApp number dynamically via InterviewScheduleTable
    $this->actingAs($fx['admin']);
    Livewire::test(InterviewScheduleTable::class)
        ->call('openHrdWaModal')
        ->set('hrdWhatsappNumber', '081999888777')
        ->call('saveHrdWhatsappNumber')
        ->assertHasNoErrors();

    // Tracked redirect and applicant portal now immediately use the new dynamic HRD number
    $this->get(route('interview.confirm.show', ['token' => $schedule->confirmation_token]))
        ->assertOk()
        ->assertSee('+6281999888777');

    $updatedRedirect = $this->get(route('interview.wa_hrd', ['token' => $schedule->confirmation_token]));
    $updatedRedirect->assertRedirect();
    expect($updatedRedirect->headers->get('Location'))->toStartWith('https://wa.me/6281999888777?text=');

    $this->actingAs($fx['applicantUser']);
    Livewire::test(Riwayat::class)
        ->assertSee($waRedirectRoute)
        ->call('openDetail', $fx['application']->id)
        ->assertSee('+6281999888777');
});

test('reminder confirmation modal requires explicit confirm and enforces email cooldown', function () {
    Mail::fake();
    config()->set('services.whatsapp.driver', 'log');

    $fx = seedInterviewConfirmationFixtures();
    $schedule = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDays(2)->setTime(10, 0),
        'location'            => 'Online (Google Meet)',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'cooldown-modal-token',
        'confirmation_status' => 'pending',
    ]);

    $this->actingAs($fx['admin']);

    // Opening modal does NOT send any email yet
    Livewire::test(InterviewScheduleTable::class)
        ->call('openReminderModal', $schedule->id)
        ->assertSet('showReminderModal', true)
        ->assertSet('reminderInCooldown', false);
    Mail::assertNothingSent();

    // Confirming sends 1 email and activates cooldown
    Livewire::test(InterviewScheduleTable::class)
        ->call('openReminderModal', $schedule->id)
        ->set('reminderChannel', 'email')
        ->call('confirmSendReminder')
        ->assertSet('showReminderModal', false);
    Mail::assertSent(InterviewInvitationMail::class, 1);

    // Immediate second attempt is blocked by 5-minute cooldown (still only 1 email sent)
    Livewire::test(InterviewScheduleTable::class)
        ->call('openReminderModal', $schedule->id)
        ->assertSet('reminderInCooldown', true)
        ->set('reminderChannel', 'email')
        ->call('confirmSendReminder')
        ->assertHasErrors('reminderChannel');
    Mail::assertSent(InterviewInvitationMail::class, 1);

    // WhatsApp-only reminder still works even during email cooldown
    Livewire::test(InterviewScheduleTable::class)
        ->call('openReminderModal', $schedule->id)
        ->set('reminderChannel', 'whatsapp')
        ->call('confirmSendReminder')
        ->assertHasNoErrors()
        ->assertDispatched('open-wa-fallback');
    Mail::assertSent(InterviewInvitationMail::class, 1);
});

test('applicant can confirm or request reschedule directly via fast Riwayat action', function () {
    $fx = seedInterviewConfirmationFixtures();
    $schedule = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->addDays(2)->setTime(10, 0),
        'location'            => 'Kantor Pusat',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'fast-riwayat-token',
        'confirmation_status' => 'pending',
    ]);

    $this->actingAs($fx['applicantUser']);

    // Validation failure for short notes
    Livewire::test(Riwayat::class)
        ->call('submitInterviewResponseDirect', $schedule->id, 'reschedule_requested', 'abc')
        ->assertHasErrors('interviewResponseNotes');

    expect($schedule->fresh()->confirmation_status)->toBe('pending');

    // Valid reschedule request saves immediately
    Livewire::test(Riwayat::class)
        ->call('submitInterviewResponseDirect', $schedule->id, 'reschedule_requested', 'Mohon reschedule ke hari Kamis pagi')
        ->assertHasNoErrors();

    $schedule->refresh();
    expect($schedule->confirmation_status)->toBe('reschedule_requested');
    expect($schedule->confirmation_channel)->toBe('portal');
    expect($schedule->confirmation_notes)->toBe('Mohon reschedule ke hari Kamis pagi');
});

test('applicant sees missed interview notice and can submit clarification via portal web, confirm link, and whatsapp', function () {
    $fx = seedInterviewConfirmationFixtures();
    $missedSchedule = InterviewSchedule::create([
        'job_applications_id' => $fx['application']->id,
        'users_id'            => $fx['admin']->id,
        'interview_date'      => now()->subHours(6),
        'location'            => 'Kantor Pusat',
        'status'              => 'Scheduled',
        'confirmation_token'  => 'missed-clarification-token',
        'confirmation_status' => 'pending',
    ]);

    expect($missedSchedule->canConfirmAttendance())->toBeFalse();
    expect($missedSchedule->isMissed())->toBeTrue();
    expect($missedSchedule->canSubmitMissedClarification())->toBeTrue();

    // Email/WA token page shows missed warning and disallows confirming "confirmed"
    $this->get(route('interview.confirm.show', ['token' => $missedSchedule->confirmation_token]))
        ->assertOk()
        ->assertSee('Jadwal Wawancara Telah Terlewat')
        ->assertSee('Klarifikasi & Minta Jadwal Ulang');

    $this->post(route('interview.confirm.submit', ['token' => $missedSchedule->confirmation_token]), [
        'decision' => 'confirmed',
    ])->assertSessionHasErrors('decision');

    expect($missedSchedule->fresh()->confirmation_status)->toBe('pending');

    // Portal Riwayat displays missed banner & clarification actions, blocks confirmInterviewAttendance
    $this->actingAs($fx['applicantUser']);
    Livewire::test(Riwayat::class)
        ->assertSee('Jadwal Wawancara Terlewat')
        ->assertSee('Kirim Klarifikasi / Reschedule')
        ->assertSee('Klarifikasi via WA HRD')
        ->call('confirmInterviewAttendance', $missedSchedule->id);

    expect($missedSchedule->fresh()->confirmation_status)->toBe('pending');

    // Portal Riwayat clarification submission succeeds and writes audit history + direct WA link
    Livewire::test(Riwayat::class)
        ->call('submitInterviewResponseDirect', $missedSchedule->id, 'reschedule_requested', 'Maaf baru membuka portal hari ini, mohon jadwal ulang.')
        ->assertHasNoErrors();

    $missedSchedule->refresh();
    expect($missedSchedule->confirmation_status)->toBe('reschedule_requested');
    expect($missedSchedule->confirmation_channel)->toBe('portal');
    expect($missedSchedule->confirmation_notes)->toBe('Maaf baru membuka portal hari ini, mohon jadwal ulang.');

    $history = $fx['application']->statusHistories()->latest('id')->first();
    expect($history)->not->toBeNull();
    expect($history->notes)->toContain('KLARIFIKASI JADWAL TERLEWAT');

    // WA HRD link encodes missed clarification text
    $waRes = $this->get(route('interview.wa_hrd', ['token' => $missedSchedule->confirmation_token]));
    $waRes->assertRedirect();
    expect(urldecode($waRes->headers->get('Location')))->toContain('KLARIFIKASI TERLEWAT');
});
