<?php

namespace App\Http\Controllers;

use App\Models\InterviewSchedule;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class InterviewConfirmationController extends Controller
{
    public function show(Request $request, string $token, WhatsAppService $whatsAppService)
    {
        $schedule = InterviewSchedule::with([
            'jobApplication.job.company',
            'jobApplication.job.department',
            'jobApplication.applicantProfile.user',
            'user',
        ])->where('confirmation_token', $token)->firstOrFail();

        $channel = in_array($request->query('channel'), ['email', 'whatsapp', 'portal'], true)
            ? $request->query('channel')
            : 'email';

        $intent = in_array($request->query('intent'), ['confirmed', 'declined', 'reschedule_requested'], true)
            ? $request->query('intent')
            : ($schedule->confirmation_status !== 'pending' ? $schedule->confirmation_status : 'confirmed');

        if ($schedule->canSubmitMissedClarification() && $intent === 'confirmed') {
            $intent = 'reschedule_requested';
        }

        $hrdWaNumber = $whatsAppService->getHrdWhatsappNumber();

        return view('interviews.confirm', [
            'schedule'       => $schedule,
            'channel'        => $channel,
            'intent'         => $intent,
            'hrdWaNumber'    => $hrdWaNumber,
            'waHrdReplyUrl'  => route('interview.wa_hrd', ['token' => $schedule->confirmation_token]),
            'directWaHrdUrl' => $whatsAppService->buildApplicantReplyToHrdWaUrl($schedule, null, null, $hrdWaNumber),
        ]);
    }

    public function redirectToWhatsappHrd(Request $request, string $token, WhatsAppService $whatsAppService)
    {
        $schedule = InterviewSchedule::with([
            'jobApplication.applicantProfile.user',
            'jobApplication.job.company',
        ])->where('confirmation_token', $token)->firstOrFail();

        if (! $schedule->whatsapp_invitation_sent_at) {
            $schedule->update(['whatsapp_invitation_sent_at' => now()]);
        }

        $decision = in_array($request->query('decision'), ['confirmed', 'declined', 'reschedule_requested'], true)
            ? $request->query('decision')
            : null;
        $notes = $request->query('notes');

        $waUrl = $whatsAppService->buildApplicantReplyToHrdWaUrl($schedule, $decision, $notes);

        return redirect()->away($waUrl);
    }

    public function submit(Request $request, string $token, WhatsAppService $whatsAppService)
    {
        $schedule = InterviewSchedule::with([
            'jobApplication.job.company',
            'jobApplication.applicantProfile.user',
            'user',
        ])->where('confirmation_token', $token)->firstOrFail();

        $isMissedClarification = $schedule->canSubmitMissedClarification();

        if (! $schedule->canConfirmAttendance() && ! $isMissedClarification) {
            return redirect()
                ->route('interview.confirm.show', ['token' => $token])
                ->with('error', 'Jadwal wawancara ini sudah tidak aktif atau tidak dapat diklarifikasi lagi.');
        }

        $allowedDecisions = $isMissedClarification
            ? 'required|in:declined,reschedule_requested'
            : 'required|in:confirmed,declined,reschedule_requested';

        $validated = $request->validate([
            'decision'           => $allowedDecisions,
            'channel'            => 'nullable|in:email,whatsapp,portal',
            'confirmation_notes' => 'required_if:decision,declined,reschedule_requested|nullable|string|min:5|max:500',
        ], [
            'decision.required'              => 'Pilih salah satu status konfirmasi kehadiran.',
            'decision.in'                    => 'Karena jadwal sudah terlewat, Anda hanya dapat mengirim klarifikasi atau mengajukan jadwal ulang.',
            'confirmation_notes.required_if' => 'Mohon tuliskan alasan atau usulan jadwal pengganti.',
            'confirmation_notes.min'         => 'Keterangan minimal 5 karakter agar tim HR dapat menindaklanjuti.',
        ]);

        $channel = $validated['channel'] ?? 'email';

        $schedule->recordAttendanceConfirmation(
            decision: $validated['decision'],
            channel: $channel,
            notes: $validated['confirmation_notes'] ?? null,
        );

        $successMessage = match ($validated['decision']) {
            'confirmed'            => 'Terima kasih! Konfirmasi kehadiran Anda telah tercatat.',
            'reschedule_requested' => $isMissedClarification
                ? 'Klarifikasi wawancara terlewat dan pengajuan jadwal ulang Anda telah dikirim ke tim rekrutmen.'
                : 'Permintaan jadwal ulang Anda telah dikirim ke tim rekrutmen.',
            'declined'             => $isMissedClarification
                ? 'Klarifikasi ketidakhadiran wawancara Anda telah tercatat.'
                : 'Konfirmasi ketidakhadiran Anda telah tercatat.',
        };

        $waHrdConfirmUrl = route('interview.wa_hrd', [
            'token'    => $token,
            'decision' => $validated['decision'],
            'notes'    => $validated['confirmation_notes'] ?? null,
        ]);

        $waHrdDirectUrl = app(WhatsAppService::class)->buildApplicantReplyToHrdWaUrl(
            $schedule,
            $validated['decision'],
            $validated['confirmation_notes'] ?? null
        );

        return redirect()
            ->route('interview.confirm.show', ['token' => $token, 'channel' => $channel])
            ->with('success', $successMessage)
            ->with('wa_hrd_confirm_url', $waHrdConfirmUrl)
            ->with('wa_hrd_direct_url', $waHrdDirectUrl);
    }
}
