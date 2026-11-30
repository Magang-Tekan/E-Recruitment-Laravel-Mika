<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicantProfile extends Model
{
    protected $table = 'applicant_profile';

    // Fillable disesuaikan dengan kolom di database
    protected $fillable = [
        'user_id', 'nik', 'full_name', 'gender', 'birth_place',
        'birth_date', 'phone', 'address', 'ktp_address', 'ktp_city', 'ktp_province', 'city', 'province',
        'photo', 'npwp', 'child_sequence', 'total_siblings', 'marital_status',
        'marriage_date', 'ethnicity', 'nationality', 'driving_licenses',
        'daily_transportation', 'work_distance_km',
        'about_me', 'generated_cv_url', 'cv_file_path', 'cv_file_name',
        'religion', 'postal_code', 'blood_type',
        'health_answers', 'other_answers', 'self_concept',
        'domicile_same_as_ktp',
    ];

    protected function casts(): array
    {
        return [
            'driving_licenses' => 'array',
            'health_answers' => 'array',
            'other_answers' => 'array',
            'self_concept' => 'array',
            'marriage_date' => 'date',
            'birth_date' => 'date',
            'work_distance_km' => 'float',
            'domicile_same_as_ktp' => 'boolean',
        ];
    }

    protected $appends = ['cv_url', 'cv_file_url', 'cv_preview_url', 'photo_url', 'short_city', 'short_ktp_city', 'display_city', 'display_ktp_city', 'formatted_location'];

    public function getShortCityAttribute(): string
    {
        if (empty($this->city)) {
            return '';
        }
        $clean = preg_replace('/^(KABUPATEN|KOTA|KAB\.|KOTAMADYA)\s+/i', '', trim($this->city));
        return ucwords(strtolower(trim($clean)));
    }

    public function getShortKtpCityAttribute(): string
    {
        if (empty($this->ktp_city)) {
            return '';
        }
        $clean = preg_replace('/^(KABUPATEN|KOTA|KAB\.|KOTAMADYA)\s+/i', '', trim($this->ktp_city));
        return ucwords(strtolower(trim($clean)));
    }

    public function getDisplayCityAttribute(): string
    {
        if (empty($this->city)) {
            return '';
        }
        $name = trim(ucwords(strtolower($this->city)));
        $name = preg_replace('/^Kotamadya\s+/i', 'Kota ', $name);
        return preg_replace('/^(Kabupaten|Kab\.?)\s+/i', 'Kab. ', $name);
    }

    public function getDisplayKtpCityAttribute(): string
    {
        if (empty($this->ktp_city)) {
            return '';
        }
        $name = trim(ucwords(strtolower($this->ktp_city)));
        $name = preg_replace('/^Kotamadya\s+/i', 'Kota ', $name);
        return preg_replace('/^(Kabupaten|Kab\.?)\s+/i', 'Kab. ', $name);
    }

    public function getFormattedLocationAttribute(): string
    {
        $dom = $this->display_city;
        $ktp = $this->display_ktp_city;
        if (empty($dom)) {
            return '';
        }
        if (!empty($ktp) && strcasecmp($dom, $ktp) !== 0) {
            return "{$dom} (KTP: {$ktp})";
        }
        return $dom;
    }

    /**
     * Deteksi data domisili yang meragukan: pelamar mengaku jaraknya dekat (<= 10 km)
     * ke tempat kerja, tetapi kota domisili berbeda dengan lokasi penempatan lowongan.
     * Mengembalikan array kosong jika tidak ada keanehan.
     */
    public function domicileDistanceMismatch(?\App\Models\Job $job): array
    {
        $distance = $this->work_distance_km;
        $domicileCity = trim((string) $this->city);

        if (! $job || $distance === null || $distance > 10 || $domicileCity === '') {
            return [];
        }

        $normalize = function (?string $place): string {
            $place = strtolower(trim((string) $place));
            $place = preg_replace('/[^a-z0-9]+/', ' ', $place);
            $place = preg_replace('/\b(kota|kabupaten|kab|kotamadya)\b/', ' ', $place);

            return trim(preg_replace('/\s+/', ' ', $place));
        };

        $domicile = $normalize($domicileCity);
        $jobPlaces = array_filter([
            $job->location,
            $job->company?->city,
        ]);

        $jobCities = array_filter(array_map($normalize, $jobPlaces));

        if ($domicile === '' || empty($jobCities)) {
            return [];
        }

        foreach ($jobCities as $jobCity) {
            if (str_contains($jobCity, $domicile) || str_contains($domicile, $jobCity)) {
                return [];
            }
        }

        return [
            'distance' => (float) $distance,
            'domicile_city' => $this->display_city ?: $domicileCity,
            'job_location' => $job->location ?: $job->company?->city,
        ];
    }

    /**
     * Foto profil dianggap terisi hanya jika pelamar mengunggahnya sendiri.
     * Avatar bawaan Google berupa URL eksternal tidak dihitung sebagai foto formal.
     */
    public function hasUploadedPhoto(): bool
    {
        return ! empty($this->photo)
            && ! \Illuminate\Support\Str::startsWith($this->photo, ['http://', 'https://']);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        // 1. Uploaded photo on applicant profile
        if (! empty($this->photo)) {
            return \Illuminate\Support\Str::startsWith($this->photo, ['http://', 'https://'])
                ? $this->photo
                : asset('storage/' . $this->photo);
        }

        // 2. Default email avatar / Google OAuth avatar from user account
        $avatar = $this->user?->avatar;
        if (! empty($avatar)) {
            return \Illuminate\Support\Str::startsWith($avatar, ['http://', 'https://'])
                ? $avatar
                : asset('storage/' . $avatar);
        }

        return null;
    }

    public function getCvFileUrlAttribute(): ?string
    {
        return $this->cv_file_path ? asset('storage/' . $this->cv_file_path) : null;
    }

    /**
     * URL preview CV yang sekaligus memuat nama file asli pada URL,
     * sehingga hasil unduhan dari preview memakai nama file yang diunggah.
     */
    public function getCvPreviewUrlAttribute(): ?string
    {
        if (! $this->cv_file_path) {
            return null;
        }

        $name = $this->cv_file_name
            ?: 'CV ' . ($this->full_name ?: 'Pelamar') . '.' . pathinfo($this->cv_file_path, PATHINFO_EXTENSION);
        $name = trim(preg_replace('/[\\\\\/:*?"<>|]+/', '-', $name), ' .-');

        return route('cv.preview', [
            'profile' => $this->id,
            'filename' => $name ?: 'CV.pdf',
        ]);
    }

    public function getCvUrlAttribute(): ?string
    {
        if ($this->cv_file_path) {
            return asset('storage/' . $this->cv_file_path);
        }
        if ($this->generated_cv_url) {
            return $this->generated_cv_url;
        }
        return route('profile.cv.preview');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function jobApplications()
    {
        return $this->hasMany(JobApplication::class, 'profile_id');
    }

    public function organizations()
    {
        return $this->hasMany(Organization::class, 'profile_id');
    }

    public function educations()
    {
        return $this->hasMany(Education::class, 'profile_id');
    }

    /**
     * Separate the latest graduated education from any ongoing study record.
     *
     * @return array{graduated: ?Education, ongoing: ?Education}
     */
    public function resolveEducationSummary(): array
    {
        $educations = $this->relationLoaded('educations')
            ? $this->educations
            : $this->educations()->get();

        $graduated = $educations
            ->filter(fn (Education $edu) => !$edu->isOngoing())
            ->sortByDesc(fn (Education $edu) => [(int) $edu->end_year, (int) $edu->start_year, (int) $edu->id])
            ->first();

        $ongoing = $educations
            ->filter(fn (Education $edu) => $edu->isOngoing())
            ->sortByDesc(fn (Education $edu) => [(int) $edu->start_year, (int) $edu->id])
            ->first();

        return [
            'graduated' => $graduated,
            'ongoing'   => $ongoing,
        ];
    }

    public function workExperiences()
    {
        return $this->hasMany(WorkExperience::class, 'profile_id');
    }

    public function achievements()
    {
        return $this->hasMany(Achievement::class, 'profile_id');
    }

    public function certifications()
    {
        return $this->hasMany(Certification::class, 'profile_id');
    }

    public function trainings()
    {
        return $this->hasMany(Training::class, 'profile_id');
    }

    public function skills()
    {
        return $this->hasMany(Skill::class, 'profile_id');
    }

    public function computerSkills()
    {
        return $this->hasMany(Skill::class, 'profile_id')->where('category', 'computer');
    }

    public function generalSkills()
    {
        return $this->hasMany(Skill::class, 'profile_id')->where(function ($q) {
            $q->where('category', 'general')->orWhereNull('category');
        });
    }

    public function socialMedias()
    {
        return $this->hasMany(SocialMedia::class, 'profile_id');
    }

    public function languages()
    {
        return $this->hasMany(Language::class, 'profile_id');
    }

    public function jobPreference()
    {
        return $this->hasOne(ApplicantJobPreference::class, 'applicant_profile_id');
    }

    public function family()
    {
        return $this->hasOne(ApplicantFamily::class, 'applicant_profile_id');
    }

    /**
     * Internal cache for section statuses during a single request lifecycle
     */
    protected ?array $cachedSectionStatuses = null;

    public function clearSectionStatusesCache(): void
    {
        $this->cachedSectionStatuses = null;
    }

    /**
     * Get section completion status map
     */
    public function getSectionStatusesAttribute(): array
    {
        if ($this->cachedSectionStatuses !== null) {
            return $this->cachedSectionStatuses;
        }

        return $this->cachedSectionStatuses = [
            'pribadi' => ! empty($this->nik) && ! empty($this->full_name) && ! empty($this->phone) && ! empty($this->address) && ! empty($this->marital_status),
            'foto' => $this->hasUploadedPhoto(),
            'cv' => ! empty($this->cv_file_path) || ! empty($this->generated_cv_url),
            'keluarga' => $this->isFamilyComplete(),
            'pendidikan' => ($this->relationLoaded('educations') ? $this->educations->isNotEmpty() : $this->educations()->exists())
                || ($this->relationLoaded('certifications') ? $this->certifications->isNotEmpty() : $this->certifications()->exists())
                || ($this->relationLoaded('trainings') ? $this->trainings->isNotEmpty() : $this->trainings()->exists()),
            'bahasa' => $this->relationLoaded('languages') ? $this->languages->isNotEmpty() : $this->languages()->exists(),
            'skill' => $this->relationLoaded('skills') ? $this->skills->isNotEmpty() : $this->skills()->exists(),
            'pengalaman' => $this->relationLoaded('workExperiences') ? $this->workExperiences->isNotEmpty() : $this->workExperiences()->exists(),
            'organisasi' => $this->relationLoaded('organizations') ? $this->organizations->isNotEmpty() : $this->organizations()->exists(),
            'prestasi' => $this->relationLoaded('achievements') ? $this->achievements->isNotEmpty() : $this->achievements()->exists(),
            'organisasi_prestasi' => ($this->relationLoaded('organizations') ? $this->organizations->isNotEmpty() : $this->organizations()->exists())
                || ($this->relationLoaded('achievements') ? $this->achievements->isNotEmpty() : $this->achievements()->exists()),
            'data_tambahan' => $this->isDataTambahanComplete(),
            'social_media' => $this->relationLoaded('socialMedias') ? $this->socialMedias->isNotEmpty() : $this->socialMedias()->exists(),
        ];
    }

    /**
     * Check whether the mandatory family data is completely filled out.
     * Requires birth order, parents' details, and at least one emergency contact.
     */
    public function isFamilyComplete(): bool
    {
        if (empty($this->child_sequence) || empty($this->total_siblings)) {
            return false;
        }

        $family = $this->relationLoaded('family') ? $this->family : $this->family()->first();
        if (! $family) {
            return false;
        }

        $members = is_array($family->family_members) ? $family->family_members : [];
        $membersByRelation = collect($members)->keyBy('relation');

        $requiredFields = ['name', 'birth_date', 'birth_place', 'education', 'occupation'];

        // Kakak & Adik wajib lengkap sesuai jumlah saudara
        $childSequence = (int) $this->child_sequence;
        $totalSiblings = (int) $this->total_siblings;
        $requiredRelations = ['Ayah', 'Ibu'];
        for ($i = 1; $i < $childSequence; $i++) {
            $requiredRelations[] = 'Kakak ' . $i;
        }
        for ($i = 1; $i <= $totalSiblings - $childSequence; $i++) {
            $requiredRelations[] = 'Adik ' . $i;
        }

        foreach ($requiredRelations as $relation) {
            $member = $membersByRelation->get($relation);
            if (! is_array($member)) {
                return false;
            }
            foreach ($requiredFields as $field) {
                if (empty(trim((string) ($member[$field] ?? '')))) {
                    return false;
                }
            }
        }

        $contacts = $family->emergency_contacts ?? [];
        foreach (['same_house', 'diff_house'] as $group) {
            foreach (($contacts[$group] ?? []) as $contact) {
                if (! empty(trim((string) ($contact['name'] ?? ''))) && ! empty(trim((string) ($contact['phone'] ?? '')))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if data tambahan is completely filled out
     */
    public function isDataTambahanComplete(): bool
    {
        if (empty($this->health_answers) || empty($this->other_answers)) {
            return false;
        }

        // Validasi Konsep Diri (minimal 1 kelebihan dan 1 kekurangan diisi)
        if (!empty($this->self_concept)) {
            $strengths = array_filter($this->self_concept['strengths'] ?? [], fn($v) => !empty(trim((string)$v)));
            $weaknesses = array_filter($this->self_concept['weaknesses'] ?? [], fn($v) => !empty(trim((string)$v)));
            if (count($strengths) < 1 || count($weaknesses) < 1) {
                return false;
            }
        } else {
            return false;
        }

        $h = $this->health_answers;
        $healthKeys = ['smoking', 'alcohol', 'hospitalized', 'allergy', 'ongoing_treatment', 'infectious_disease', 'disease_history'];
        foreach ($healthKeys as $k) {
            if (!isset($h[$k]['is_yes']) || $h[$k]['is_yes'] === null) {
                return false;
            }
            if ($h[$k]['is_yes'] === true && empty(trim($h[$k]['detail'] ?? ''))) {
                return false;
            }
        }

        $o = $this->other_answers;
        $readyKeys = ['business_trip_ready', 'mutation_position_ready', 'mutation_group_ready', 'relocation_city_ready'];
        foreach ($readyKeys as $rk) {
            if (empty($o[$rk])) {
                return false;
            }
        }

        $yesNoKeys = ['crime_involvement', 'custody', 'other_applications', 'internal_relations', 'previously_applied'];
        foreach ($yesNoKeys as $yk) {
            if (!isset($o[$yk]['is_yes']) || $o[$yk]['is_yes'] === null) {
                return false;
            }
            if ($o[$yk]['is_yes'] === true && empty(trim($o[$yk]['detail'] ?? ''))) {
                return false;
            }
        }

        $textKeys = ['free_time_activity', 'reason_applying_company', 'reason_applying_position', 'vacancy_source', 'ready_to_work', 'expected_salary', 'expected_benefits'];
        foreach ($textKeys as $tk) {
            if (empty(trim($o[$tk] ?? ''))) {
                return false;
            }
        }

        if (empty($o['statement_agreed'])) {
            return false;
        }

        return true;
    }

    /**
     * Check whether all mandatory profile data are complete
     */
    public function getIsMandatoryCompleteAttribute(): bool
    {
        $statuses = $this->section_statuses;
        return ! empty($statuses['pribadi'])
            && ! empty($statuses['foto'])
            && ! empty($statuses['cv'])
            && ! empty($statuses['keluarga'])
            && ! empty($statuses['pendidikan'])
            && ! empty($statuses['bahasa'])
            && ! empty($statuses['skill'])
            && ! empty($statuses['data_tambahan']);
    }

    /**
     * Calculate mandatory profile completion percentage (0 - 80%)
     */
    public function getMandatoryCompletionPercentageAttribute(): int
    {
        $statuses = $this->section_statuses;
        $mandatoryWeights = [
            'pribadi'       => 10,
            'foto'          => 5,
            'cv'            => 15,
            'keluarga'      => 10,
            'pendidikan'    => 15,
            'bahasa'        => 5,
            'skill'         => 10,
            'data_tambahan' => 10,
        ];

        $total = 0;
        foreach ($mandatoryWeights as $key => $weight) {
            if (! empty($statuses[$key])) {
                $total += $weight;
            }
        }

        return $total;
    }

    /**
     * Get count of completed mandatory profile sections
     */
    public function getMandatoryCompletedCountAttribute(): int
    {
        $statuses = $this->section_statuses;
        $mandatoryKeys = ['pribadi', 'foto', 'cv', 'keluarga', 'pendidikan', 'bahasa', 'skill', 'data_tambahan'];
        
        $completedCount = 0;
        foreach ($mandatoryKeys as $key) {
            if (! empty($statuses[$key])) {
                $completedCount++;
            }
        }

        return $completedCount;
    }

    /**
     * Get list of uncompleted mandatory profile section labels
     */
    public function getMissingMandatorySectionsAttribute(): array
    {
        $statuses = $this->section_statuses;
        $labels = [
            'pribadi'       => __('Data Pribadi'),
            'foto'          => __('Foto Profil'),
            'cv'            => __('Unggah Dokumen CV'),
            'keluarga'      => __('Data Keluarga'),
            'pendidikan'    => __('Riwayat Pendidikan'),
            'bahasa'        => __('Kemampuan Berbahasa'),
            'skill'         => __('Kemampuan Teknis & Komputer'),
            'data_tambahan' => __('Data Tambahan'),
        ];

        $missing = [];
        foreach ($labels as $key => $label) {
            if (empty($statuses[$key])) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * Parse numeric salary from plain number or formatted string (e.g. "Rp 10.000.000", "7000000", "Rp 6.000.000 - Rp 7.500.000")
     */
    public static function parseSalaryNumber($val): ?float
    {
        if (empty($val)) {
            return null;
        }
        $val = trim((string) $val);

        if (is_numeric($val)) {
            return (float) $val;
        }

        if (preg_match('/(?:rp\.?\s*)?(\d{1,3}(?:\.\d{3})+|\d{4,})/i', $val, $matches)) {
            $clean = str_replace('.', '', $matches[1]);
            if (is_numeric($clean) && (float) $clean > 0) {
                return (float) $clean;
            }
        }

        $digits = preg_replace('/[^\d]/', '', $val);
        if (!empty($digits) && (float) $digits > 0) {
            return (float) $digits;
        }

        return null;
    }

    /**
     * Format a salary value into standard Indonesian Rupiah "Rp X.XXX.XXX"
     */
    public static function formatSalaryString($val): string
    {
        $num = static::parseSalaryNumber($val);
        if ($num !== null && $num > 0) {
            return 'Rp ' . number_format($num, 0, ',', '.');
        }
        return (string) $val;
    }

    /**
     * Rapikan teks gaji hasil sinkronisasi agar nominal tidak menumpuk,
     * mis. "Rp 9.000.000 Rp 9.000.000 karena banyak" -> "Rp 9.000.000 karena banyak".
     */
    public static function normalizeSalaryText($text): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        $pattern = '/^(rp\.?\s*\d{1,3}(?:\.\d{3})+|rp\.?\s*\d{4,})\s+\1(?=\s|$)/i';
        while (preg_match($pattern, $text)) {
            $text = preg_replace($pattern, '$1', $text);
        }

        return $text;
    }

    /**
     * Calculate total profile completion percentage (0 - 100%)
     */
    public function getCompletionPercentageAttribute(): int
    {
        $statuses = $this->section_statuses;
        $weights = [
            // Data Wajib (80% total)
            'pribadi'             => 10,
            'foto'                => 5,
            'cv'                  => 15,
            'keluarga'            => 10,
            'pendidikan'          => 15,
            'bahasa'              => 5,
            'skill'               => 10,
            'data_tambahan'       => 10,
            // Data Pelengkap (20% total)
            'pengalaman'          => 10,
            'organisasi_prestasi' => 5,
            'social_media'        => 5,
        ];

        $totalPercentage = 0;
        foreach ($weights as $key => $weight) {
            if (! empty($statuses[$key])) {
                $totalPercentage += $weight;
            }
        }

        return min(100, $totalPercentage);
    }
}
