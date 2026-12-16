<?php

namespace App\Http\Controllers;

use App\Models\InterviewSchedule;
use App\Models\JobApplication;
use App\Models\ApplicationStatusHistory;
use App\Mail\ApplicationStatusUpdatedMail;
use App\Mail\InterviewInvitationMail;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InterviewScheduleController extends Controller
{
    /**
     * Helper to get redirect route name based on current user role
     */
    private function getRedirectRoute(): string
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        $isRecruiter = request()->is('recruiter/*') || request()->routeIs('recruiter.*') || ($user && ($user->role_id == 2 || strtolower($user->role?->name ?? '') === 'recruiter' || (bool) $user->is_recruiter));
        return (request()->is('recruiter/*') || ($isRecruiter && !$isAdmin)) ? 'recruiter.interview_schedule' : 'admin.interview_schedule';
    }

    /**
     * Store a newly created interview schedule (Create)
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        if (!$isAdmin) {
            abort(403, 'Akses ditolak. Hanya HR/Admin yang memiliki wewenang untuk membuat jadwal wawancara.');
        }

        $request->validate([
            'job_applications_id' => 'required|exists:job_applications,id',
            'users_id'            => 'required|exists:users,id',
            'interview_date'      => 'required|date',
            'interview_type'      => 'required|in:online,offline',
            'location'            => 'required|string|max:255',
            'meeting_link'        => 'nullable|string|max:500',
            'status'              => 'nullable|string|in:Scheduled,Completed,Rescheduled,Cancelled,No Show',
            'notes'               => 'nullable|string|max:1000',
            'send_email'          => 'nullable|in:0,1',
        ]);

        $type = $request->input('interview_type');
        $location = $request->input('location');
        $meetingLink = $request->input('meeting_link');

        // Cegah duplikasi: jika kandidat sudah memiliki jadwal aktif yang belum dibatalkan
        $existingActiveSchedule = InterviewSchedule::where('job_applications_id', $request->job_applications_id)
            ->whereNotIn('status', ['Cancelled'])
            ->first();
        if ($existingActiveSchedule) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kandidat ini sudah memiliki jadwal wawancara aktif. Silakan ubah jadwal yang sudah ada pada tabel.');
        }

        // Jika online dan meeting_link diisi namun lokasi kosong / default
        if ($type === 'online') {
            if (empty($location)) {
                $location = 'Online (Video Conference)';
            }
        } else {
            // Jika offline, kosongkan link meeting
            $meetingLink = null;
        }

        try {
            DB::beginTransaction();

            $schedule = InterviewSchedule::create([
                'job_applications_id' => $request->job_applications_id,
                'users_id'            => $request->users_id,
                'interview_date'      => $request->interview_date,
                'location'            => $location,
                'meeting_link'        => $meetingLink,
                'status'              => $request->input('status', 'Scheduled'),
                'notes'               => $request->notes,
                'confirmation_token'  => Str::random(48),
                'confirmation_status' => 'pending',
            ]);

            // Status lamaran otomatis → Interview
            $application   = JobApplication::find($request->job_applications_id);
            $targetStatus  = 'Interview';

            if ($application) {
                $prevStatus = $application->status;

                // Update status ke Interview jika belum
                if (!in_array($prevStatus, ['Interview', 'Accepted'])) {
                    $application->update([
                        'status' => $targetStatus,
                        'notes'  => $request->notes ?? $application->notes,
                    ]);

                    ApplicationStatusHistory::create([
                        'job_applications_id' => $application->id,
                        'status'              => $targetStatus,
                        'notes'               => 'Dijadwalkan wawancara (' . ucfirst($type) . ') pada ' . \Carbon\Carbon::parse($request->interview_date)->translatedFormat('d M Y H:i') . ' WIB. ' . ($request->notes ? 'Catatan: ' . $request->notes : ''),
                        'changed_by'          => auth()->id() ?? $request->users_id,
                        'changed_at'          => now(),
                    ]);
                }
            }

            DB::commit();

            // Wajib kirim permintaan konfirmasi kehadiran melalui Email & WhatsApp
            $schedule->load(['jobApplication.job.company', 'jobApplication.job.department', 'jobApplication.applicantProfile.user', 'user']);
            $emailSent = false;
            $email = $schedule->jobApplication?->applicantProfile?->user?->email;
            if ($email) {
                try {
                    Mail::to($email)->send(new InterviewInvitationMail($schedule));
                    $schedule->update(['email_invitation_sent_at' => now()]);
                    $emailSent = true;
                } catch (\Throwable $mailEx) {
                    Log::warning('Gagal kirim email undangan & konfirmasi wawancara: ' . $mailEx->getMessage());
                }
            }

            $waService = app(WhatsAppService::class);
            $waResult = $waService->sendInterviewNotification($schedule);
            if ($waResult['sent']) {
                $schedule->update(['whatsapp_invitation_sent_at' => now()]);
            }

            $channelNotes = [];
            if ($emailSent) {
                $channelNotes[] = 'Email konfirmasi telah dikirim.';
            }
            if ($waResult['sent']) {
                $channelNotes[] = 'Undangan WhatsApp otomatis telah dikirim.';
            } elseif (! empty($waResult['wa_url'])) {
                $channelNotes[] = 'Klik tombol Kirim WhatsApp di bawah untuk mengirim pesan konfirmasi ke kandidat.';
            }

            $redirect = redirect()->route($this->getRedirectRoute())
                ->with('create', 'Jadwal wawancara (' . ucfirst($type) . ') berhasil dibuat. ' . implode(' ', $channelNotes));

            if (! $waResult['sent'] && ! empty($waResult['wa_url'])) {
                $redirect->with('wa_fallback_url', $waResult['wa_url'])
                    ->with('wa_schedule_id', $schedule->id)
                    ->with('wa_candidate_name', $schedule->jobApplication?->applicantProfile?->full_name ?? 'Kandidat');
            }

            return $redirect;
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal membuat jadwal wawancara: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified interview schedule (Update)
     */
    public function update(Request $request, string $id)
    {
        $schedule = InterviewSchedule::findOrFail($id);

        $request->validate([
            'users_id'       => 'required|exists:users,id',
            'interview_date' => 'required|date',
            'interview_type' => 'required|in:online,offline',
            'location'       => 'required|string|max:255',
            'meeting_link'   => 'nullable|string|max:500',
            'status'         => 'required|string|in:Scheduled,Completed,Rescheduled,Cancelled,No Show',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $type = $request->input('interview_type');
        $location = $request->input('location');
        $meetingLink = $request->input('meeting_link');

        if ($type === 'offline') {
            $meetingLink = null;
        }

        try {
            DB::beginTransaction();

            $user = auth()->user();
            $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
            $isRecruiter = request()->is('recruiter/*') || request()->routeIs('recruiter.*') || ($user && ($user->role_id == 2 || strtolower($user->role?->name ?? '') === 'recruiter' || (bool) $user->is_recruiter));

            $wasRescheduled = false;
            $waFallbackResult = null;
            $targetStatus = $schedule->jobApplication?->status;

            if ($isAdmin) {
                $oldDate = $schedule->interview_date?->format('Y-m-d H:i');
                $newDate = \Carbon\Carbon::parse($request->interview_date)->format('Y-m-d H:i');
                $scheduleChanged = $oldDate !== $newDate
                    || trim((string) $schedule->location) !== trim((string) $location)
                    || trim((string) $schedule->meeting_link) !== trim((string) $meetingLink)
                    || $request->status === 'Rescheduled';

                $wasRescheduled = $scheduleChanged && in_array($request->status, ['Scheduled', 'Rescheduled'], true);

                $updatePayload = [
                    'users_id'       => $request->users_id,
                    'interview_date' => $request->interview_date,
                    'location'       => $location,
                    'meeting_link'   => $meetingLink,
                    'status'         => $request->status,
                ];

                if ($request->filled('notes') && $request->input('application_decision', 'keep') === 'keep') {
                    $updatePayload['notes'] = $request->notes;
                }

                if ($wasRescheduled) {
                    $updatePayload['confirmation_token'] = $schedule->confirmation_token ?: Str::random(48);
                    $updatePayload['confirmation_status'] = 'pending';
                    $updatePayload['confirmation_channel'] = null;
                    $updatePayload['confirmation_notes'] = null;
                    $updatePayload['confirmed_at'] = null;
                    $updatePayload['reminder_sent_at'] = null;
                }

                $schedule->update($updatePayload);
            } else {
                // Recruiter hanya berwenang memberikan evaluasi/approval wawancara, tidak dapat mengubah data jadwal
                $schedule->update([
                    'status' => 'Completed',
                ]);
            }

            // Tangani keputusan hasil wawancara dan update status lamaran jika ada
            $decision = $request->input('application_decision', 'keep');
            $score = $request->input('interview_score');
            $notes = $request->input('notes');

            if ($schedule->jobApplication) {
                $application = $schedule->jobApplication;
                $targetStatus = $application->status;
                $historyNotes = "";
                $scoreText = (!is_null($score) && $score !== '') ? " Nilai: {$score}/100." : "";

                if ($isAdmin) {
                    if ($decision === 'admin_override_accepted') {
                        // ⚡ ADMIN OVERRIDE / EMERGENCY APPROVAL (Kuasa Penuh Admin)
                        $application->interview_admin_approval = 'approved';
                        $application->interview_admin_notes = $notes ?: 'Disetujui melalui Admin Override (Emergency Approval).';
                        $application->interview_admin_id = $user->id;
                        $application->interview_admin_approved_at = now();

                        $application->interview_recruiter_approval = 'approved';
                        $application->interview_recruiter_notes = $application->interview_recruiter_notes ?: '[Bypassed by Admin Override]';
                        $application->interview_recruiter_approved_at = $application->interview_recruiter_approved_at ?: now();

                        $targetStatus = 'Accepted';
                        $historyNotes = "[⚡ Admin Override: Diterima Resmi (Emergency Approval)].{$scoreText}" . ($notes ? " Catatan HR: {$notes}" : "");
                    } elseif ($decision === 'admin_approved') {
                        // Persetujuan HR/Admin (Normal Flow)
                        $application->interview_admin_approval = 'approved';
                        $application->interview_admin_notes = $notes ?: 'Persetujuan HR: Gaji, psikotes, kuota, dan kontrak kerja disetujui.';
                        $application->interview_admin_id = $user->id;
                        $application->interview_admin_approved_at = now();

                        if ($application->interview_recruiter_approval === 'approved') {
                            $targetStatus = 'Accepted';
                            $historyNotes = "[Double Approved: Lolos Wawancara].{$scoreText} Kedua pihak (Recruiter & HR) telah sepakat menyetujui kandidat." . ($notes ? " Catatan HR: {$notes}" : "");
                        } else {
                            $targetStatus = 'Interview';
                            $historyNotes = "[Persetujuan HR Wawancara].{$scoreText} Disetujui oleh HR/Admin. Menunggu konfirmasi Recruiter teknis." . ($notes ? " Catatan HR: {$notes}" : "");
                        }
                    } elseif ($decision === 'Accepted') {
                        // Jika Admin langsung klik Accepted
                        $application->interview_admin_approval = 'approved';
                        $application->interview_admin_notes = $notes;
                        $application->interview_admin_id = $user->id;
                        $application->interview_admin_approved_at = now();

                        $targetStatus = 'Accepted';
                        $historyNotes = "[Lolos Wawancara (Diterima / Accepted)].{$scoreText}" . ($notes ? " Catatan: {$notes}" : "");
                    } elseif ($decision === 'Rejected') {
                        $application->interview_admin_approval = 'rejected';
                        $application->interview_admin_notes = $notes;
                        $application->interview_admin_id = $user->id;
                        $application->interview_admin_approved_at = now();

                        $targetStatus = 'Rejected';
                        $historyNotes = "[Tidak Lolos Wawancara (Ditolak / Rejected)]." . ($notes ? " Catatan: {$notes}" : "");
                    } elseif ($decision === 'Interview') {
                        $targetStatus = 'Interview';
                        $historyNotes = "[Lolos ke Tahap Wawancara Berikutnya]." . ($notes ? " Catatan: {$notes}" : "");
                    } else {
                        // keep
                        $historyNotes = "[Sesi Wawancara Selesai (Completed)].{$scoreText}" . ($notes ? " Catatan: {$notes}" : "");
                    }
                } else {
                    // Recruiter (Pewawancara)
                    if ($decision === 'recruiter_approved' || $decision === 'Accepted' || $decision === 'approved') {
                        $application->interview_recruiter_approval = 'approved';
                        $application->interview_recruiter_notes = $notes ?: 'Persetujuan Teknis: Recruiter menyetujui kompetensi kandidat layak masuk tim.';
                        $application->interview_recruiter_id = $user->id;
                        $application->interview_recruiter_approved_at = now();

                        if ($application->interview_admin_approval === 'approved') {
                            $targetStatus = 'Accepted';
                            $historyNotes = "[Double Approved: Lolos Wawancara].{$scoreText} Kedua pihak (Recruiter & HR) telah sepakat menyetujui kandidat." . ($notes ? " Catatan Recruiter: {$notes}" : "");
                        } else {
                            $targetStatus = 'Interview';
                            $historyNotes = "[Persetujuan Teknis Wawancara].{$scoreText} Disetujui oleh Recruiter ({$user->name}). Menunggu keputusan HR/Admin." . ($notes ? " Catatan Recruiter: {$notes}" : "");
                        }
                    } elseif ($decision === 'recruiter_rejected' || $decision === 'Rejected' || $decision === 'rejected') {
                        $application->interview_recruiter_approval = 'rejected';
                        $application->interview_recruiter_notes = $notes ?: 'Rekomendasi penolakan hasil wawancara teknis.';
                        $application->interview_recruiter_id = $user->id;
                        $application->interview_recruiter_approved_at = now();

                        $targetStatus = 'Interview';
                        $historyNotes = "[Rekomendasi Tidak Lolos Wawancara oleh Recruiter: {$user->name}].{$scoreText}" . ($notes ? " Catatan: {$notes}" : "");
                    } else {
                        $historyNotes = "[Evaluasi Wawancara Disimpan oleh Recruiter].{$scoreText}" . ($notes ? " Catatan: {$notes}" : "");
                    }
                }

                $application->update([
                    'status' => $targetStatus,
                    'notes'  => $notes ? $notes : $application->notes,
                ]);

                ApplicationStatusHistory::create([
                    'job_applications_id' => $application->id,
                    'status'              => $targetStatus,
                    'notes'               => $historyNotes,
                    'changed_by'          => auth()->id() ?? 1,
                    'changed_at'          => now(),
                ]);

                // Notifikasi Email Otomatis:
                // 1. Jika HR/Admin: kirim jika send_email bernilai true (atau default true untuk status final Accepted / Rejected).
                // 2. Jika Recruiter: kirim jika persetujuan melengkapi Double Approval sehingga resmi Accepted.
                $defaultStatusNotes = [
                    'Accepted' => 'Selamat! Anda dinyatakan DITERIMA untuk bergabung bersama kami. Tim HR akan segera menghubungi Anda terkait proses offering dan onboarding.',
                    'Rejected' => 'Terima kasih atas partisipasi Anda dalam tahap wawancara. Saat ini kualifikasi Anda belum sesuai dengan kriteria yang kami butuhkan.',
                ];

                $shouldSendEmail = false;
                if ($isAdmin) {
                    $shouldSendEmail = $request->has('send_email')
                        ? $request->boolean('send_email')
                        : in_array($targetStatus, ['Accepted', 'Rejected']);
                } else {
                    if ($targetStatus === 'Accepted') {
                        $shouldSendEmail = true;
                    }
                }

                $emailSent = false;
                if ($shouldSendEmail) {
                    try {
                        $application->load(['job.company', 'applicantProfile.user']);
                        $applicantEmail = $application->applicantProfile?->user?->email;
                        if ($applicantEmail) {
                            $mailNotes = $notes ?: ($defaultStatusNotes[$targetStatus] ?? null);
                            Mail::to($applicantEmail)->send(
                                new ApplicationStatusUpdatedMail($application, $targetStatus, $mailNotes)
                            );
                            $emailSent = true;
                        }
                    } catch (\Throwable $mailEx) {
                        Log::warning('Gagal kirim email notifikasi hasil wawancara: ' . $mailEx->getMessage(), [
                            'application_id' => $application->id,
                            'status'         => $targetStatus,
                        ]);
                    }
                }
            }

            DB::commit();

            if ($wasRescheduled) {
                $schedule->load(['jobApplication.job.company', 'jobApplication.job.department', 'jobApplication.applicantProfile.user', 'user']);
                $rescheduleEmail = $schedule->jobApplication?->applicantProfile?->user?->email;
                if ($rescheduleEmail) {
                    try {
                        Mail::to($rescheduleEmail)->send(new InterviewInvitationMail($schedule, isReschedule: true));
                        $schedule->update(['email_invitation_sent_at' => now()]);
                    } catch (\Throwable $mailEx) {
                        Log::warning('Gagal kirim email pembaruan jadwal wawancara: ' . $mailEx->getMessage());
                    }
                }

                $waFallbackResult = app(WhatsAppService::class)->sendInterviewNotification($schedule, isReschedule: true);
                if ($waFallbackResult['sent']) {
                    $schedule->update(['whatsapp_invitation_sent_at' => now()]);
                }
            }

            $quotaNote = '';
            if ($targetStatus === 'Accepted' && isset($application) && $application->job) {
                $job = $application->job;
                $quota = (int) ($job->quota ?? 0);
                $acceptedCount = $job->jobApplications()->whereIn('status', ['Accepted', 'accepted', 'hired'])->count();

                if ($quota > 0) {
                    if ($acceptedCount >= $quota) {
                        $quotaNote = " [Pemberitahuan Kuota]: Target kuota untuk lowongan '{$job->title}' kini telah terpenuhi ({$acceptedCount}/{$quota} orang). Anda dapat menutup lowongan jika rekrutmen selesai.";
                    } else {
                        $remaining = max(0, $quota - $acceptedCount);
                        $quotaNote = " [Info Kuota]: {$acceptedCount} dari {$quota} kuota telah terisi (Sisa kuota: {$remaining} orang).";
                    }
                }
            }

            $emailNote = ($emailSent ?? false) ? ' Notifikasi email resmi telah berhasil dikirim ke kandidat.' : '';
            $rescheduleNote = $wasRescheduled ? ' Permintaan konfirmasi ulang telah dikirim ke Email & WhatsApp.' : '';
            $redirect = redirect()->route($this->getRedirectRoute())
                ->with('update', 'Hasil wawancara dan status pelamar berhasil diperbarui.' . $quotaNote . $emailNote . $rescheduleNote);

            if ($wasRescheduled && $waFallbackResult && ! $waFallbackResult['sent'] && ! empty($waFallbackResult['wa_url'])) {
                $redirect->with('wa_fallback_url', $waFallbackResult['wa_url'])
                    ->with('wa_schedule_id', $schedule->id)
                    ->with('wa_candidate_name', $schedule->jobApplication?->applicantProfile?->full_name ?? 'Kandidat');
            }

            return $redirect;
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui jadwal wawancara: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified interview schedule (Delete)
     */
    public function destroy(string $id)
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        if (!$isAdmin) {
            abort(403, 'Akses ditolak. Hanya HR/Admin yang memiliki wewenang untuk menghapus jadwal wawancara.');
        }

        try {
            $schedule = InterviewSchedule::findOrFail($id);
            $schedule->delete();

            return redirect()->route($this->getRedirectRoute())
                ->with('delete', 'Jadwal wawancara berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus jadwal wawancara: ' . $e->getMessage());
        }
    }
}
