<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\JobApplication;
use App\Models\MessageTemplate;
use App\Models\Company;
use App\Models\Job;
use App\Models\Degree;
use App\Models\ApplicantProfile;
use App\Models\ApplicantJobPreference;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Livewire\Traits\WithTableSkeleton;

class ApplicantTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';

    #[Url(as: 'status', except: '')]
    public $statusFilter = '';

    public $jobFilter = '';
    public $companyFilter = '';
    public $cityFilter = '';
    public $degreeFilter = '';
    public $universityFilter = '';
    public array $selectedStatuses = [];
    public array $selectedColumns = ['applicant', 'job', 'applied_at', 'status', 'actions'];
    public $perPage = 10;

    public $sortField = 'id';
    public $sortDirection = 'desc';

    public function mount()
    {
        $status = request()->query('status') ?? request()->query('statusFilter');
        if (!empty($status)) {
            $this->statusFilter = $status;
        }
        $search = request()->query('search');
        if (!empty($search)) {
            $this->search = $search;
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingJobFilter()
    {
        $this->resetPage();
    }

    public function updatingCompanyFilter()
    {
        $this->jobFilter = '';
        $this->resetPage();
    }

    public function updatingCityFilter()
    {
        $this->resetPage();
    }

    public function updatingDegreeFilter()
    {
        $this->resetPage();
    }

    public function updatingUniversityFilter()
    {
        $this->resetPage();
    }

    public function updatingSelectedStatuses()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function setStatusFilter($status = '')
    {
        $this->statusFilter = $status;
        $this->selectedStatuses = [];
        $this->resetPage();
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

    public function resetColumnSelection()
    {
        $this->selectedColumns = ['applicant', 'job', 'applied_at', 'status', 'actions'];
    }

    public function selectAllColumns()
    {
        $this->selectedColumns = ['applicant', 'contact', 'job', 'applied_at', 'status', 'actions'];
    }

    public function resetAllFilters()
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->jobFilter = '';
        $this->companyFilter = '';
        $this->cityFilter = '';
        $this->degreeFilter = '';
        $this->universityFilter = '';
        $this->selectedStatuses = [];
        $this->sortField = 'id';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function resetProfileFilter()
    {
        $this->cityFilter = '';
        $this->degreeFilter = '';
        $this->universityFilter = '';
        $this->resetPage();
    }

    public function clearDegreeFilter()
    {
        $this->degreeFilter = '';
        $this->resetPage();
    }

    public function clearCityFilter()
    {
        $this->cityFilter = '';
        $this->resetPage();
    }

    public function clearUniversityFilter()
    {
        $this->universityFilter = '';
        $this->resetPage();
    }

    /**
     * Muat detail lengkap satu lamaran (profil, pendidikan, pengalaman, riwayat, jadwal) saat tombol Detail diklik.
     */
    #[Renderless]
    public function getApplicationDetailPayload(int $applicationId): array
    {
        [$user, $isAdmin, $isRecruiterOnly, $userDeptId, $userPosId, $isDesignatedRecruiter] = $this->resolveUserAccessContext();
        abort_unless($isAdmin || $isRecruiterOnly, 403);

        $jobScopeCallback = $this->buildJobScopeCallback($user, $userPosId, $userDeptId, $isDesignatedRecruiter, $isRecruiterOnly);

        $applicationQuery = JobApplication::with([
            'job.company',
            'job.department',
            'job.reviewer',
            'job.tests',
            'recruiter',
            'admin',
            'testRecruiter',
            'testAdmin',
            'interviewRecruiter',
            'interviewAdmin',
            'testAttempts.test.category',
            'testAttempts.discTestResult',
            'testAttempts.papiTestResult',
            'applicantProfile.user',
            'applicantProfile.educations',
            'applicantProfile.workExperiences',
            'applicantProfile.organizations',
            'applicantProfile.achievements',
            'applicantProfile.certifications',
            'applicantProfile.trainings',
            'applicantProfile.skills',
            'applicantProfile.socialMedias',
            'applicantProfile.languages',
            'applicantProfile.family',
            'applicantProfile.jobPreference' => fn ($query) => $query->with(ApplicantJobPreference::PREF_RELATIONS),
            'statusHistories.changedBy',
            'interviewSchedules.user',
        ])->whereKey($applicationId);

        if ($isRecruiterOnly) {
            $applicationQuery->whereHas('job', $jobScopeCallback);
        }

        $application = $applicationQuery->firstOrFail();

        return $application->toArray();
    }

    private function resolveUserAccessContext(): array
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        $isRecruiterOnly = $user && !$isAdmin && ($user->role_id == 2 || strtolower($user->role?->name ?? '') === 'recruiter' || (bool) $user->is_recruiter);
        $userDeptId = $user?->employeeProfile?->department_id;
        $userPosId  = $user?->employeeProfile?->position_id;
        $isDesignatedRecruiter = $user && ((bool) $user->is_recruiter && !$isAdmin && $user->role_id != 2);

        return [$user, $isAdmin, $isRecruiterOnly, $userDeptId, $userPosId, $isDesignatedRecruiter];
    }

    private function buildJobScopeCallback($user, $userPosId, $userDeptId, bool $isDesignatedRecruiter, bool $isRecruiterOnly): \Closure
    {
        return function ($query) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter, $isRecruiterOnly) {
            if ($isDesignatedRecruiter && $user) {
                $query->where(function ($sq) use ($user, $userPosId) {
                    $sq->where('reviewer_id', $user->id);
                    if ($userPosId) {
                        $sq->orWhere('position_id', $userPosId);
                    }
                });
            } elseif ($userDeptId) {
                $query->where('department_id', $userDeptId);
            } elseif ($isRecruiterOnly) {
                $query->whereIn(DB::raw('LOWER(status)'), ['open', 'published', 'active', 'draft'])
                      ->where(function ($q) {
                          $q->whereNull('deadline')->orWhere('deadline', '>=', now()->toDateString());
                      });
            }
        };
    }

    private function applyLike($query, string $column, string $term): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $query->where($column, 'ILIKE', '%' . $term . '%');
        } else {
            $query->whereRaw("LOWER({$column}) LIKE ?", ['%' . strtolower($term) . '%']);
        }
    }

    private function applyOrLike($query, string $column, string $term): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $query->orWhere($column, 'ILIKE', '%' . $term . '%');
        } else {
            $query->orWhereRaw("LOWER({$column}) LIKE ?", ['%' . strtolower($term) . '%']);
        }
    }

    public function render()
    {
        if (Cache::add('sync_expired_test_failures_lock', true, 60)) {
            JobApplication::syncExpiredTestFailures();
        }

        [$user, $isAdmin, $isRecruiterOnly, $userDeptId, $userPosId, $isDesignatedRecruiter] = $this->resolveUserAccessContext();
        $jobScopeCallback = $this->buildJobScopeCallback($user, $userPosId, $userDeptId, $isDesignatedRecruiter, $isRecruiterOnly);

        $applications = JobApplication::with([
            'job' => fn ($q) => $q->select([
                    'id', 'company_id', 'department_id', 'reviewer_id',
                    'title', 'employment_type', 'quota', 'test_deadline_days', 'status',
                ])->withCount('acceptedApplications'),
            'job.company:id,name',
            'job.department:id,name',
            'job.tests:id,is_active',
            'testRecruiter:id,name',
            'testAdmin:id,name',
            'interviewRecruiter:id,name',
            'interviewAdmin:id,name',
            'testAttempts:id,job_application_id,test_id,status',
            'offeringLetter',
            'applicantProfile:id,user_id,full_name,nik,phone,photo,city,ktp_city,domicile_same_as_ktp,cv_file_path,cv_file_name,generated_cv_url',
            'applicantProfile.user:id,email,avatar,role_id',
        ])
        ->when($isRecruiterOnly, function ($query) use ($jobScopeCallback) {
            $query->whereHas('job', $jobScopeCallback);
        })
        ->when($this->search, function ($query) {
            $term = trim($this->search);
            $search = strtolower($term);
            $indoStatusMap = [
                'diajukan'     => 'submitted',
                'lolos berkas' => 'reviewed',
                'lolos ujian'  => 'shortlisted',
                'wawancara'    => 'interview',
                'diterima'     => 'accepted',
                'ditolak'      => 'rejected',
                'dibatalkan'   => 'withdrawn',
            ];
            $matchedStatuses = [];
            foreach ($indoStatusMap as $indo => $eng) {
                if (str_contains($indo, $search) || str_contains($search, $indo)) {
                    $matchedStatuses[] = $eng;
                }
            }

            $query->where(function ($q) use ($term, $matchedStatuses) {
                $this->applyLike($q, 'job_applications.status', $term);
                if (!empty($matchedStatuses)) {
                    $q->orWhereIn(DB::raw('LOWER(job_applications.status)'), $matchedStatuses);
                }
                $q->orWhereHas('applicantProfile', function ($apq) use ($term) {
                      $this->applyLike($apq, 'full_name', $term);
                      $this->applyOrLike($apq, 'city', $term);
                      $this->applyOrLike($apq, 'nik', $term);
                      $apq->orWhereHas('user', function ($uq) use ($term) {
                          $this->applyLike($uq, 'email', $term);
                      })
                      ->orWhereHas('educations', function ($eq) use ($term) {
                          $this->applyLike($eq, 'school_name', $term);
                          $this->applyOrLike($eq, 'degree', $term);
                          $this->applyOrLike($eq, 'major', $term);
                      });
                  })
                  ->orWhereHas('job', function ($jq) use ($term) {
                      $this->applyLike($jq, 'title', $term);
                      $jq->orWhereHas('company', function ($cq) use ($term) {
                          $this->applyLike($cq, 'name', $term);
                      });
                  });
            });
        })
        ->when($this->companyFilter, function ($query) {
            $query->whereHas('job', function ($jq) {
                $jq->where('company_id', $this->companyFilter);
            });
        })
        ->when($this->jobFilter, function ($query) {
            $query->where('job_applications.job_id', $this->jobFilter);
        })
        ->when($this->cityFilter, function ($query) {
            $city = trim($this->cityFilter);
            $query->whereHas('applicantProfile', function ($apq) use ($city) {
                $this->applyLike($apq, 'city', $city);
            });
        })
        ->when($this->degreeFilter, function ($query) {
            $val = trim($this->degreeFilter);
            $query->whereHas('applicantProfile.educations', function ($eq) use ($val) {
                $eq->where(function ($sub) use ($val) {
                    if (is_numeric($val)) {
                        $sub->where('degree_id', (int) $val);
                    } else {
                        $matchingDegreeIds = Degree::query()
                            ->tap(fn ($dq) => $this->applyLike($dq, 'name', $val))
                            ->pluck('id')
                            ->toArray();

                        if (!empty($matchingDegreeIds)) {
                            $sub->whereIn('degree_id', $matchingDegreeIds)
                                ->tap(fn ($sq) => $this->applyOrLike($sq, 'degree', $val));
                        } else {
                            $this->applyLike($sub, 'degree', $val);
                        }
                    }
                });
            });
        })
        ->when($this->universityFilter, function ($query) {
            $univ = trim($this->universityFilter);
            $query->whereHas('applicantProfile.educations', function ($eq) use ($univ) {
                $this->applyLike($eq, 'school_name', $univ);
            });
        })
        ->when(!empty($this->selectedStatuses), function ($query) {
            $query->whereIn(DB::raw('LOWER(job_applications.status)'), array_map('strtolower', $this->selectedStatuses));
        })
        ->when($this->statusFilter, function ($query) {
            $val = strtolower($this->statusFilter);
            $indoParamMap = [
                'diajukan'     => 'submitted',
                'lolos_berkas' => 'reviewed',
                'lolos berkas' => 'reviewed',
                'lolos_ujian'  => 'shortlisted',
                'lolos ujian'  => 'shortlisted',
                'wawancara'    => 'interview',
                'diterima'     => 'accepted',
                'ditolak'      => 'rejected',
                'dibatalkan'   => 'withdrawn',
            ];
            if (isset($indoParamMap[$val])) {
                $val = $indoParamMap[$val];
            }
            if (in_array($val, ['need_review', 'pending_review', 'perlu_review'])) {
                $query->whereIn(DB::raw('LOWER(job_applications.status)'), ['applied', 'pending', 'screening', 'submitted', 'partial approved']);
            } elseif ($val === 'reopen_pending') {
                $query->where('job_applications.test_reopen_status', 'pending');
            } else {
                $query->whereRaw('LOWER(job_applications.status) = ?', [$val]);
            }
        })
        ->when($this->sortField === 'position', function ($query) {
            $query->leftJoin('jobs', 'job_applications.job_id', '=', 'jobs.id')
                  ->orderBy('jobs.title', $this->sortDirection)
                  ->select('job_applications.*');
        })
        ->when($this->sortField === 'company', function ($query) {
            $query->leftJoin('jobs', 'job_applications.job_id', '=', 'jobs.id')
                  ->leftJoin('companies', 'jobs.company_id', '=', 'companies.id')
                  ->orderBy('companies.name', $this->sortDirection)
                  ->select('job_applications.*');
        })
        ->when($this->sortField === 'applicant', function ($query) {
            $query->leftJoin('applicant_profile', 'job_applications.profile_id', '=', 'applicant_profile.id')
                  ->orderBy('applicant_profile.full_name', $this->sortDirection)
                  ->select('job_applications.*');
        })
        ->when($this->sortField === 'applied_at', function ($query) {
            $query->orderBy('job_applications.applied_at', $this->sortDirection);
        })
        ->when($this->sortField === 'status', function ($query) {
            $query->orderBy('job_applications.status', $this->sortDirection);
        })
        ->when($this->sortField === 'id' || !in_array($this->sortField, ['position', 'company', 'applicant', 'applied_at', 'status']), function ($query) {
            $query->orderBy('job_applications.id', $this->sortDirection);
        })
        ->paginate($this->perPage);

        // Calculate quick stats counters
        $baseStatsQuery = JobApplication::query()
            ->when($isRecruiterOnly, function ($query) use ($jobScopeCallback) {
                $query->whereHas('job', $jobScopeCallback);
            })
            ->when($this->companyFilter, function ($query) {
                $query->whereHas('job', fn ($q) => $q->where('company_id', $this->companyFilter));
            })
            ->when($this->jobFilter, function ($query) {
                $query->where('job_id', $this->jobFilter);
            });

        $rawStatusCounts = (clone $baseStatsQuery)
            ->select(DB::raw('LOWER(status) as lower_status'), DB::raw('count(*) as count_val'))
            ->groupBy(DB::raw('LOWER(status)'))
            ->pluck('count_val', 'lower_status')
            ->toArray();

        $stats = [
            'total'            => array_sum($rawStatusCounts),
            'submitted'        => $rawStatusCounts['submitted'] ?? 0,
            'partial_approved' => $rawStatusCounts['partial approved'] ?? 0,
            'reviewed'         => $rawStatusCounts['reviewed'] ?? 0,
            'shortlisted'      => $rawStatusCounts['shortlisted'] ?? 0,
            'interview'        => $rawStatusCounts['interview'] ?? 0,
            'accepted'         => $rawStatusCounts['accepted'] ?? 0,
            'rejected'         => $rawStatusCounts['rejected'] ?? 0,
            'withdrawn'        => $rawStatusCounts['withdrawn'] ?? 0,
            'reopen_pending'   => (clone $baseStatsQuery)->where('test_reopen_status', 'pending')->count(),
        ];

        $companiesQuery = Company::select('id', 'name')->orderBy('name');
        if ($isRecruiterOnly) {
            $companiesQuery->whereHas('jobs', $jobScopeCallback);
        }
        $companies = $companiesQuery->get();

        $jobsQuery = Job::select('id', 'title', 'company_id');
        if ($isRecruiterOnly) {
            $jobsQuery->where($jobScopeCallback);
        }
        if ($this->companyFilter) {
            $jobsQuery->where('company_id', $this->companyFilter);
        }
        $jobs = $jobsQuery->orderBy('title')->get();

        $assignedJobsCount = ($isDesignatedRecruiter && $user)
            ? Job::where($jobScopeCallback)->count()
            : 0;

        $degrees = Degree::select('id', 'name', 'rank')->orderBy('rank')->get();
        $availableCities = ApplicantProfile::whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->pluck('city')
            ->map(fn ($c) => trim(ucwords(strtolower($c))))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('livewire.admin.applicants.table', [
            'applications'          => $applications,
            'isRecruiter'           => $isRecruiterOnly,
            'isAdmin'               => $isAdmin,
            'isDesignatedRecruiter' => $isDesignatedRecruiter,
            'assignedJobsCount'     => $assignedJobsCount,
            'perPage'               => $this->perPage,
            'search'                => $this->search,
            'statusFilter'          => $this->statusFilter,
            'companyFilter'         => $this->companyFilter,
            'jobFilter'             => $this->jobFilter,
            'cityFilter'            => $this->cityFilter,
            'degreeFilter'          => $this->degreeFilter,
            'universityFilter'      => $this->universityFilter,
            'degrees'               => $degrees,
            'availableCities'       => $availableCities,
            'companies'             => $companies,
            'jobs'                  => $jobs,
            'stats'                 => $stats,
            'selectedStatuses'      => $this->selectedStatuses,
            'selectedColumns'       => $this->selectedColumns,
            'sortField'             => $this->sortField,
            'sortDirection'         => $this->sortDirection,
            'messageTemplates'      => MessageTemplate::groupedActiveTemplates(),
        ]);
    }
}
