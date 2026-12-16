<?php

use App\Livewire\Admin\ApplicantTable;
use App\Livewire\Admin\InterviewScheduleTable;
use App\Livewire\Admin\MessageTemplateTable;
use App\Models\MessageTemplate;
use App\Models\User;
use Livewire\Livewire;

test('migration seeds 3 default templates for each application status', function () {
    foreach (array_keys(MessageTemplate::STATUS_LABELS) as $status) {
        expect(MessageTemplate::where('status', $status)->where('is_active', true)->count())
            ->toBeGreaterThanOrEqual(3);
    }

    $grouped = MessageTemplate::groupedActiveTemplates();
    expect($grouped)->toHaveKeys(['Reviewed', 'Shortlisted', 'Interview', 'Accepted', 'Rejected']);
    expect(count($grouped['Accepted']))->toBe(3);
    expect(count($grouped['Rejected']))->toBe(3);
});

test('admin can manage message templates crud and non-admin is blocked', function () {
    $admin = User::factory()->create(['role_id' => 1]);
    $applicant = User::factory()->create(['role_id' => 3]);

    $this->actingAs($applicant)
        ->get(route('admin.message_template'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.message_template'))
        ->assertOk();

    // Create a 4th template for Accepted
    Livewire::test(MessageTemplateTable::class)
        ->call('saveTemplate', null, 'Accepted', 'Khusus Magang', 'Selamat bergabung magang posisi {job}!', 4, true)
        ->assertHasNoErrors();

    $created = MessageTemplate::where('title', 'Khusus Magang')->first();
    expect($created)->not->toBeNull();
    expect($created->status)->toBe('Accepted');

    // Edit template
    Livewire::test(MessageTemplateTable::class)
        ->call('saveTemplate', $created->id, 'Accepted', 'Khusus Magang Updated', 'Selamat bergabung {name}!', 5, true)
        ->assertHasNoErrors();
    expect($created->fresh()->title)->toBe('Khusus Magang Updated');

    // Explicitly set inactive (idempotent even if called twice) and check render stays Nonaktif
    Livewire::test(MessageTemplateTable::class)
        ->call('setTemplateActive', $created->id, false)
        ->call('setTemplateActive', $created->id, false)
        ->assertSee('Nonaktif');
    expect($created->fresh()->is_active)->toBeFalse();
    $activeIds = collect(MessageTemplate::groupedActiveTemplates()['Accepted'])->pluck('id')->all();
    expect($activeIds)->not->toContain($created->id);

    // Delete template
    Livewire::test(MessageTemplateTable::class)
        ->call('deleteTemplate', $created->id);
    expect(MessageTemplate::find($created->id))->toBeNull();
});

test('applicant table and interview schedule table render dynamic master templates', function () {
    $admin = User::factory()->create(['role_id' => 1]);
    $this->actingAs($admin);

    Livewire::test(ApplicantTable::class)
        ->assertSee('Standar (Batas Waktu Tes)', false)
        ->assertSee('Sambutan Hangat', false)
        ->assertSee('Kelola Master Template');

    Livewire::test(InterviewScheduleTable::class)
        ->assertSee('Standar Penerimaan', false)
        ->assertSee('Sopan', false);
});
