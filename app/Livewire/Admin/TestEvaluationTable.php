<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\TestAttempt;
use App\Models\JobApplication;
use App\Models\Company;
use App\Models\Job;
use App\Models\Test;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Services\AspectEvaluationService;
use App\Livewire\Traits\WithTableSkeleton;

class TestEvaluationTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';
    public $viewMode = 'by_attempt';
    public $companyId = '';
    public $jobId = '';
    public $testId = '';
    public $status = '';
    public $perPage = 10;

    public $sortField = 'id';
    public $sortDirection = 'desc';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingViewMode()
    {
        $this->resetPage();
    }

    public function updatingCompanyId()
    {
        $this->jobId = '';
        $this->resetPage();
    }

    public function updatingJobId()
    {
        $this->resetPage();
    }

    public function updatingTestId()
    {
        $this->resetPage();
    }

    public function updatingStatus($value = null)
    {
        if ($value === 'unfinished_expired') {
            $this->viewMode = 'by_applicant';
        }
        $this->resetPage();
    }

    public function updatingPerPage()
    {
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

    public function resetFilters()
    {
        $this->search = '';
        $this->companyId = '';
        $this->jobId = '';
        $this->testId = '';
        $this->status = '';
        $this->sortField = 'id';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    /**
     * Muat detail satu sesi tes beserta jawaban dan analisis aspek hanya saat modal evaluasi dibuka.
     */
    #[Renderless]
    public function getAttemptDetailPayload(int $attemptId): array
    {
        [$user, $isAdmin, $isRecruiter, $userDeptId, $userPosId, $isDesignatedRecruiter] = $this->resolveUserAccessContext();
        abort_unless($isAdmin || $isRecruiter, 403);

        $attempt = TestAttempt::with([
            'jobApplication.applicantProfile.user',
            'jobApplication.job.tests:id,title,passing_score,is_active',
            'jobApplication.testRecruiter',
            'jobApplication.testAdmin',
            'test.category',
            'answers.question.options',
            'answers.question.subCategory',
            'answers.option',
            'answers.reviewer',
            'discTestResult.discProfile',
            'papiTestResult',
        ])->findOrFail($attemptId);

        if (!$isAdmin && $isRecruiter && $user) {
            $job = $attempt->jobApplication?->job;
            $jobReviewerId = $job?->reviewer_id;
            $jobDeptId     = $job?->department_id ?? $attempt->test?->department_id;
            $jobPosId      = $job?->position_id;

            if ($isDesignatedRecruiter) {
                $hasAccess = ($jobReviewerId && $jobReviewerId == $user->id)
                    || ($userPosId && $jobPosId && $jobPosId == $userPosId);
            } else {
                $hasAccess = ($jobReviewerId && $jobReviewerId == $user->id)
                    || ($userDeptId && $jobDeptId && $jobDeptId == $userDeptId)
                    || ($user->role_id == 2 && !$userDeptId);
            }

            abort_unless($hasAccess, 403);
        }

        $attempt->aspect_evaluation = AspectEvaluationService::calculateAspects($attempt);

        $payload = $attempt->toArray();
        $payload['multi_test_summary'] = $attempt->jobApplication
            ? $attempt->jobApplication->evaluateOnlineTestOutcome(false)
            : null;

        return $payload;
    }

    private function resolveUserAccessContext(): array
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        $isRecruiter = !$isAdmin && $user && ($user->role_id == 2 || strtolower($user->role?->name ?? '') === 'recruiter' || (bool) $user->is_recruiter);
        $userDeptId = $user?->employeeProfile?->department_id;
        $userPosId  = $user?->employeeProfile?->position_id;
        $isDesignatedRecruiter = $user && ((bool) $user->is_recruiter && !$isAdmin && $user->role_id != 2);

        return [$user, $isAdmin, $isRecruiter, $userDeptId, $userPosId, $isDesignatedRecruiter];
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

    /**
     * Terapkan query pencarian lintas nama, NIK, email, lowongan, dan judul tes.
     */
    private function applySearchFilter($query, string $search, bool $isAttemptQuery): void
    {
        $term = trim($search);
        if ($term === '') {
            return;
        }

        $profileRelation = $isAttemptQuery ? 'jobApplication.applicantProfile' : 'applicantProfile';
        $jobRelation     = $isAttemptQuery ? 'jobApplication.job' : 'job';
        $testRelation    = $isAttemptQuery ? 'test' : 'testAttempts.test';

        $query->where(function ($q) use ($term, $profileRelation, $jobRelation, $testRelation) {
            $q->whereHas($profileRelation, function ($p) use ($term) {
                $this->applyLike($p, 'full_name', $term);
                $this->applyOrLike($p, 'nik', $term);
                $p->orWhereHas('user', function ($uq) use ($term) {
                    $this->applyLike($uq, 'email', $term);
                });
            })
            ->orWhereHas($jobRelation, function ($j) use ($term) {
                $this->applyLike($j, 'title', $term);
            })
            ->orWhereHas($testRelation, function ($t) use ($term) {
                $this->applyLike($t, 'title', $term);
            });
        });
    }

    /**
     * Terapkan filter keyword psikotes (DISC / PAPI) pada query Test.
     */
    private function applyTestKeywordMatch($query, array $keywords): void
    {
        $query->where(function ($t) use ($keywords) {
            foreach ($keywords as $idx => $kw) {
                if ($idx === 0) {
                    $this->applyLike($t, 'title', $kw);
                } else {
                    $this->applyOrLike($t, 'title', $kw);
                }
            }
        });
    }

    /**
     * Tambahkan subquery boolean ringan pada TestAttempt agar tabel tidak perlu memuat ribuan baris answers.
     */
    private function applyAttemptTableFlags($query)
    {
        return $query->with([
            'test:id,title,category_id,passing_score',
            'test.category:id,name',
            'discTestResult:id,test_attempt_id,disc_profiles_id',
            'discTestResult.discProfile:id,pattern_code,title',
            'papiTestResult:id,test_attempt_id,is_valid',
        ])->withExists([
            'answers as has_unreviewed_essay' => function ($aq) {
                $aq->whereNull('reviewed_by')
                   ->whereHas('question', fn ($qq) => $qq->where('question_type', 'essay'));
            },
            'answers as has_papi_answer' => function ($aq) {
                $aq->whereHas('question', fn ($qq) => $qq->where('question_type', 'papi_kostick'));
            },
            'answers as has_disc_answer' => function ($aq) {
                $aq->where(function ($sub) {
                    $sub->whereIn('answer_type', ['most', 'least'])
                        ->orWhereHas('question', fn ($qq) => $qq->where('question_type', 'disc'));
                });
            },
        ]);
    }

    /**
     * Filter lamaran yang masih memiliki kewajiban tes belum tuntas (baik masih Reviewed maupun sudah auto-fail lewat tenggat).
     */
    private function applyUnfinishedOrExpiredFilter($query): void
    {
        $query->where(function ($q) {
            $q->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'reviewed'")
              ->orWhereNotNull('test_expired_failed_at');
        })->whereHas('job.tests', function ($jtq) {
            $jtq->where('tests.is_active', true)
                ->whereRaw("NOT EXISTS (
                SELECT 1 FROM test_attempts ta
                WHERE ta.job_application_id = job_applications.id
                  AND ta.test_id = tests.id
                  AND ta.attempt_type = 'applicant'
                  AND ta.deleted_at IS NULL
                  AND ta.status IN ('completed', 'passed', 'failed')
            )");
        });
    }

    /**
     * Batasi query lamaran sesuai hak akses Recruiter yang sedang login.
     */
    private function applyRecruiterApplicationScope($query, $user, $userPosId, $userDeptId, bool $isDesignatedRecruiter, bool $isRecruiter): void
    {
        $query->when($isRecruiter && $user, function ($q) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
            $q->where(function ($sq) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
                $sq->whereHas('job', function ($jq) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
                    if ($isDesignatedRecruiter) {
                        $jq->where(function ($ssq) use ($user, $userPosId) {
                            $ssq->where('reviewer_id', $user->id);
                            if ($userPosId) {
                                $ssq->orWhere('position_id', $userPosId);
                            }
                        });
                    } elseif ($userDeptId) {
                        $jq->where('department_id', $userDeptId);
                    }
                });
                if (!$isDesignatedRecruiter && $userDeptId) {
                    $sq->orWhereHas('testAttempts.test', function ($tq) use ($userDeptId) {
                        $tq->where('department_id', $userDeptId);
                    });
                }
            });
        });
    }

    public function render()
    {
        // Jalankan sinkronisasi tenggat kadaluwarsa maksimal 1x per 60 detik agar search/filter/pagination tidak terbebani.
        if (Cache::add('sync_expired_test_failures_lock', true, 60)) {
            JobApplication::syncExpiredTestFailures();
        }

        [$user, $isAdmin, $isRecruiter, $userDeptId, $userPosId, $isDesignatedRecruiter] = $this->resolveUserAccessContext();

        $companiesQuery = Company::select('id', 'name')->orderBy('name', 'asc');
        if ($isRecruiter && $user) {
            $companiesQuery->whereHas('jobs', function ($jq) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
                if ($isDesignatedRecruiter) {
                    $jq->where(function ($sq) use ($user, $userPosId) {
                        $sq->where('reviewer_id', $user->id);
                        if ($userPosId) {
                            $sq->orWhere('position_id', $userPosId);
                        }
                    });
                } elseif ($userDeptId) {
                    $jq->where('department_id', $userDeptId);
                }
            });
        }
        $companies = $companiesQuery->get();

        $jobsQuery = Job::select('id', 'title', 'company_id')->with('company:id,name')->orderBy('title', 'asc');
        if ($isRecruiter && $user) {
            $jobsQuery->where(function ($sq) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
                if ($isDesignatedRecruiter) {
                    $sq->where('reviewer_id', $user->id);
                    if ($userPosId) {
                        $sq->orWhere('position_id', $userPosId);
                    }
                } elseif ($userDeptId) {
                    $sq->where('department_id', $userDeptId);
                }
            });
        }
        if (!empty($this->companyId)) {
            $jobsQuery->where('company_id', $this->companyId);
        }
        $jobs = $jobsQuery->get();

        $tests = Test::select('id', 'title')->where(function ($q) {
            $q->where('test_type', 'recruitment')
              ->orWhereNull('test_type');
        })->orderBy('title', 'asc')->get();

        $unfinishedExpiredCountQuery = JobApplication::query();
        $this->applyRecruiterApplicationScope($unfinishedExpiredCountQuery, $user, $userPosId, $userDeptId, $isDesignatedRecruiter, $isRecruiter);
        $this->applyUnfinishedOrExpiredFilter($unfinishedExpiredCountQuery);
        $unfinishedExpiredCount = $unfinishedExpiredCountQuery->count();

        if ($this->viewMode === 'by_applicant') {
            $appQuery = JobApplication::with([
                'applicantProfile:id,user_id,full_name,nik,photo',
                'applicantProfile.user:id,email,avatar',
                'job:id,title,company_id,department_id',
                'job.company:id,name',
                'job.department:id,name',
                'job.tests:id,is_active',
                'testAttempts' => function ($tq) {
                    $tq->select([
                        'id', 'job_application_id', 'test_id', 'attempt_type', 'package_id',
                        'started_at', 'finished_at', 'duration',
                        'objective_score', 'essay_score', 'total_score', 'status',
                    ])->where('attempt_type', 'applicant');
                    $this->applyAttemptTableFlags($tq)->orderBy('id', 'asc');
                },
            ]);

            if ($this->status === 'unfinished_expired') {
                $this->applyUnfinishedOrExpiredFilter($appQuery);
            } else {
                $appQuery->whereHas('testAttempts', function ($tq) {
                    $tq->where('attempt_type', 'applicant');
                });
            }

            $this->applyRecruiterApplicationScope($appQuery, $user, $userPosId, $userDeptId, $isDesignatedRecruiter, $isRecruiter);
            $this->applySearchFilter($appQuery, (string) $this->search, false);

            // Filter Perusahaan
            if (!empty($this->companyId)) {
                $appQuery->whereHas('job', function ($j) {
                    $j->where('company_id', $this->companyId);
                });
            }

            // Filter Lowongan
            if (!empty($this->jobId)) {
                $appQuery->where('job_applications.job_id', $this->jobId);
            }

            // Filter Paket Ujian
            if (!empty($this->testId)) {
                $appQuery->whereHas('testAttempts', function ($t) {
                    $t->where('test_id', $this->testId);
                });
            }

            // Filter Status Ujian / Approval
            if (!empty($this->status)) {
                if ($this->status === 'needs_grading') {
                    $appQuery->whereHas('testAttempts.answers', function ($a) {
                        $a->whereNull('reviewed_by')
                          ->whereHas('question', fn ($q) => $q->where('question_type', 'essay'));
                    });
                } elseif ($this->status === 'waiting_hr') {
                    $appQuery->where('test_recruiter_approval', 'approved')
                             ->where('test_admin_approval', '!=', 'approved');
                } elseif ($this->status === 'double_approved') {
                    $appQuery->where(function ($sub) {
                        $sub->where(function ($s) {
                            $s->where('test_recruiter_approval', 'approved')
                              ->where('test_admin_approval', 'approved');
                        })->orWhereIn(DB::raw('LOWER(status)'), ['shortlisted', 'interview', 'accepted']);
                    });
                } elseif ($this->status === 'passed') {
                    $appQuery->whereHas('testAttempts', function ($q) {
                        $q->where('status', 'passed');
                    });
                } elseif ($this->status === 'failed') {
                    $appQuery->where(function ($q) {
                        $q->where('status', 'Rejected')
                          ->orWhereHas('testAttempts', function ($tq) {
                              $tq->where('status', 'failed');
                          });
                    });
                } elseif ($this->status === 'disc') {
                    $appQuery->whereHas('testAttempts', function ($tq) {
                        $tq->whereHas('discTestResult')
                           ->orWhereHas('test', fn ($t) => $this->applyTestKeywordMatch($t, ['disc', 'personality']));
                    });
                } elseif ($this->status === 'papi') {
                    $appQuery->whereHas('testAttempts', function ($tq) {
                        $tq->whereHas('papiTestResult')
                           ->orWhereHas('test', fn ($t) => $this->applyTestKeywordMatch($t, ['papi', 'kostick']));
                    });
                } elseif ($this->status === 'psychometric') {
                    $appQuery->whereHas('testAttempts', function ($tq) {
                        $tq->whereHas('discTestResult')
                           ->orWhereHas('papiTestResult')
                           ->orWhereHas('test', fn ($t) => $this->applyTestKeywordMatch($t, ['disc', 'papi', 'kostick', 'personality', 'kepribadian']));
                    });
                } elseif ($this->status === 'in_progress') {
                    $appQuery->whereHas('testAttempts', function ($q) {
                        $q->where('status', 'in_progress');
                    });
                }
            }

            // Sorting
            if ($this->sortField === 'applicant') {
                $appQuery->leftJoin('applicant_profile', 'job_applications.profile_id', '=', 'applicant_profile.id')
                         ->orderBy('applicant_profile.full_name', $this->sortDirection)
                         ->select('job_applications.*');
            } elseif ($this->sortField === 'status') {
                $appQuery->orderBy('job_applications.status', $this->sortDirection);
            } else {
                $appQuery->orderBy('job_applications.id', $this->sortDirection);
            }

            $applications = $appQuery->paginate($this->perPage);
            $attempts = $applications;
        } else {
            $query = TestAttempt::select([
                'test_attempts.id', 'test_attempts.job_application_id', 'test_attempts.test_id',
                'test_attempts.attempt_type', 'test_attempts.package_id', 'test_attempts.started_at', 'test_attempts.finished_at',
                'test_attempts.duration', 'test_attempts.objective_score', 'test_attempts.essay_score',
                'test_attempts.total_score', 'test_attempts.status',
            ])->with([
                'jobApplication.applicantProfile:id,user_id,full_name,nik,photo',
                'jobApplication.applicantProfile.user:id,email,avatar',
                'jobApplication.job:id,title,company_id,department_id',
                'jobApplication.job.company:id,name',
                'jobApplication.job.tests:id,is_active',
                'jobApplication.testAttempts:id,job_application_id,test_id,status',
            ]);
            $this->applyAttemptTableFlags($query)
            ->where('test_attempts.attempt_type', 'applicant')
            ->when($isRecruiter && $user, function ($q) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
                $q->where(function ($sq) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
                    $sq->whereHas('jobApplication.job', function ($jq) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
                        if ($isDesignatedRecruiter) {
                            $jq->where(function ($ssq) use ($user, $userPosId) {
                                $ssq->where('reviewer_id', $user->id);
                                if ($userPosId) {
                                    $ssq->orWhere('position_id', $userPosId);
                                }
                            });
                        } elseif ($userDeptId) {
                            $jq->where('department_id', $userDeptId);
                        }
                    });
                    if (!$isDesignatedRecruiter && $userDeptId) {
                        $sq->orWhereHas('test', function ($tq) use ($userDeptId) {
                            $tq->where('department_id', $userDeptId);
                        });
                    }
                });
            });

            $this->applySearchFilter($query, (string) $this->search, true);

            // Filter Perusahaan
            if (!empty($this->companyId)) {
                $query->whereHas('jobApplication.job', function ($j) {
                    $j->where('company_id', $this->companyId);
                });
            }

            // Filter Lowongan
            if (!empty($this->jobId)) {
                $query->whereHas('jobApplication', function ($j) {
                    $j->where('job_id', $this->jobId);
                });
            }

            // Filter Paket Ujian
            if (!empty($this->testId)) {
                $query->where('test_attempts.test_id', $this->testId);
            }

            // Filter Status Ujian / Hasil Evaluasi
            if (!empty($this->status)) {
                if ($this->status === 'needs_grading') {
                    $query->whereHas('answers', function ($a) {
                        $a->whereNull('reviewed_by')
                          ->whereHas('question', fn ($q) => $q->where('question_type', 'essay'));
                    });
                } elseif ($this->status === 'waiting_hr') {
                    $query->whereHas('jobApplication', function ($jq) {
                        $jq->where('test_recruiter_approval', 'approved')
                           ->where('test_admin_approval', '!=', 'approved');
                    });
                } elseif ($this->status === 'double_approved') {
                    $query->whereHas('jobApplication', function ($jq) {
                        $jq->where(function ($sub) {
                            $sub->where(function ($s) {
                                $s->where('test_recruiter_approval', 'approved')
                                  ->where('test_admin_approval', 'approved');
                            })->orWhereIn(DB::raw('LOWER(status)'), ['shortlisted', 'interview', 'accepted']);
                        });
                    });
                } elseif ($this->status === 'passed') {
                    $query->where('test_attempts.status', 'passed');
                } elseif ($this->status === 'failed') {
                    $query->where(function ($q) {
                        $q->where('test_attempts.status', 'failed')
                          ->orWhereHas('jobApplication', function ($jq) {
                              $jq->where('status', 'Rejected');
                          });
                    })
                    ->whereDoesntHave('discTestResult')
                    ->where(function ($q) {
                        $q->whereDoesntHave('jobApplication')
                          ->orWhereHas('jobApplication', function ($jq) {
                              $jq->whereNotIn(DB::raw('LOWER(status)'), ['shortlisted', 'interview', 'accepted']);
                          });
                    });
                } elseif ($this->status === 'disc') {
                    $query->where(function ($q) {
                        $q->whereHas('discTestResult')
                          ->orWhereHas('test', fn ($t) => $this->applyTestKeywordMatch($t, ['disc', 'personality']));
                    });
                } elseif ($this->status === 'papi') {
                    $query->where(function ($q) {
                        $q->whereHas('papiTestResult')
                          ->orWhereHas('test', fn ($t) => $this->applyTestKeywordMatch($t, ['papi', 'kostick']));
                    });
                } elseif ($this->status === 'psychometric') {
                    $query->where(function ($q) {
                        $q->whereHas('discTestResult')
                          ->orWhereHas('papiTestResult')
                          ->orWhereHas('test', fn ($t) => $this->applyTestKeywordMatch($t, ['disc', 'papi', 'kostick', 'personality', 'kepribadian']));
                    });
                } elseif ($this->status === 'in_progress') {
                    $query->where('test_attempts.status', 'in_progress');
                } else {
                    $query->where('test_attempts.status', $this->status);
                }
            }

            // Filter out orphaned in-progress attempts with no answers when another attempt exists for the same application and test
            $query->where(function ($q) {
                $q->where('test_attempts.status', '!=', 'in_progress')
                  ->orWhereHas('answers')
                  ->orWhereNotExists(function ($sub) {
                      $sub->select(DB::raw(1))
                          ->from('test_attempts as ta2')
                          ->whereColumn('ta2.job_application_id', 'test_attempts.job_application_id')
                          ->whereColumn('ta2.test_id', 'test_attempts.test_id')
                          ->whereNull('ta2.deleted_at')
                          ->where('ta2.id', '!=', DB::raw('test_attempts.id'));
                  });
            });

            // Sorting
            if ($this->sortField === 'applicant') {
                $query->leftJoin('job_applications', 'test_attempts.job_application_id', '=', 'job_applications.id')
                      ->leftJoin('applicant_profile', 'job_applications.profile_id', '=', 'applicant_profile.id')
                      ->orderBy('applicant_profile.full_name', $this->sortDirection)
                      ->select('test_attempts.*');
            } elseif ($this->sortField === 'score') {
                $query->orderBy('test_attempts.total_score', $this->sortDirection);
            } elseif ($this->sortField === 'started_at') {
                $query->orderBy('test_attempts.started_at', $this->sortDirection);
            } elseif ($this->sortField === 'status') {
                $query->orderBy('test_attempts.status', $this->sortDirection);
            } else {
                $query->orderBy('test_attempts.id', $this->sortDirection);
            }

            $attempts = $query->paginate($this->perPage);
        }

        return view('livewire.admin.test-evaluation.table', [
            'viewMode'              => $this->viewMode,
            'perPage'               => $this->perPage,
            'applications'          => $applications ?? null,
            'attempts'              => $attempts,
            'companies'             => $companies,
            'jobs'                  => $jobs,
            'tests'                 => $tests,
            'search'                => $this->search,
            'companyId'             => $this->companyId,
            'jobId'                 => $this->jobId,
            'testId'                => $this->testId,
            'status'                => $this->status,
            'sortField'             => $this->sortField,
            'sortDirection'         => $this->sortDirection,
            'unfinishedExpiredCount' => $unfinishedExpiredCount,
            'isDesignatedRecruiter' => $isDesignatedRecruiter,
            'assignedJobsCount'     => ($isDesignatedRecruiter && $user) ? Job::where(function ($sq) use ($user, $userPosId) {
                $sq->where('reviewer_id', $user->id);
                if ($userPosId) {
                    $sq->orWhere('position_id', $userPosId);
                }
            })->count() : 0,
        ]);
    }
}
