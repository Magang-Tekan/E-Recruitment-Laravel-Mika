<?php

namespace App\Livewire\Admin\OfferingLetter;

use App\Mail\OfferingLetterSentMail;
use App\Models\JobApplication;
use App\Models\OfferingLetter;
use App\Models\OfferingLetterTemplate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Table extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    protected ?string $transientSuccess = null;
    protected ?string $transientError = null;

    // Modal state
    public bool $showCreateModal = false;
    public bool $showDetailModal = false;
    public ?int $editingId = null;
    public ?OfferingLetter $selectedOffering = null;

    // Form fields
    public ?int $job_application_id = null;
    public ?int $offering_letter_template_id = null;
    public string $position_title = '';
    public string $employee_type = 'permanent';
    public string $department = '';
    public string $salary_amount = '';
    public string $benefits = '';
    public string $join_date = '';
    public string $contract_end_date = '';
    public string $work_location = '';
    public string $expired_at = '';
    public string $notes = '';
    public string $admin_sig_mode = 'none'; // existing | saved | draw | upload | none
    public string $admin_signature_data = '';
    public $adminSignatureUpload = null;
    public bool $save_as_default_signature = true;
    public array $checklist_questions = [
        'Saya siap mulai bekerja pada tanggal yang tercantum.',
        'Saya menyetujui paket kompensasi/gaji yang ditawarkan.',
        'Saya menyetujui seluruh ketentuan dan peraturan perusahaan.',
    ];

    protected $queryString = ['search', 'statusFilter'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->expired_at = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->showCreateModal = true;
    }

    public function openEditModal(int $id): void
    {
        $offering = OfferingLetter::findOrFail($id);
        if ($offering->status === 'accepted') {
            $this->transientError = 'Offering Letter yang sudah ditandatangani tidak dapat diubah.';
            return;
        }

        $this->resetForm();
        $this->editingId = $offering->id;
        $this->job_application_id = $offering->job_application_id;
        $this->offering_letter_template_id = $offering->offering_letter_template_id;
        $this->position_title = $offering->position_title;
        $this->employee_type = $offering->effective_employee_type;
        $this->department = $offering->department ?? '';
        $this->salary_amount = (string) $offering->salary_amount;
        $this->benefits = $offering->benefits ?? '';
        $this->join_date = $offering->join_date ? $offering->join_date->format('Y-m-d') : '';
        $this->contract_end_date = $offering->contract_end_date ? $offering->contract_end_date->format('Y-m-d') : '';
        $this->work_location = $offering->work_location ?? '';
        $this->expired_at = $offering->expired_at ? $offering->expired_at->format('Y-m-d\TH:i') : '';
        $this->notes = $offering->notes ?? '';
        $this->admin_sig_mode = $offering->admin_signature_path
            ? 'existing'
            : (Auth::user()?->signature_path ? 'saved' : 'none');
        $this->checklist_questions = collect($offering->checklist_items ?? [])
            ->pluck('question')
            ->filter()
            ->values()
            ->all();

        if (empty($this->checklist_questions)) {
            $this->checklist_questions = [
                'Saya siap mulai bekerja pada tanggal yang tercantum.',
                'Saya menyetujui paket kompensasi/gaji yang ditawarkan.',
                'Saya menyetujui seluruh ketentuan dan peraturan perusahaan.',
            ];
        }

        $this->showCreateModal = true;
    }

    public function updatedJobApplicationId($value): void
    {
        if (! $value) {
            if (! $this->editingId) {
                $this->position_title = '';
                $this->employee_type = 'permanent';
                $this->department = '';
                $this->contract_end_date = '';
                $this->work_location = '';
            }
            return;
        }

        $app = JobApplication::with('job.department')->find($value);
        if ($app && $app->job) {
            $this->position_title = $app->job->title ?? '';
            $this->employee_type = OfferingLetter::inferEmployeeTypeFromJob($app->job->employment_type);
            if ($this->employee_type === 'permanent') {
                $this->contract_end_date = '';
            }
            $this->department = $app->job->department->name ?? '';
            $this->work_location = $app->job->location ?? '';
        }
    }

    public function addChecklistItem(): void
    {
        $this->checklist_questions[] = '';
    }

    public function removeChecklistItem(int $index): void
    {
        if (count($this->checklist_questions) > 1) {
            unset($this->checklist_questions[$index]);
            $this->checklist_questions = array_values($this->checklist_questions);
        }
    }

    public function updatedAdminSignatureUpload(): void
    {
        $this->validateOnly('adminSignatureUpload', [
            'adminSignatureUpload' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ], [
            'adminSignatureUpload.image' => 'File TTD harus berupa gambar yang valid.',
            'adminSignatureUpload.mimes' => 'Format foto TTD harus PNG, JPG, atau JPEG.',
            'adminSignatureUpload.max'   => 'Ukuran foto TTD maksimal 2 MB.',
        ]);
    }

    public function saveFromForm(array $payload, bool $sendNow = false): bool
    {
        $this->editingId = ! empty($payload['editingId']) ? (int) $payload['editingId'] : null;
        $this->job_application_id = ! empty($payload['job_application_id']) ? (int) $payload['job_application_id'] : null;
        if (array_key_exists('offering_letter_template_id', $payload)) {
            $this->offering_letter_template_id = ! empty($payload['offering_letter_template_id'])
                ? (int) $payload['offering_letter_template_id']
                : null;
        }
        $this->position_title = (string) ($payload['position_title'] ?? '');
        $this->employee_type = (string) ($payload['employee_type'] ?? 'permanent');
        $this->department = (string) ($payload['department'] ?? '');
        $this->salary_amount = (string) ($payload['salary_amount'] ?? '');
        $this->benefits = (string) ($payload['benefits'] ?? '');
        $this->join_date = (string) ($payload['join_date'] ?? '');
        $this->contract_end_date = (string) ($payload['contract_end_date'] ?? '');
        $this->work_location = (string) ($payload['work_location'] ?? '');
        $this->expired_at = (string) ($payload['expired_at'] ?? '');
        $this->notes = (string) ($payload['notes'] ?? '');
        $this->admin_sig_mode = (string) ($payload['admin_sig_mode'] ?? 'none');
        $this->admin_signature_data = (string) ($payload['admin_signature_data'] ?? '');
        $this->save_as_default_signature = (bool) ($payload['save_as_default_signature'] ?? true);
        $this->checklist_questions = is_array($payload['checklist_questions'] ?? null)
            ? array_values($payload['checklist_questions'])
            : [];

        $this->save($sendNow);

        return true;
    }

    public function save(bool $sendNow = false): void
    {
        $this->resetValidation();
        $this->validate([
            'job_application_id' => 'required|exists:job_applications,id',
            'position_title' => 'required|string|max:255',
            'employee_type' => 'required|in:permanent,contract,internship,probation',
            'department' => 'nullable|string|max:255',
            'salary_amount' => 'required|numeric|min:0',
            'benefits' => 'nullable|string',
            'join_date' => 'required|date',
            'contract_end_date' => [
                'nullable',
                'date',
                'after:join_date',
                Rule::requiredIf(fn () => in_array($this->employee_type, ['contract', 'internship'], true)),
            ],
            'work_location' => 'nullable|string|max:255',
            'expired_at' => 'required|date|after:now',
            'notes' => 'nullable|string',
            'admin_sig_mode' => 'nullable|in:existing,saved,draw,upload,none',
            'checklist_questions' => 'required|array|min:1',
            'checklist_questions.*' => 'required|string|max:500',
        ], [
            'contract_end_date.required' => 'Tanggal berakhir wajib diisi untuk tipe Karyawan Kontrak atau Magang.',
            'contract_end_date.after' => 'Tanggal berakhir kontrak harus setelah Tanggal Mulai Kerja.',
        ]);

        $existingOffering = $this->editingId ? OfferingLetter::findOrFail($this->editingId) : null;
        $adminSignaturePath = $this->resolveAdminSignaturePath($existingOffering);

        $checklistItems = collect($this->checklist_questions)
            ->filter(fn ($q) => trim($q) !== '')
            ->map(fn ($q) => [
                'question' => trim($q),
                'agreed' => false,
            ])
            ->values()
            ->all();

        $contractEndDate = $this->employee_type === 'permanent'
            ? null
            : ($this->contract_end_date ?: null);

        $data = [
            'job_application_id' => $this->job_application_id,
            'created_by' => Auth::id(),
            'position_title' => $this->position_title,
            'employee_type' => $this->employee_type,
            'department' => $this->department ?: null,
            'salary_amount' => (int) $this->salary_amount,
            'benefits' => $this->benefits ?: null,
            'join_date' => $this->join_date,
            'contract_end_date' => $contractEndDate,
            'work_location' => $this->work_location ?: null,
            'expired_at' => $this->expired_at,
            'notes' => $this->notes ?: null,
            'admin_signature_path' => $adminSignaturePath,
            'checklist_items' => $checklistItems,
            'status' => $sendNow ? 'sent' : 'draft',
        ];

        if ($existingOffering) {
            $letterNumber = $existingOffering->letter_number;
        } else {
            $letterNumber = OfferingLetter::generateLetterNumber();
            $data['letter_number'] = $letterNumber;
        }

        $data['offering_letter_template_id'] = $this->offering_letter_template_id ?: null;
        if ($this->offering_letter_template_id) {
            $template = OfferingLetterTemplate::find($this->offering_letter_template_id);
            if ($template) {
                $data['rendered_content'] = $this->renderTemplateContent($template, $data, $letterNumber);
            }
        } elseif ($existingOffering && !empty($existingOffering->offering_letter_template_id)) {
            // User explicitly switched back to default layout
            $data['rendered_content'] = null;
        }

        if ($existingOffering) {
            $existingOffering->update($data);
            $offering = $existingOffering;
        } else {
            $offering = OfferingLetter::create($data);
        }

        if ($sendNow) {
            $this->sendEmailNotification($offering);
        }

        $this->showCreateModal = false;
        $this->resetForm();
        $this->transientSuccess = $sendNow ? 'Offering Letter berhasil disimpan dan dikirim ke pelamar.' : 'Draft Offering Letter berhasil disimpan.';
    }

    protected function resolveAdminSignaturePath(?OfferingLetter $existingOffering): ?string
    {
        $user = Auth::user();

        if ($this->admin_sig_mode === 'existing' && $existingOffering) {
            return $existingOffering->admin_signature_path;
        }

        if ($this->admin_sig_mode === 'saved') {
            return $user?->signature_path ?: null;
        }

        if ($this->admin_sig_mode === 'draw') {
            if (empty($this->admin_signature_data) || ! str_starts_with($this->admin_signature_data, 'data:image/png;base64,')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'adminSignature' => 'Silakan goreskan tanda tangan Anda pada kanvas yang tersedia.',
                ]);
            }

            $image = str_replace('data:image/png;base64,', '', $this->admin_signature_data);
            $image = str_replace(' ', '+', $image);
            $filename = 'signatures/admin/' . Str::uuid() . '.png';
            Storage::disk('public')->put($filename, base64_decode($image));

            if ($this->save_as_default_signature && $user) {
                $user->update(['signature_path' => $filename]);
            }

            return $filename;
        }

        if ($this->admin_sig_mode === 'upload') {
            $this->validate([
                'adminSignatureUpload' => 'required|image|mimes:png,jpg,jpeg|max:2048',
            ], [
                'adminSignatureUpload.required' => 'Silakan pilih file gambar tanda tangan.',
                'adminSignatureUpload.image'    => 'File TTD harus berupa gambar yang valid.',
                'adminSignatureUpload.mimes'    => 'Format foto TTD harus PNG, JPG, atau JPEG.',
                'adminSignatureUpload.max'      => 'Ukuran foto TTD maksimal 2 MB.',
            ]);

            $filename = $this->adminSignatureUpload->store('signatures/admin', 'public');

            if ($this->save_as_default_signature && $user) {
                $user->update(['signature_path' => $filename]);
            }

            return $filename;
        }

        return null;
    }

    public function sendOffering(int $id): void
    {
        $offering = OfferingLetter::with('jobApplication.user')->findOrFail($id);
        $offering->update(['status' => 'sent']);
        $this->sendEmailNotification($offering);

        $this->transientSuccess = 'Offering Letter berhasil dikirim ke pelamar.';
    }

    public function viewDetail(int $id): void
    {
        $this->selectedOffering = OfferingLetter::with(['jobApplication.applicantProfile', 'jobApplication.user', 'jobApplication.job.company', 'creator'])->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function deleteOffering(int $id): void
    {
        $offering = OfferingLetter::findOrFail($id);
        if ($offering->status === 'accepted') {
            $this->transientError = 'Offering Letter yang sudah ditandatangani tidak dapat dihapus.';
            return;
        }
        $offering->delete();
        $this->transientSuccess = 'Offering Letter berhasil dihapus.';
    }

    protected function sendEmailNotification(OfferingLetter $offering): void
    {
        $offering->loadMissing('jobApplication.user');
        $email = $offering->jobApplication?->user?->email;
        if ($email) {
            try {
                Mail::to($email)->send(new OfferingLetterSentMail($offering));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->job_application_id = null;
        $this->offering_letter_template_id = null;
        $this->position_title = '';
        $this->employee_type = 'permanent';
        $this->department = '';
        $this->salary_amount = '';
        $this->benefits = '';
        $this->join_date = '';
        $this->contract_end_date = '';
        $this->work_location = '';
        $this->expired_at = '';
        $this->notes = '';
        $this->admin_sig_mode = Auth::user()?->signature_path ? 'saved' : 'none';
        $this->admin_signature_data = '';
        $this->adminSignatureUpload = null;
        $this->save_as_default_signature = true;
        $this->checklist_questions = [
            'Saya siap mulai bekerja pada tanggal yang tercantum.',
            'Saya menyetujui paket kompensasi/gaji yang ditawarkan.',
            'Saya menyetujui seluruh ketentuan dan peraturan perusahaan.',
        ];
    }

    public function render()
    {
        $offerings = OfferingLetter::with(['jobApplication.applicantProfile', 'jobApplication.user', 'jobApplication.job.company'])
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('letter_number', 'like', '%' . $this->search . '%')
                        ->orWhere('position_title', 'like', '%' . $this->search . '%')
                        ->orWhereHas('jobApplication.user', fn ($uq) => $uq->where('name', 'like', '%' . $this->search . '%'))
                        ->orWhereHas('jobApplication.applicantProfile', fn ($pq) => $pq->where('full_name', 'like', '%' . $this->search . '%'));
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(10);

        $eligibleApplications = JobApplication::with(['applicantProfile', 'user', 'job.department'])
            ->whereRaw("LOWER(status) IN ('accepted', 'hired')")
            ->whereDoesntHave('offeringLetters', function ($q) {
                $q->whereIn('status', ['draft', 'sent', 'accepted']);
                if ($this->editingId) {
                    $q->where('id', '!=', $this->editingId);
                }
            })
            ->orderByDesc('id')
            ->get();

        $eligibleMap = [];
        foreach ($eligibleApplications as $eligibleApp) {
            $eligibleMap[$eligibleApp->id] = [
                'position_title' => $eligibleApp->job->title ?? '',
                'employee_type'  => OfferingLetter::inferEmployeeTypeFromJob($eligibleApp->job->employment_type ?? null),
                'department'     => $eligibleApp->job->department->name ?? '',
                'work_location'  => $eligibleApp->job->location ?? '',
            ];
        }

        $statsRow = OfferingLetter::selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_count,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent_count,
                SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted_count,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
            ")
            ->first();

        $stats = [
            'total'    => (int) ($statsRow->total ?? 0),
            'draft'    => (int) ($statsRow->draft_count ?? 0),
            'sent'     => (int) ($statsRow->sent_count ?? 0),
            'accepted' => (int) ($statsRow->accepted_count ?? 0),
            'rejected' => (int) ($statsRow->rejected_count ?? 0),
        ];

        return view('livewire.admin.offering-letter.table', [
            'offerings'               => $offerings,
            'eligibleApplications'    => $eligibleApplications,
            'eligibleMap'             => $eligibleMap,
            'templates'               => OfferingLetterTemplate::where('is_active', true)->orderBy('name')->get(),
            'stats'                   => $stats,
            'savedAdminSignatureUrl'  => Auth::user()?->fresh()?->signature_url,
            'flashSuccess'            => $this->transientSuccess ?? session('message'),
            'flashError'              => $this->transientError ?? session('error'),
        ]);
    }

    protected function renderTemplateContent(OfferingLetterTemplate $template, array $data, string $letterNumber): string
    {
        $application = JobApplication::with(['applicantProfile', 'user', 'job.company'])->find($this->job_application_id);
        $candidateName = $application?->applicantProfile?->full_name ?? $application?->user?->name ?? '-';
        $candidateEmail = $application?->user?->email ?? '-';
        $companyName = $application?->job?->company?->name ?? config('app.name');

        $employeeTypeLabel = match ($data['employee_type'] ?? '') {
            'contract' => 'Karyawan Kontrak (PKWT)',
            'probation' => 'Masa Percobaan (Probation)',
            'internship' => 'Magang (Internship)',
            'permanent' => 'Karyawan Tetap (PKWTT)',
            default => ucfirst((string) ($data['employee_type'] ?? '-')),
        };

        $replacements = [
            '{{nama_kandidat}}' => e($candidateName),
            '{{email_kandidat}}' => e($candidateEmail),
            '{{nomor_surat}}' => e($letterNumber),
            '{{posisi}}' => e($data['position_title'] ?? '-'),
            '{{departemen}}' => e($data['department'] ?? '-'),
            '{{tipe_karyawan}}' => e($employeeTypeLabel),
            '{{gaji}}' => 'Rp ' . number_format((int) ($data['salary_amount'] ?? 0), 0, ',', '.'),
            '{{benefit}}' => nl2br(e($data['benefits'] ?? '-')),
            '{{tanggal_masuk}}' => !empty($data['join_date']) ? \Carbon\Carbon::parse($data['join_date'])->locale('id')->translatedFormat('d F Y') : '-',
            '{{tanggal_akhir_kontrak}}' => !empty($data['contract_end_date']) ? \Carbon\Carbon::parse($data['contract_end_date'])->locale('id')->translatedFormat('d F Y') : '-',
            '{{lokasi_kerja}}' => e($data['work_location'] ?? '-'),
            '{{batas_respon}}' => !empty($data['expired_at']) ? \Carbon\Carbon::parse($data['expired_at'])->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') . ' WIB' : '-',
            '{{nama_perusahaan}}' => e($companyName),
        ];

        // Remove editor placeholder red highlight wrapping dynamic variables
        $content = preg_replace(
            '/<span[^>]*style="[^"]*color:\s*(?:#dc2626|rgb\(\s*220,\s*38,\s*38\s*\))[^"]*"[^>]*>(\s*(?:<strong>)?\s*\{\{[a-z_]+\}\}\s*(?:<\/strong>)?\s*)<\/span>/i',
            '$1',
            $template->content
        ) ?? $template->content;

        return strtr($content, $replacements);
    }
}
