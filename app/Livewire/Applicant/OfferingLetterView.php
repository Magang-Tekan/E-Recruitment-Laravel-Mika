<?php

namespace App\Livewire\Applicant;

use App\Models\OfferingLetter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class OfferingLetterView extends Component
{
    use WithFileUploads;

    public OfferingLetter $offeringLetter;
    public array $agreedItems = [];
    public string $signatureMode = 'draw'; // draw | upload
    public string $signatureData = '';
    public $signatureUpload = null;

    public bool $showRejectModal = false;
    public string $rejectionReason = '';
    protected ?string $transientSuccess = null;
    protected ?string $transientError = null;

    public function mount(int $id): void
    {
        $this->offeringLetter = OfferingLetter::with(['jobApplication.applicantProfile', 'jobApplication.user', 'jobApplication.job.company', 'creator', 'template'])
            ->findOrFail($id);

        $ownerUserId = $this->offeringLetter->jobApplication?->applicantProfile?->user_id
            ?? $this->offeringLetter->jobApplication?->user?->id;

        abort_if((int) $ownerUserId !== (int) Auth::id(), 403);

        if ($this->offeringLetter->isExpired()) {
            $this->offeringLetter->update(['status' => 'expired']);
        }

        // Default semua checkbox kosong (false)
        $count = count($this->offeringLetter->checklist_items ?? []);
        $this->agreedItems = array_fill(0, $count, false);
    }

    public function updatedSignatureMode(): void
    {
        $this->resetValidation(['signature', 'signatureUpload']);
    }

    public function updatedSignatureUpload(): void
    {
        $this->validateOnly('signatureUpload', [
            'signatureUpload' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ], [
            'signatureUpload.image' => 'File harus berupa gambar yang valid.',
            'signatureUpload.mimes' => 'Format foto TTD harus PNG, JPG, atau JPEG.',
            'signatureUpload.max'   => 'Ukuran foto TTD maksimal 2 MB.',
        ]);
    }

    public function acceptAndSign(): void
    {
        if ($this->offeringLetter->status !== 'sent' || $this->offeringLetter->isExpired()) {
            $this->transientError = 'Offering Letter ini sudah tidak dapat ditandatangani.';
            return;
        }

        // Validasi semua checkbox wajib dicentang
        foreach ($this->agreedItems as $agreed) {
            if (!$agreed) {
                $this->addError('checklist', 'Anda harus menyetujui dan mencentang semua poin konfirmasi terlebih dahulu.');
                return;
            }
        }

        $signaturePath = null;

        if ($this->signatureMode === 'draw') {
            if (empty($this->signatureData) || !str_starts_with($this->signatureData, 'data:image/png;base64,')) {
                $this->addError('signature', 'Silakan bubuhkan tanda tangan Anda pada kotak yang tersedia.');
                return;
            }

            $image = str_replace('data:image/png;base64,', '', $this->signatureData);
            $image = str_replace(' ', '+', $image);
            $filename = 'signatures/' . Str::uuid() . '.png';
            Storage::disk('public')->put($filename, base64_decode($image));
            $signaturePath = $filename;
        } else {
            $this->validate([
                'signatureUpload' => 'required|image|mimes:png,jpg,jpeg|max:2048',
            ], [
                'signatureUpload.required' => 'Silakan pilih file gambar tanda tangan Anda.',
                'signatureUpload.image'    => 'File harus berupa gambar yang valid.',
                'signatureUpload.mimes'    => 'Format foto TTD harus PNG, JPG, atau JPEG.',
                'signatureUpload.max'      => 'Ukuran foto TTD maksimal 2 MB.',
            ]);

            $signaturePath = $this->signatureUpload->store('signatures', 'public');
        }

        // Update checklist_items dengan status agreed = true
        $updatedChecklist = collect($this->offeringLetter->checklist_items ?? [])
            ->map(function ($item, $idx) {
                $item['agreed'] = (bool) ($this->agreedItems[$idx] ?? false);
                return $item;
            })
            ->all();

        $this->offeringLetter->update([
            'checklist_items' => $updatedChecklist,
            'status' => 'accepted',
            'signature_path' => $signaturePath,
            'signed_at' => now(),
            'signed_ip' => request()->ip(),
        ]);

        // Otomatis ubah status lamaran menjadi Accepted (Diterima)
        $this->offeringLetter->jobApplication->update([
            'status' => 'Accepted',
        ]);

        $this->transientSuccess = 'Offering Letter berhasil ditandatangani! Selamat bergabung.';
    }

    public function rejectOfferingDirect(string $reason): bool
    {
        $this->rejectionReason = $reason;
        $this->rejectOffering();

        return $this->offeringLetter->status === 'rejected';
    }

    public function rejectOffering(): void
    {
        if ($this->offeringLetter->status !== 'sent' || $this->offeringLetter->isExpired()) {
            $this->transientError = 'Offering Letter ini sudah tidak aktif.';
            $this->showRejectModal = false;
            return;
        }

        $this->validate([
            'rejectionReason' => 'required|string|min:5|max:1000',
        ], [
            'rejectionReason.required' => 'Mohon isi alasan penolakan atau catatan negosiasi.',
            'rejectionReason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $this->offeringLetter->update([
            'status' => 'rejected',
            'rejection_reason' => trim($this->rejectionReason),
        ]);

        $this->showRejectModal = false;
        $this->transientSuccess = 'Respon penolakan Offering Letter telah dikirim ke tim HR.';
    }

    public function render()
    {
        return view('livewire.applicant.offering-letter-view', [
            'flashSuccess' => $this->transientSuccess ?? session('message'),
            'flashError'   => $this->transientError ?? session('error'),
        ])->layout('layouts.app');
    }
}
