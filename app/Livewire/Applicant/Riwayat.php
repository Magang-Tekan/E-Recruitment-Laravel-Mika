<?php

namespace App\Livewire\Applicant;

use App\Models\InterviewSchedule;
use App\Models\JobApplication;
use App\Services\TestSequenceService;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class Riwayat extends Component
{
    public $search = '';
    public $statusFilter = 'all';
    public $selectedApplicationId = null;
    public $showDetailModal = false;
    public $showWithdrawModal = false;
    public $withdrawId = null;
    public $withdrawJobTitle = '';
    public $withdrawReason = '';
    public $showReopenModal = false;
    public $reopenApplicationId = null;
    public $reopenJobTitle = '';
    public $reopenReason = '';
    public $showInterviewResponseModal = false;
    public $interviewResponseScheduleId = null;
    public $interviewResponseDecision = 'reschedule_requested';
    public $interviewResponseNotes = '';
    public $interviewResponseJobTitle = '';

    #[On('application-updated')]
    public function refreshList()
    {
        // Refresh component
    }

    public function mount(): void
    {
        $user = Auth::user();
        if ($user && $user->applicantProfile) {
            JobApplication::syncExpiredTestFailures(profileId: $user->applicantProfile->id);
        }
    }

    public function openWithdrawModal($id)
    {
        $user = Auth::user();
        if (!$user || !$user->applicantProfile) return;

        $application = JobApplication::with('job')
            ->where('profile_id', $user->applicantProfile->id)
            ->find($id);

        if ($application) {
            $this->withdrawId = $application->id;
            $this->withdrawJobTitle = $application->job?->title ?? '';
            $this->withdrawReason = '';
            $this->showWithdrawModal = true;
        }
    }

    public function closeWithdrawModal()
    {
        $this->showWithdrawModal = false;
        $this->withdrawId = null;
        $this->withdrawJobTitle = '';
        $this->withdrawReason = '';
    }

    public function confirmWithdraw()
    {
        $user = Auth::user();
        if (!$user || !$user->applicantProfile) return;

        $application = JobApplication::with('job')
            ->where('profile_id', $user->applicantProfile->id)
            ->where('id', $this->withdrawId)
            ->first();

        if (!$application) {
            session()->flash('error', __('Data lamaran tidak ditemukan.'));
            $this->closeWithdrawModal();
            return;
        }

        // Hanya boleh dibatalkan jika masih Submitted / pending / applied
        if (!in_array(strtolower($application->status), ['submitted', 'pending', 'applied'])) {
            session()->flash('error', __('Lamaran ini tidak dapat dibatalkan karena sudah masuk ke tahapan seleksi oleh tim rekrutmen.'));
            $this->closeWithdrawModal();
            return;
        }

        $reason = trim($this->withdrawReason) ?: __('Salah memilih posisi lowongan pekerjaan');

        \Illuminate\Support\Facades\DB::transaction(function () use ($application, $user, $reason) {
            $application->update([
                'status' => 'Withdrawn',
                'notes'  => 'Dibatalkan oleh Pelamar. Alasan: ' . $reason,
            ]);

            \App\Models\ApplicationStatusHistory::create([
                'job_applications_id' => $application->id,
                'status'              => 'Withdrawn',
                'notes'               => 'Lamaran dibatalkan oleh pelamar sendiri. Alasan: ' . $reason,
                'changed_by'          => $user->id,
                'changed_at'          => now(),
            ]);
        });

        session()->flash('withdraw_success', __('Lamaran untuk posisi :title berhasil dibatalkan.', ['title' => $application->job?->title ?? '']));
        $this->closeWithdrawModal();
    }

    public function openReopenModal($id)
    {
        $user = Auth::user();
        if (! $user || ! $user->applicantProfile) {
            return;
        }

        $application = JobApplication::with(['job.tests', 'testAttempts'])
            ->where('profile_id', $user->applicantProfile->id)
            ->find($id);

        if (! $application || ! $application->canRequestTestReopen()) {
            session()->flash('error', __('Pengajuan tes ulang tidak tersedia untuk lamaran ini.'));
            return;
        }

        $this->reopenApplicationId = $application->id;
        $this->reopenJobTitle = $application->job?->title ?? '';
        $this->reopenReason = '';
        $this->resetValidation('reopenReason');
        $this->showReopenModal = true;
    }

    public function closeReopenModal()
    {
        $this->showReopenModal = false;
        $this->reopenApplicationId = null;
        $this->reopenJobTitle = '';
        $this->reopenReason = '';
        $this->resetValidation('reopenReason');
    }

    public function submitTestReopen()
    {
        $user = Auth::user();
        if (! $user || ! $user->applicantProfile) {
            return;
        }

        $this->validate([
            'reopenReason' => 'required|string|min:10|max:500',
        ], [
            'reopenReason.required' => __('Mohon tuliskan alasan pengajuan tes ulang.'),
            'reopenReason.min'      => __('Alasan minimal 10 karakter agar HR/Admin dapat meninjau dengan jelas.'),
            'reopenReason.max'      => __('Alasan maksimal 500 karakter.'),
        ]);

        $application = JobApplication::with(['job.tests', 'testAttempts'])
            ->where('profile_id', $user->applicantProfile->id)
            ->find($this->reopenApplicationId);

        if (! $application || ! $application->canRequestTestReopen()) {
            session()->flash('error', __('Batas pengajuan tes ulang sudah tidak berlaku atau sudah pernah diajukan.'));
            $this->closeReopenModal();
            return;
        }

        $reason = trim($this->reopenReason);

        \Illuminate\Support\Facades\DB::transaction(function () use ($application, $user, $reason) {
            $application->update([
                'test_reopen_status'       => 'pending',
                'test_reopen_reason'       => $reason,
                'test_reopen_requested_at' => now(),
            ]);

            \App\Models\ApplicationStatusHistory::create([
                'job_applications_id' => $application->id,
                'status'              => $application->status,
                'notes'               => 'Pelamar mengajukan pembukaan ulang tes online. Alasan: ' . $reason,
                'changed_by'          => $user->id,
                'changed_at'          => now(),
            ]);
        });

        session()->flash('reopen_success', __('Pengajuan tes ulang untuk posisi :title berhasil dikirim dan menunggu persetujuan HR/Admin.', ['title' => $application->job?->title ?? '']));
        $this->closeReopenModal();
    }

    public function openDetail($id)
    {
        $user = Auth::user();
        if (!$user || !$user->applicantProfile) return;

        $application = JobApplication::with([
            'job.company',
            'job.department',
            'statusHistories.changedBy',
            'interviewSchedules',
            'testAttempts.test'
        ])
        ->where('profile_id', $user->applicantProfile->id)
        ->find($id);

        if ($application) {
            $this->selectedApplicationId = $application->id;
            $this->showDetailModal = true;
        }
    }

    public function closeDetail()
    {
        $this->showDetailModal = false;
        $this->selectedApplicationId = null;
    }

    public function confirmInterviewAttendance(int $scheduleId): void
    {
        $user = Auth::user();
        if (! $user || ! $user->applicantProfile) {
            return;
        }

        $schedule = InterviewSchedule::with('jobApplication.job')
            ->whereHas('jobApplication', function ($q) use ($user) {
                $q->where('profile_id', $user->applicantProfile->id);
            })
            ->find($scheduleId);

        if (! $schedule || ! $schedule->canConfirmAttendance()) {
            session()->flash('error', __('Jadwal wawancara tidak ditemukan atau sudah tidak aktif untuk dikonfirmasi.'));
            return;
        }

        $schedule->recordAttendanceConfirmation(
            decision: 'confirmed',
            channel: 'portal',
            notes: null,
            actorId: $user->id
        );

        $token = $schedule->ensureConfirmationToken();
        $waService = app(WhatsAppService::class);
        session()->flash('interview_wa_hrd_url', route('interview.wa_hrd', [
            'token'    => $token,
            'decision' => 'confirmed',
        ]));
        session()->flash('interview_wa_hrd_direct_url', $waService->buildApplicantReplyToHrdWaUrl(
            $schedule,
            'confirmed'
        ));
        session()->flash('interview_confirm_success', __('Kehadiran wawancara Anda untuk posisi :title berhasil dikonfirmasi.', [
            'title' => $schedule->jobApplication?->job?->title ?? '',
        ]));
    }

    public function openInterviewResponseModal(int $scheduleId, string $decision = 'reschedule_requested'): void
    {
        $user = Auth::user();
        if (! $user || ! $user->applicantProfile) {
            return;
        }

        $schedule = InterviewSchedule::with('jobApplication.job')
            ->whereHas('jobApplication', function ($q) use ($user) {
                $q->where('profile_id', $user->applicantProfile->id);
            })
            ->find($scheduleId);

        if (! $schedule || (! $schedule->canConfirmAttendance() && ! $schedule->canSubmitMissedClarification())) {
            session()->flash('error', __('Jadwal wawancara tidak ditemukan atau sudah tidak aktif untuk dikonfirmasi.'));
            return;
        }

        $this->interviewResponseScheduleId = $schedule->id;
        $this->interviewResponseDecision = in_array($decision, ['reschedule_requested', 'declined'], true) ? $decision : 'reschedule_requested';
        $this->interviewResponseNotes = '';
        $this->interviewResponseJobTitle = $schedule->jobApplication?->job?->title ?? '';
        $this->resetValidation(['interviewResponseDecision', 'interviewResponseNotes']);
        $this->showInterviewResponseModal = true;
    }

    public function closeInterviewResponseModal(): void
    {
        $this->showInterviewResponseModal = false;
        $this->interviewResponseScheduleId = null;
        $this->interviewResponseDecision = 'reschedule_requested';
        $this->interviewResponseNotes = '';
        $this->interviewResponseJobTitle = '';
        $this->resetValidation(['interviewResponseDecision', 'interviewResponseNotes']);
    }

    public function submitInterviewResponse(): void
    {
        if ($this->persistInterviewResponse(
            $this->interviewResponseScheduleId,
            (string) $this->interviewResponseDecision,
            (string) $this->interviewResponseNotes
        )) {
            $this->closeInterviewResponseModal();
        }
    }

    public function submitInterviewResponseDirect(int $scheduleId, string $decision, string $notes): bool
    {
        $this->interviewResponseScheduleId = $scheduleId;
        $this->interviewResponseDecision = $decision;
        $this->interviewResponseNotes = $notes;

        if ($this->persistInterviewResponse($scheduleId, $decision, $notes)) {
            $this->closeInterviewResponseModal();
            return true;
        }

        return false;
    }

    protected function persistInterviewResponse(?int $scheduleId, string $decision, string $notes): bool
    {
        $user = Auth::user();
        if (! $user || ! $user->applicantProfile) {
            return false;
        }

        $this->interviewResponseDecision = $decision;
        $this->interviewResponseNotes = $notes;

        $this->validate([
            'interviewResponseDecision' => 'required|in:reschedule_requested,declined',
            'interviewResponseNotes'    => 'required|string|min:5|max:500',
        ], [
            'interviewResponseNotes.required' => __('Mohon tuliskan alasan atau usulan waktu pengganti.'),
            'interviewResponseNotes.min'      => __('Keterangan minimal 5 karakter.'),
        ]);

        $schedule = InterviewSchedule::with('jobApplication.job')
            ->whereHas('jobApplication', function ($q) use ($user) {
                $q->where('profile_id', $user->applicantProfile->id);
            })
            ->find($scheduleId);

        if (! $schedule || (! $schedule->canConfirmAttendance() && ! $schedule->canSubmitMissedClarification())) {
            session()->flash('error', __('Jadwal wawancara sudah tidak aktif atau tidak ditemukan.'));
            $this->closeInterviewResponseModal();
            return false;
        }

        $trimmedNotes = trim($notes);
        $wasMissed = $schedule->isMissed();

        $schedule->recordAttendanceConfirmation(
            decision: $decision,
            channel: 'portal',
            notes: $trimmedNotes,
            actorId: $user->id
        );

        $token = $schedule->ensureConfirmationToken();
        $waService = app(WhatsAppService::class);
        session()->flash('interview_wa_hrd_url', route('interview.wa_hrd', [
            'token'    => $token,
            'decision' => $decision,
            'notes'    => $trimmedNotes,
        ]));
        session()->flash('interview_wa_hrd_direct_url', $waService->buildApplicantReplyToHrdWaUrl(
            $schedule,
            $decision,
            $trimmedNotes
        ));
        session()->flash('interview_confirm_success', $wasMissed
            ? __('Klarifikasi jadwal wawancara terlewat untuk posisi :title berhasil dikirim ke tim HR.', ['title' => $schedule->jobApplication?->job?->title ?? ''])
            : __('Tanggapan konfirmasi wawancara Anda berhasil dikirim ke tim HR.'));

        return true;
    }

    public function render()
    {
        $user = Auth::user();
        $applicantProfile = $user ? $user->applicantProfile : null;

        $stats = [
            'total' => 0,
            'process' => 0,
            'accepted' => 0,
            'rejected' => 0,
        ];

        $applications = collect();
        $selectedApplication = null;

        if ($applicantProfile) {
            $statsRow = JobApplication::where('profile_id', $applicantProfile->id)
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ('Submitted', 'Reviewed', 'Shortlisted', 'Interview', 'applied', 'pending', 'screening') THEN 1 ELSE 0 END) as process_count,
                    SUM(CASE WHEN status IN ('Accepted', 'accepted') THEN 1 ELSE 0 END) as accepted_count,
                    SUM(CASE WHEN status IN ('Rejected', 'rejected', 'Withdrawn', 'withdrawn', 'dibatalkan') THEN 1 ELSE 0 END) as rejected_count
                ")
                ->first();

            $stats['total'] = (int) ($statsRow->total ?? 0);
            $stats['process'] = (int) ($statsRow->process_count ?? 0);
            $stats['accepted'] = (int) ($statsRow->accepted_count ?? 0);
            $stats['rejected'] = (int) ($statsRow->rejected_count ?? 0);

            $query = JobApplication::with([
                'job.company', 
                'job.department', 
                'job.tests',
                'testAttempts.test',
                'statusHistories', 
                'interviewSchedules.user'
            ])->where('profile_id', $applicantProfile->id);

            if (!empty($this->search)) {
                $search = '%' . $this->search . '%';
                $query->whereHas('job', function ($q) use ($search) {
                    $q->where('title', 'like', $search)
                        ->orWhereHas('company', function ($c) use ($search) {
                            $c->where('name', 'like', $search);
                        })
                        ->orWhereHas('department', function ($d) use ($search) {
                            $d->where('name', 'like', $search);
                        });
                });
            }

            if ($this->statusFilter !== 'all') {
                $statusVal = $this->statusFilter;
                $indoMap = [
                    'diajukan'     => 'Submitted',
                    'lolos berkas' => 'Reviewed',
                    'lolos_berkas' => 'Reviewed',
                    'lolos ujian'  => 'Shortlisted',
                    'lolos_ujian'  => 'Shortlisted',
                    'wawancara'    => 'Interview',
                    'diterima'     => 'Accepted',
                    'ditolak'      => 'Rejected',
                    'dibatalkan'   => 'Withdrawn',
                    'withdrawn'    => 'Withdrawn',
                ];
                if (isset($indoMap[strtolower($statusVal)])) {
                    $statusVal = $indoMap[strtolower($statusVal)];
                }
                if ($statusVal === 'process') {
                    $query->whereIn('status', ['Submitted', 'Reviewed', 'Shortlisted', 'Interview', 'applied', 'pending', 'screening']);
                } else {
                    $query->whereRaw('LOWER(status) = ?', [strtolower($statusVal)]);
                }
            }

            $applications = $query->orderBy('applied_at', 'desc')->get();

            // Bangun test progress map: application_id => array of test progress
            $testProgressMap = [];
            foreach ($applications as $appItem) {
                if ($appItem->activeJobTests()->count() > 1) {
                    // Hanya hitung jika ada lebih dari 1 test aktif (untuk efisiensi)
                    $testProgressMap[$appItem->id] = TestSequenceService::buildTestProgress($appItem);
                }
            }

            // Ambil jadwal wawancara aktif / mendatang untuk notifikasi pelamar
            $upcomingInterviews = \App\Models\InterviewSchedule::with([
                'jobApplication.job.company',
                'jobApplication.job.department',
                'user'
            ])
            ->whereHas('jobApplication', function ($q) use ($applicantProfile) {
                $q->where('profile_id', $applicantProfile->id);
            })
            ->whereIn('status', ['Scheduled', 'Rescheduled'])
            ->where('interview_date', '>=', now()->subHours(4))
            ->orderBy('interview_date', 'asc')
            ->get();

            // Ambil jadwal wawancara yang sudah terlewat (>4 jam) dan belum diberi klarifikasi oleh pelamar
            $missedInterviews = \App\Models\InterviewSchedule::with([
                'jobApplication.job.company',
                'jobApplication.job.department',
                'user'
            ])
            ->whereHas('jobApplication', function ($q) use ($applicantProfile) {
                $q->where('profile_id', $applicantProfile->id)
                    ->whereNotIn('status', ['Accepted', 'accepted', 'Rejected', 'rejected', 'Withdrawn', 'withdrawn', 'dibatalkan']);
            })
            ->whereIn('status', ['Scheduled', 'Rescheduled'])
            ->where('interview_date', '<', now()->subHours(4))
            ->where(function ($q) {
                $q->whereNull('confirmation_status')
                    ->orWhereIn('confirmation_status', ['pending', 'confirmed']);
            })
            ->orderBy('interview_date', 'desc')
            ->get();

            if ($this->selectedApplicationId) {
                $selectedApplication = JobApplication::with([
                    'job.company',
                    'job.department',
                    'statusHistories.changedBy',
                    'interviewSchedules.user',
                    'testAttempts.test'
                ])
                ->where('profile_id', $applicantProfile->id)
                ->find($this->selectedApplicationId);
            }
        }

        $waService = app(WhatsAppService::class);
        $hrdWaNumber = $waService->getHrdWhatsappNumber();
        if ($applicantProfile && $user) {
            $applicantProfile->setRelation('user', $user);
        }
        $interviewHrdWaUrls = [];
        $interviewDirectWaUrls = [];
        foreach (($upcomingInterviews ?? collect())->merge($missedInterviews ?? collect()) as $upInt) {
            if (isset($interviewHrdWaUrls[$upInt->id])) {
                continue;
            }
            $token = $upInt->ensureConfirmationToken();
            if ($applicantProfile && $upInt->relationLoaded('jobApplication') && $upInt->jobApplication) {
                $upInt->jobApplication->setRelation('applicantProfile', $applicantProfile);
            }
            $interviewHrdWaUrls[$upInt->id] = route('interview.wa_hrd', ['token' => $token]);
            $interviewDirectWaUrls[$upInt->id] = $waService->buildApplicantReplyToHrdWaUrl($upInt, null, null, $hrdWaNumber);
        }
        foreach ($applications as $appItem) {
            if ($applicantProfile) {
                $appItem->setRelation('applicantProfile', $applicantProfile);
            }
            foreach (($appItem->interviewSchedules ?? collect()) as $schedItem) {
                $schedItem->setRelation('jobApplication', $appItem);
                if (! isset($interviewHrdWaUrls[$schedItem->id]) && ($schedItem->canConfirmAttendance() || $schedItem->canSubmitMissedClarification())) {
                    $token = $schedItem->ensureConfirmationToken();
                    $interviewHrdWaUrls[$schedItem->id] = route('interview.wa_hrd', ['token' => $token]);
                    $interviewDirectWaUrls[$schedItem->id] = $waService->buildApplicantReplyToHrdWaUrl($schedItem, null, null, $hrdWaNumber);
                }
            }
        }
        if ($selectedApplication) {
            if ($applicantProfile) {
                $selectedApplication->setRelation('applicantProfile', $applicantProfile);
            }
            foreach (($selectedApplication->interviewSchedules ?? collect()) as $selSched) {
                $selSched->setRelation('jobApplication', $selectedApplication);
                if (! isset($interviewHrdWaUrls[$selSched->id]) && ($selSched->canConfirmAttendance() || $selSched->canSubmitMissedClarification())) {
                    $token = $selSched->ensureConfirmationToken();
                    $interviewHrdWaUrls[$selSched->id] = route('interview.wa_hrd', ['token' => $token]);
                    $interviewDirectWaUrls[$selSched->id] = $waService->buildApplicantReplyToHrdWaUrl($selSched, null, null, $hrdWaNumber);
                }
            }
        }

        return view('livewire.applicant.riwayat', [
            'applications'          => $applications,
            'selectedApplication'   => $selectedApplication,
            'upcomingInterviews'    => $upcomingInterviews ?? collect(),
            'missedInterviews'      => $missedInterviews ?? collect(),
            'stats'                 => $stats,
            'testProgressMap'       => $testProgressMap ?? [],
            'hrdWaNumber'           => $hrdWaNumber,
            'interviewHrdWaUrls'    => $interviewHrdWaUrls,
            'interviewDirectWaUrls' => $interviewDirectWaUrls,
        ]);
    }
}
