<?php

namespace App\Livewire\Admin\OfferingLetterTemplate;

use App\Models\OfferingLetterTemplate;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Editor extends Component
{
    public ?int $templateId = null;
    public string $name = '';
    public string $employee_type = '';
    public string $content = '';
    public ?string $header_html = null;
    public ?string $footer_html = null;
    public array $settings = [];
    public bool $is_active = true;

    protected function defaultSettings(): array
    {
        return [
            'paperSize' => 'a4',
            'paperLabel' => 'A4',
            'pageWidthCm' => 21,
            'pageHeightCm' => 29.7,
            'orientation' => 'portrait',
            'marginTop' => 2.54,
            'marginBottom' => 2.54,
            'marginLeft' => 2.54,
            'marginRight' => 2.54,
            'lineSpacing' => '1.15',
            'showHeader' => false,
            'showFooter' => false,
            'pageNumberPos' => 'none',
        ];
    }

    public function mount(?int $id = null): void
    {
        if ($id) {
            $template = OfferingLetterTemplate::findOrFail($id);
            $this->templateId = $template->id;
            $this->name = $template->name;
            $this->employee_type = (string) ($template->employee_type ?? '');
            $this->content = $template->content;
            $this->header_html = $template->header_html;
            $this->footer_html = $template->footer_html;
            $this->settings = array_merge($this->defaultSettings(), $template->settings ?? []);
            $this->is_active = (bool) $template->is_active;
        } else {
            $this->settings = $this->defaultSettings();
            $this->content = '<h2 style="text-align: center;">SURAT PENAWARAN KERJA (OFFERING LETTER)</h2>'
                . '<p style="text-align: center;">Nomor: <span style="color: #dc2626;">{{nomor_surat}}</span></p>'
                . '<p>Kepada Yth,<br><strong><span style="color: #dc2626;">{{nama_kandidat}}</span></strong><br><span style="color: #dc2626;">{{email_kandidat}}</span><br>Di Tempat</p>'
                . '<p>Dengan hormat,</p>'
                . '<p style="text-align: justify;">Sehubungan dengan proses seleksi yang telah Anda ikuti di <strong><span style="color: #dc2626;">{{nama_perusahaan}}</span></strong>, kami dengan senang hati menyampaikan penawaran kerja kepada Anda untuk bergabung dengan rincian sebagai berikut:</p>'
                . '<p><strong>Rincian Penawaran Kerja:</strong></p>'
                . '<ul>'
                . '<li><p><strong>Posisi / Jabatan:</strong> <span style="color: #dc2626;">{{posisi}}</span></p></li>'
                . '<li><p><strong>Departemen:</strong> <span style="color: #dc2626;">{{departemen}}</span></p></li>'
                . '<li><p><strong>Status Kepegawaian:</strong> <span style="color: #dc2626;">{{tipe_karyawan}}</span></p></li>'
                . '<li><p><strong>Gaji Pokok:</strong> <span style="color: #dc2626;">{{gaji}}</span> per bulan</p></li>'
                . '<li><p><strong>Tunjangan &amp; Benefit:</strong> <span style="color: #dc2626;">{{benefit}}</span></p></li>'
                . '<li><p><strong>Tanggal Bergabung:</strong> <span style="color: #dc2626;">{{tanggal_masuk}}</span></p></li>'
                . '<li><p><strong>Lokasi Kerja:</strong> <span style="color: #dc2626;">{{lokasi_kerja}}</span></p></li>'
                . '</ul>'
                . '<p style="text-align: justify;">Penawaran ini berlaku hingga tanggal <strong><span style="color: #dc2626;">{{batas_respon}}</span></strong>. Apabila Anda menyetujui seluruh syarat dan ketentuan di atas, silakan menandatangani surat penawaran ini sebagai bentuk konfirmasi penerimaan.</p>'
                . '<p>Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>'
                . '<table data-sig-grid="true"><tbody>'
                . '<tr data-sig-row="header">'
                . '<td><p style="text-align: center;"><strong>Pihak Perusahaan,</strong><br>HRD / Management</p></td>'
                . '<td><p style="text-align: center;"><strong>Menyetujui,</strong><br>Kandidat / Pelamar</p></td>'
                . '</tr>'
                . '<tr data-sig-row="space">'
                . '<td><p style="text-align: center;">&nbsp;</p></td>'
                . '<td><p style="text-align: center;">&nbsp;</p></td>'
                . '</tr>'
                . '<tr data-sig-row="name">'
                . '<td><p style="text-align: center;"><strong>HRD <span style="color: #dc2626;">{{nama_perusahaan}}</span></strong></p></td>'
                . '<td><p style="text-align: center;"><strong><span style="color: #dc2626;">{{nama_kandidat}}</span></strong></p></td>'
                . '</tr>'
                . '</tbody></table>';
        }
    }

    public function save(?string $content = null, ?string $headerHtml = null, ?string $footerHtml = null, ?array $settings = null): void
    {
        if ($content !== null) {
            $this->content = $content;
        }
        if ($headerHtml !== null) {
            $this->header_html = $headerHtml;
        }
        if ($footerHtml !== null) {
            $this->footer_html = $footerHtml;
        }
        if ($settings !== null) {
            $this->settings = array_merge($this->defaultSettings(), $settings);
        }

        $this->name = trim($this->name);
        $this->validate([
            'name' => 'required|string|max:255',
            'employee_type' => 'nullable|string|max:100',
            'content' => 'required|string',
        ], [
            'name.required' => 'Nama template offering letter wajib diisi sebelum menyimpan.',
            'content.required' => 'Isi dokumen template tidak boleh kosong.',
        ]);

        $payload = [
            'name' => $this->name,
            'employee_type' => $this->employee_type ?: null,
            'content' => $this->content,
            'header_html' => $this->header_html ?: null,
            'footer_html' => $this->footer_html ?: null,
            'settings' => $this->settings,
            'is_active' => $this->is_active,
        ];

        if ($this->templateId) {
            $template = OfferingLetterTemplate::findOrFail($this->templateId);
            $template->update($payload);
            session()->flash('success', 'Template Offering Letter berhasil diperbarui.');
        } else {
            $payload['created_by'] = Auth::id();
            $template = OfferingLetterTemplate::create($payload);
            $this->templateId = $template->id;
            session()->flash('success', 'Template Offering Letter berhasil dibuat.');
        }

        $this->dispatch('offering-template-saved', id: $this->templateId);
    }

    public function duplicate(?string $content = null, ?string $headerHtml = null, ?string $footerHtml = null, ?array $settings = null): void
    {
        $baseName = trim($this->name) ?: 'Template Offering Letter';
        $copy = OfferingLetterTemplate::create([
            'name' => $baseName . ' (Copy)',
            'employee_type' => $this->employee_type ?: null,
            'content' => $content !== null && $content !== '' ? $content : $this->content,
            'header_html' => $headerHtml !== null ? ($headerHtml ?: null) : ($this->header_html ?: null),
            'footer_html' => $footerHtml !== null ? ($footerHtml ?: null) : ($this->footer_html ?: null),
            'settings' => $settings !== null ? array_merge($this->defaultSettings(), $settings) : $this->settings,
            'is_active' => $this->is_active,
            'created_by' => Auth::id(),
        ]);

        session()->flash('success', 'Duplikat templat berhasil dibuat.');
        $routePrefix = request()->routeIs('admin.*') ? 'admin.' : 'recruiter.';
        $this->redirectRoute($routePrefix . 'offering_letter_template.edit', ['id' => $copy->id]);
    }

    public function getAvailableVariablesProperty(): array
    {
        return [
            ['key' => 'nama_kandidat', 'label' => 'Nama Kandidat', 'category' => 'KANDIDAT', 'example' => 'Budi Santoso'],
            ['key' => 'email_kandidat', 'label' => 'Email Kandidat', 'category' => 'KANDIDAT', 'example' => 'budi.santoso@email.com'],
            ['key' => 'posisi', 'label' => 'Posisi / Jabatan', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => 'Software Engineer'],
            ['key' => 'departemen', 'label' => 'Departemen', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => 'Teknologi Informasi'],
            ['key' => 'tipe_karyawan', 'label' => 'Tipe Karyawan', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => 'Karyawan Tetap (PKWTT)'],
            ['key' => 'gaji', 'label' => 'Gaji Pokok', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => 'Rp 5.000.000'],
            ['key' => 'benefit', 'label' => 'Tunjangan & Benefit', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => 'BPJS Kesehatan, Tunjangan Transport'],
            ['key' => 'tanggal_masuk', 'label' => 'Tanggal Bergabung', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => '01 Januari 2027'],
            ['key' => 'tanggal_akhir_kontrak', 'label' => 'Tanggal Akhir Kontrak', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => '31 Desember 2027'],
            ['key' => 'lokasi_kerja', 'label' => 'Lokasi Kerja', 'category' => 'PEKERJAAN & KOMPENSASI', 'example' => 'Kantor Pusat Jakarta'],
            ['key' => 'nomor_surat', 'label' => 'Nomor Surat', 'category' => 'SURAT & PERUSAHAAN', 'example' => 'OL/2026/12/0008'],
            ['key' => 'nama_perusahaan', 'label' => 'Nama Perusahaan', 'category' => 'SURAT & PERUSAHAAN', 'example' => 'PT Autentik Karya Analitika'],
            ['key' => 'batas_respon', 'label' => 'Batas Waktu Respon', 'category' => 'SURAT & PERUSAHAAN', 'example' => '30 Desember 2026, 17:00 WIB'],
        ];
    }

    public function render()
    {
        return view('livewire.admin.offering-letter-template.editor')
            ->layout('layouts.app');
    }
}
