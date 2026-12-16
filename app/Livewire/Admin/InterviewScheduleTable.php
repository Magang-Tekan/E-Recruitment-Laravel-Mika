<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Mail\InterviewInvitationMail;
use App\Models\InterviewSchedule;
use App\Models\JobApplication;
use App\Models\Company;
use App\Models\Job;
use App\Models\MessageTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Livewire\Traits\WithTableSkeleton;

class InterviewScheduleTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';
    public $statusFilter = '';
    public $confirmationFilter = '';
    public $timeFilter = 'all'; // all, today, upcoming, past
    public $typeFilter = 'all'; // all, online, offline
    public $companyFilter = '';
    public $jobFilter = '';
    public $interviewerFilter = '';
    public $perPage = 10;

    public $sortField = 'interview_date';
    public $sortDirection = 'asc';

    public const REMINDER_COOLDOWN_MINUTES = 5;

    public bool $showHrdWaModal = false;
    public string $hrdWhatsappNumber = '';

    public bool $showReminderModal = false;
    public ?int $reminderScheduleId = null;
    public string $reminderCandidateName = '';
    public string $reminderCandidateEmail = '';
    public string $reminderCandidatePhone = '';
    public string $reminderConfirmationStatus = 'pending';
    public string $reminderLastEmailSentAt = '';
    public string $reminderLastWaSentAt = '';
    public string $reminderWaUrl = '';
    public bool $reminderInCooldown = false;
    public int $reminderCooldownRemainingMinutes = 0;
    public string $reminderChannel = 'both';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingConfirmationFilter()
    {
        $this->resetPage();
    }

    public function updatingTimeFilter()
    {
        $this->resetPage();
    }

    public function updatingTypeFilter()
    {
        $this->resetPage();
    }

    public function updatingCompanyFilter()
    {
        $this->jobFilter = '';
        $this->resetPage();
    }

    public function updatingJobFilter()
    {
        $this->resetPage();
    }

    public function updatingInterviewerFilter()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->companyFilter = '';
        $this->jobFilter = '';
        $this->statusFilter = '';
        $this->confirmationFilter = '';
        $this->timeFilter = 'all';
        $this->typeFilter = 'all';
        $this->interviewerFilter = '';
        $this->sortField = 'interview_date';
        $this->sortDirection = 'asc';
        $this->resetPage();
    }

    private function isCurrentUserAdmin(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin'])));
    }

    public function openHrdWaModal(): void
    {
        if (! $this->isCurrentUserAdmin()) {
            return;
        }

        $this->hrdWhatsappNumber = app(WhatsAppService::class)->getHrdWhatsappNumber();
        $this->resetValidation('hrdWhatsappNumber');
        $this->showHrdWaModal = true;
    }

    public function closeHrdWaModal(): void
    {
        $this->showHrdWaModal = false;
        $this->resetValidation('hrdWhatsappNumber');
    }

    public function saveHrdWhatsappNumberValue(string $number): bool
    {
        $this->hrdWhatsappNumber = $number;

        return $this->saveHrdWhatsappNumber();
    }

    public function saveHrdWhatsappNumber(): bool
    {
        if (! $this->isCurrentUserAdmin()) {
            return false;
        }

        $this->validate([
            'hrdWhatsappNumber' => 'required|string|min:9|max:20',
        ], [
            'hrdWhatsappNumber.required' => 'Nomor WhatsApp HRD wajib diisi.',
            'hrdWhatsappNumber.min'      => 'Nomor WhatsApp HRD minimal 9 digit.',
        ]);

        $normalized = app(WhatsAppService::class)->normalizePhone($this->hrdWhatsappNumber);
        if (empty($normalized) || strlen($normalized) < 10) {
            $this->addError('hrdWhatsappNumber', 'Format nomor WhatsApp tidak valid (contoh: 6281770555554 atau 081770555554).');
            return false;
        }

        Setting::set(
            'hrd_whatsapp_number',
            $normalized,
            'Nomor WhatsApp HRD tujuan konfirmasi kehadiran wawancara oleh pelamar'
        );

        $this->hrdWhatsappNumber = $normalized;
        $this->showHrdWaModal = false;
        session()->flash('update', "Nomor WhatsApp HRD berhasil diperbarui menjadi +{$normalized}.");

        return true;
    }

    public function markWhatsappSent(int $scheduleId): void
    {
        if (! $this->isCurrentUserAdmin()) {
            return;
        }

        $schedule = InterviewSchedule::find($scheduleId);
        if (! $schedule) {
            return;
        }

        $schedule->update(['whatsapp_invitation_sent_at' => now()]);
        session()->flash('update', 'Status pengiriman undangan WhatsApp berhasil dicatat.');
    }

    public function toggleWhatsappSent(int $scheduleId): void
    {
        if (! $this->isCurrentUserAdmin()) {
            return;
        }

        $schedule = InterviewSchedule::find($scheduleId);
        if (! $schedule) {
            return;
        }

        $schedule->update([
            'whatsapp_invitation_sent_at' => $schedule->whatsapp_invitation_sent_at ? null : now(),
        ]);
    }

    private function computeEmailCooldownRemainingMinutes(InterviewSchedule $schedule): int
    {
        $lastSent = $schedule->reminder_sent_at ?? $schedule->email_invitation_sent_at;
        if (! $lastSent) {
            return 0;
        }

        $cooldownEnds = $lastSent->copy()->addMinutes(self::REMINDER_COOLDOWN_MINUTES);
        if ($cooldownEnds->isPast()) {
            return 0;
        }

        return max(1, (int) ceil(now()->diffInSeconds($cooldownEnds) / 60));
    }

    public function openReminderModal(int $scheduleId): void
    {
        if (! $this->isCurrentUserAdmin()) {
            return;
        }

        $schedule = InterviewSchedule::with([
            'jobApplication.job.company',
            'jobApplication.applicantProfile.user',
            'user',
        ])->find($scheduleId);

        if (! $schedule) {
            return;
        }

        $schedule->ensureConfirmationToken();
        $waService = app(WhatsAppService::class);
        $phone = $schedule->jobApplication?->applicantProfile?->phone;
        $waUrl = '';
        if (! empty($phone)) {
            $msg = $waService->buildInterviewInvitationMessage($schedule, isReminder: true);
            $waUrl = (string) ($waService->buildManualWaUrl($phone, $msg) ?? '');
        }

        $remaining = $this->computeEmailCooldownRemainingMinutes($schedule);

        $this->reminderScheduleId = $schedule->id;
        $this->reminderCandidateName = $schedule->jobApplication?->applicantProfile?->full_name ?? 'Kandidat';
        $this->reminderCandidateEmail = $schedule->jobApplication?->applicantProfile?->user?->email ?? '';
        $this->reminderCandidatePhone = $phone ?? '';
        $this->reminderConfirmationStatus = $schedule->confirmation_status ?? 'pending';
        $this->reminderLastEmailSentAt = $schedule->email_invitation_sent_at
            ? $schedule->email_invitation_sent_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
            : 'Belum pernah dikirim';
        $this->reminderLastWaSentAt = $schedule->whatsapp_invitation_sent_at
            ? $schedule->whatsapp_invitation_sent_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
            : 'Belum dikirim / belum dicentang';
        $this->reminderWaUrl = $waUrl;
        $this->reminderCooldownRemainingMinutes = $remaining;
        $this->reminderInCooldown = $remaining > 0;
        $this->reminderChannel = ($this->reminderInCooldown && ! empty($waUrl))
            ? 'whatsapp'
            : (! empty($this->reminderCandidateEmail) ? ($waUrl ? 'both' : 'email') : 'whatsapp');
        $this->resetValidation('reminderChannel');
        $this->showReminderModal = true;
    }

    public function closeReminderModal(): void
    {
        $this->showReminderModal = false;
        $this->reminderScheduleId = null;
        $this->resetValidation('reminderChannel');
    }

    public function confirmSendReminder(): void
    {
        if (! $this->isCurrentUserAdmin() || ! $this->reminderScheduleId) {
            return;
        }

        $this->validate([
            'reminderChannel' => 'required|in:email,whatsapp,both',
        ]);

        $this->resendConfirmation($this->reminderScheduleId, $this->reminderChannel);
    }

    public function resendConfirmation(int $scheduleId, string $channel = 'both'): void
    {
        if (! $this->isCurrentUserAdmin()) {
            return;
        }

        if (! in_array($channel, ['email', 'whatsapp', 'both'], true)) {
            $channel = 'both';
        }

        $schedule = InterviewSchedule::with([
            'jobApplication.job.company',
            'jobApplication.job.department',
            'jobApplication.applicantProfile.user',
            'user',
        ])->find($scheduleId);

        if (! $schedule) {
            return;
        }

        $wantsEmail = in_array($channel, ['email', 'both'], true);
        $wantsWa = in_array($channel, ['whatsapp', 'both'], true);

        if ($wantsEmail) {
            $remaining = $this->computeEmailCooldownRemainingMinutes($schedule);
            if ($remaining > 0) {
                $this->reminderCooldownRemainingMinutes = $remaining;
                $this->reminderInCooldown = true;
                $msg = "Pengingat email baru saja dikirim. Silakan tunggu {$remaining} menit lagi sebelum mengirim ulang email.";
                if ($this->showReminderModal) {
                    $this->addError('reminderChannel', $msg);
                } else {
                    session()->flash('error', $msg);
                }
                return;
            }
        }

        $schedule->ensureConfirmationToken();
        $name = $schedule->jobApplication?->applicantProfile?->full_name ?? 'kandidat';

        $emailSent = false;
        $email = $schedule->jobApplication?->applicantProfile?->user?->email;
        if ($wantsEmail && $email) {
            try {
                Mail::to($email)->send(new InterviewInvitationMail($schedule, isReminder: true));
                $schedule->update([
                    'email_invitation_sent_at' => now(),
                    'reminder_sent_at'         => now(),
                ]);
                $emailSent = true;
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim ulang email konfirmasi wawancara: ' . $e->getMessage());
            }
        }

        $waResult = null;
        if ($wantsWa) {
            $waResult = app(WhatsAppService::class)->sendInterviewNotification($schedule, isReminder: true);
            if ($waResult['sent']) {
                $schedule->update([
                    'whatsapp_invitation_sent_at' => now(),
                    'reminder_sent_at'            => now(),
                ]);
            }
        }

        $this->showReminderModal = false;
        $this->reminderScheduleId = null;

        if ($wantsWa && $waResult && $waResult['sent']) {
            session()->flash('update', $emailSent
                ? "Pengingat konfirmasi kehadiran untuk {$name} telah dikirim ke Email & WhatsApp."
                : "Pengingat WhatsApp otomatis untuk {$name} telah dikirim.");
            return;
        }

        if ($wantsWa && $waResult && ! empty($waResult['wa_url'])) {
            $this->dispatch('open-wa-fallback', url: $waResult['wa_url'], scheduleId: $schedule->id);
            session()->flash('wa_fallback_url', $waResult['wa_url']);
            session()->flash('wa_schedule_id', $schedule->id);
            session()->flash('wa_candidate_name', $name);
            session()->flash('update', $emailSent
                ? "Pengingat Email dikirim ke {$name}. Klik tombol Kirim WhatsApp untuk melanjutkan via WhatsApp."
                : "Tautan pengingat WhatsApp untuk {$name} siap dikirim.");
            return;
        }

        if ($emailSent) {
            session()->flash('update', $wantsWa
                ? "Pengingat Email dikirim ke {$name} (nomor WhatsApp kandidat belum tersedia)."
                : "Pengingat Email konfirmasi untuk {$name} berhasil dikirim.");
            return;
        }

        session()->flash('error', 'Email maupun nomor WhatsApp kandidat belum tersedia atau gagal dikirim.');
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function render()
    {
        $now = Carbon::now();
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();

        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        $isDesignatedRecruiter = $user && ((bool) $user->is_recruiter && !$isAdmin && $user->role_id != 2);
        $userPosId = $user?->employeeProfile?->position_id;

        $jobScopeCallback = function ($jq) use ($user, $userPosId) {
            $jq->where('reviewer_id', $user->id);
            if ($userPosId) {
                $jq->orWhere('position_id', $userPosId);
            }
        };

        $baseStatsQuery = InterviewSchedule::query();
        if ($isDesignatedRecruiter && $user) {
            $baseStatsQuery->whereHas('jobApplication.job', $jobScopeCallback);
        }

        // Calculate Stats in 2 aggregate queries (instead of 11 separate queries)
        $scheduleAgg = (clone $baseStatsQuery)->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN interview_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as today,
            SUM(CASE WHEN interview_date > ? AND status = 'Scheduled' THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN (meeting_link IS NOT NULL AND meeting_link != '') OR LOWER(COALESCE(location, '')) LIKE '%online%' THEN 1 ELSE 0 END) as online_count,
            SUM(CASE WHEN (meeting_link IS NULL OR meeting_link = '') AND LOWER(COALESCE(location, '')) NOT LIKE '%online%' THEN 1 ELSE 0 END) as offline_count,
            SUM(CASE WHEN confirmation_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
            SUM(CASE WHEN status IN ('Scheduled', 'Rescheduled') AND (confirmation_status = 'pending' OR confirmation_status IS NULL) THEN 1 ELSE 0 END) as pending_confirmation,
            SUM(CASE WHEN confirmation_status IN ('declined', 'reschedule_requested') THEN 1 ELSE 0 END) as reschedule_or_declined
        ", [$todayStart, $todayEnd, $now])->first();

        $decisionAgg = (clone $baseStatsQuery)
            ->join('job_applications', 'interview_schedule.job_applications_id', '=', 'job_applications.id')
            ->selectRaw("
                SUM(CASE WHEN LOWER(job_applications.status) = 'accepted' THEN 1 ELSE 0 END) as accepted,
                SUM(CASE WHEN LOWER(job_applications.status) = 'rejected' THEN 1 ELSE 0 END) as rejected
            ")
            ->first();

        $stats = [
            'total'                  => (int) ($scheduleAgg->total ?? 0),
            'today'                  => (int) ($scheduleAgg->today ?? 0),
            'upcoming'               => (int) ($scheduleAgg->upcoming ?? 0),
            'completed'              => (int) ($scheduleAgg->completed ?? 0),
            'accepted'               => (int) ($decisionAgg->accepted ?? 0),
            'rejected'               => (int) ($decisionAgg->rejected ?? 0),
            'online'                 => (int) ($scheduleAgg->online_count ?? 0),
            'offline'                => (int) ($scheduleAgg->offline_count ?? 0),
            'confirmed'              => (int) ($scheduleAgg->confirmed ?? 0),
            'pending_confirmation'   => (int) ($scheduleAgg->pending_confirmation ?? 0),
            'reschedule_or_declined' => (int) ($scheduleAgg->reschedule_or_declined ?? 0),
        ];

        // Base Query
        $query = InterviewSchedule::with([
            'jobApplication.applicantProfile.user',
            'jobApplication.job.company',
            'jobApplication.job.department',
            'jobApplication.interviewRecruiter',
            'jobApplication.interviewAdmin',
            'user.employeeProfile', // interviewer profile & photo
        ]);

        if ($isDesignatedRecruiter && $user) {
            $query->whereHas('jobApplication.job', $jobScopeCallback);
        }

        // Search Filter
        if (!empty($this->search)) {
            $search = strtolower(trim($this->search));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(location) LIKE ?', ['%' . $search . '%'])
                  ->orWhereRaw('LOWER(meeting_link) LIKE ?', ['%' . $search . '%'])
                  ->orWhereRaw('LOWER(status) LIKE ?', ['%' . $search . '%'])
                  ->orWhereHas('jobApplication', function ($jq) use ($search) {
                      $jq->whereRaw('LOWER(status) LIKE ?', ['%' . $search . '%']);
                  })
                  ->orWhereHas('jobApplication.applicantProfile', function ($apq) use ($search) {
                      $apq->whereRaw('LOWER(full_name) LIKE ?', ['%' . $search . '%'])
                          ->orWhereRaw('LOWER(city) LIKE ?', ['%' . $search . '%'])
                          ->orWhereHas('user', function ($uq) use ($search) {
                              $uq->whereRaw('LOWER(email) LIKE ?', ['%' . $search . '%']);
                          });
                  })
                  ->orWhereHas('jobApplication.job', function ($jq) use ($search) {
                      $jq->whereRaw('LOWER(title) LIKE ?', ['%' . $search . '%'])
                        ->orWhereHas('company', function ($cq) use ($search) {
                            $cq->whereRaw('LOWER(name) LIKE ?', ['%' . $search . '%']);
                        });
                  })
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->whereRaw('LOWER(name) LIKE ?', ['%' . $search . '%'])
                        ->orWhereRaw('LOWER(email) LIKE ?', ['%' . $search . '%']);
                  });
            });
        }

        // Status Filter (Support both schedule status and application decision status)
        if (!empty($this->statusFilter)) {
            if (in_array(strtolower($this->statusFilter), ['accepted', 'rejected'])) {
                $query->whereHas('jobApplication', function ($q) {
                    $q->whereRaw('LOWER(status) = ?', [strtolower($this->statusFilter)]);
                });
            } else {
                $query->where('status', $this->statusFilter);
            }
        }

        // Confirmation Status Filter
        if (! empty($this->confirmationFilter)) {
            if ($this->confirmationFilter === 'pending') {
                $query->where(function ($q) {
                    $q->where('confirmation_status', 'pending')
                      ->orWhereNull('confirmation_status');
                });
            } else {
                $query->where('confirmation_status', $this->confirmationFilter);
            }
        }

        // Time Filter
        if ($this->timeFilter === 'today') {
            $query->whereBetween('interview_date', [$todayStart, $todayEnd]);
        } elseif ($this->timeFilter === 'upcoming') {
            $query->where('interview_date', '>=', $now);
        } elseif ($this->timeFilter === 'past') {
            $query->where('interview_date', '<', $now);
        }

        // Type Filter (Online / Offline)
        if ($this->typeFilter === 'online') {
            $query->where(function ($q) {
                $q->whereNotNull('meeting_link')
                  ->where('meeting_link', '!=', '')
                  ->orWhereRaw('LOWER(location) LIKE ?', ['%online%']);
            });
        } elseif ($this->typeFilter === 'offline') {
            $query->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('meeting_link')
                        ->orWhere('meeting_link', '=', '');
                })->whereRaw('LOWER(location) NOT LIKE ?', ['%online%']);
            });
        }

        // Company Filter
        if (!empty($this->companyFilter)) {
            $query->whereHas('jobApplication.job', function ($jq) {
                $jq->where('company_id', $this->companyFilter);
            });
        }

        // Job Filter
        if (!empty($this->jobFilter)) {
            $query->whereHas('jobApplication', function ($jaq) {
                $jaq->where('job_id', $this->jobFilter);
            });
        }

        // Interviewer Filter
        if (!empty($this->interviewerFilter)) {
            $query->where('users_id', $this->interviewerFilter);
        }

        // Sorting: Jadwal mendatang (upcoming) paling atas secara default
        if ($this->sortField === 'interview_date') {
            if ($this->sortDirection === 'asc') {
                // Mendatang paling atas (diurutkan dari waktu terdekat), lalu jadwal yang sudah lewat (terbaru dulu)
                $schedules = $query->orderByRaw('CASE WHEN interview_date >= ? THEN 0 ELSE 1 END ASC', [$now])
                                   ->orderByRaw('CASE WHEN interview_date >= ? THEN interview_date END ASC', [$now])
                                   ->orderBy('interview_date', 'desc')
                                   ->paginate($this->perPage);
            } else {
                $schedules = $query->orderBy('interview_date', 'desc')->paginate($this->perPage);
            }
        } else {
            $schedules = $query->orderBy($this->sortField, $this->sortDirection)->paginate($this->perPage);
        }

        // Data for Modal Form Selection (Hanya dibutuhkan oleh Admin)
        $activeApplications = collect();
        if ($isAdmin) {
            $activeApplicationsQuery = JobApplication::with(['applicantProfile.user', 'job.company'])
                ->whereIn(DB::raw('LOWER(status)'), ['interview', 'shortlisted'])
                ->whereDoesntHave('interviewSchedules', function ($q) {
                    $q->whereNotIn('status', ['Cancelled']);
                });

            $activeApplications = $activeApplicationsQuery
                ->orderBy('id', 'desc')
                ->get()
                ->map(function ($app) {
                    $photo = $app->applicantProfile?->photo ?? $app->applicantProfile?->user?->avatar ?? null;
                    $photoUrl = null;
                    if ($photo) {
                        $photoUrl = str_starts_with($photo, 'http') ? $photo : asset('storage/' . $photo);
                    }
                    return [
                        'id'        => $app->id,
                        'name'      => $app->applicantProfile->full_name ?? ('Pelamar #' . $app->id),
                        'email'     => $app->applicantProfile->user->email ?? '',
                        'phone'     => $app->applicantProfile->phone ?? '',
                        'job_title' => $app->job->title ?? 'Posisi',
                        'company'   => $app->job->company->name ?? '',
                        'status'    => $app->status,
                        'photo'     => $photoUrl,
                    ];
                });
        }

        $interviewers = User::where(function ($q) {
            $q->whereHas('role', function ($rq) {
                $rq->whereIn(DB::raw('LOWER(name)'), ['admin', 'recruiter', 'superadmin']);
            })
            ->orWhereIn('role_id', [1, 2])
            ->orWhere('is_recruiter', true);
        })
        ->orderBy('name', 'asc')
        ->get();

        $companiesQuery = Company::orderBy('name', 'asc');
        if ($isDesignatedRecruiter && $user) {
            $companiesQuery->whereHas('jobs', $jobScopeCallback);
        }
        $companies = $companiesQuery->get();

        $jobsQuery = Job::with('company')->orderBy('title', 'asc');
        if ($isDesignatedRecruiter && $user) {
            $jobsQuery->where($jobScopeCallback);
        }
        if (!empty($this->companyFilter)) {
            $jobsQuery->where('company_id', $this->companyFilter);
        }
        $jobs = $jobsQuery->get();

        $waService = app(WhatsAppService::class);

        return view('livewire.admin.interview-schedule.table', [
            'schedules'             => $schedules,
            'stats'                 => $stats,
            'activeApplications'    => $activeApplications,
            'interviewers'          => $interviewers,
            'companies'             => $companies,
            'jobs'                  => $jobs,
            'isDesignatedRecruiter' => $isDesignatedRecruiter,
            'assignedJobsCount'     => ($isDesignatedRecruiter && $user) ? Job::where($jobScopeCallback)->count() : 0,
            'isAdmin'               => $isAdmin,
            'isRecruiter'           => !$isAdmin,
            'isWaGatewayConfigured' => $waService->isGatewayConfigured(),
            'hrdWaNumber'           => $waService->getHrdWhatsappNumber(),
            'messageTemplates'      => $isAdmin ? MessageTemplate::groupedActiveTemplates() : [],
        ]);
    }
}
