<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\TestAttempt;
use App\Models\Company;
use App\Models\Department;
use App\Models\Test;
use Illuminate\Support\Facades\DB;
use App\Services\AspectEvaluationService;
use App\Livewire\Traits\WithTableSkeleton;

class EmployeeTestEvaluationTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';
    public $companyId = '';
    public $departmentId = '';
    public $employeeType = '';
    public $testId = '';
    public $status = '';
    public $perPage = 10;

    public $sortField = 'id';
    public $sortDirection = 'desc';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCompanyId()
    {
        $this->departmentId = '';
        $this->testId = '';
        $this->resetPage();
    }

    public function updatingDepartmentId()
    {
        $this->resetPage();
    }

    public function updatingEmployeeType()
    {
        $this->resetPage();
    }

    public function updatingTestId()
    {
        $this->resetPage();
    }

    public function updatingStatus()
    {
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
        $this->departmentId = '';
        $this->employeeType = '';
        $this->testId = '';
        $this->status = '';
        $this->sortField = 'id';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    /**
     * Muat detail satu sesi asesmen karyawan beserta jawaban dan analisis aspek hanya saat modal dibuka.
     */
    #[Renderless]
    public function getAttemptDetailPayload(int $attemptId): array
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        abort_unless($isAdmin, 403);

        $attempt = TestAttempt::with([
            'user:id,name',
            'user.employeeProfile:id,user_id,full_name,department_id',
            'user.employeeProfile.department:id,name',
            'test:id,title,passing_score,category_id',
            'answers.question.options',
            'answers.question.subCategory',
            'answers.option',
            'answers.reviewer',
            'discTestResult.discProfile',
            'papiTestResult',
        ])
            ->where('attempt_type', 'employee')
            ->findOrFail($attemptId);

        $attempt->aspect_evaluation = AspectEvaluationService::calculateAspects($attempt);

        return $attempt->toArray();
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
        $companies = Company::select('id', 'name')->orderBy('name', 'asc')->get();

        $departments = Department::select('id', 'name', 'company_id')
            ->with('company:id,name')
            ->when($this->companyId, function ($q) {
                $q->where('company_id', $this->companyId);
            })
            ->orderBy('name', 'asc')
            ->get();

        $tests = Test::select('id', 'title')
            ->where('test_type', 'employee')
            ->when($this->companyId, function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('departments', function ($d) {
                        $d->where('company_id', $this->companyId);
                    })->orWhereHas('department', function ($d) {
                        $d->where('company_id', $this->companyId);
                    });
                });
            })
            ->orderBy('title', 'asc')
            ->get();

        $attemptColumns = [
            'test_attempts.id',
            'test_attempts.test_id',
            'test_attempts.user_id',
            'test_attempts.started_at',
            'test_attempts.finished_at',
            'test_attempts.duration',
            'test_attempts.objective_score',
            'test_attempts.essay_score',
            'test_attempts.total_score',
            'test_attempts.status',
            'test_attempts.attempt_type',
        ];

        $query = TestAttempt::select($attemptColumns)->with([
            'user:id,name,email,nik,avatar',
            'user.employeeProfile:id,user_id,nik,full_name,photo,employee_type,position_title,company_id,department_id,position_id',
            'user.employeeProfile.company:id,name',
            'user.employeeProfile.department:id,name,company_id',
            'user.employeeProfile.department.company:id,name',
            'user.employeeProfile.position:id,name',
            'test:id,title,category_id,department_id,passing_score',
            'test.category:id,name',
            'test.department:id,name,company_id',
            'discTestResult:id,test_attempt_id,disc_profiles_id',
            'discTestResult.discProfile:id,pattern_code,title',
            'papiTestResult:id,test_attempt_id,is_valid',
        ])
        ->where('test_attempts.attempt_type', 'employee');

        // Search Filter (ILIKE pada PostgreSQL + satu subquery users untuk nama/email/NIK/profil)
        $searchTerm = trim((string) $this->search);
        if ($searchTerm !== '') {
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('user', function ($uq) use ($searchTerm) {
                    $uq->where(function ($uSub) use ($searchTerm) {
                        $this->applyLike($uSub, 'name', $searchTerm);
                        $this->applyOrLike($uSub, 'email', $searchTerm);
                        $this->applyOrLike($uSub, 'nik', $searchTerm);
                    })->orWhereHas('employeeProfile', function ($ep) use ($searchTerm) {
                        $this->applyLike($ep, 'full_name', $searchTerm);
                        $this->applyOrLike($ep, 'position_title', $searchTerm);
                        $this->applyOrLike($ep, 'nik', $searchTerm);
                        $ep->orWhereHas('position', function ($pq) use ($searchTerm) {
                            $this->applyLike($pq, 'name', $searchTerm);
                        });
                    });
                })
                ->orWhereHas('test', function ($t) use ($searchTerm) {
                    $this->applyLike($t, 'title', $searchTerm);
                });
            });
        }

        // Filter Perusahaan
        if (!empty($this->companyId)) {
            $query->where(function ($q) {
                $q->whereHas('user.employeeProfile', function ($ep) {
                    $ep->where('company_id', $this->companyId)
                       ->orWhereHas('department', function ($d) {
                           $d->where('company_id', $this->companyId);
                       });
                })->orWhereHas('test', function ($t) {
                    $t->whereHas('departments', function ($d) {
                        $d->where('company_id', $this->companyId);
                    })->orWhereHas('department', function ($d) {
                        $d->where('company_id', $this->companyId);
                    });
                });
            });
        }

        // Filter Departemen
        if (!empty($this->departmentId)) {
            $query->where(function ($q) {
                $q->whereHas('user.employeeProfile', function ($ep) {
                    $ep->where('department_id', $this->departmentId);
                })->orWhereHas('test', function ($t) {
                    $t->whereHas('departments', function ($d) {
                        $d->where('departments.id', $this->departmentId);
                    })->orWhere('department_id', $this->departmentId);
                });
            });
        }

        // Filter Tipe Pegawai (Karyawan vs Magang)
        if (!empty($this->employeeType)) {
            $query->whereHas('user.employeeProfile', function ($ep) {
                $ep->where('employee_type', $this->employeeType);
            });
        }

        // Filter Paket Asesmen
        if (!empty($this->testId)) {
            $query->where('test_attempts.test_id', $this->testId);
        }

        // Filter Status
        if (!empty($this->status)) {
            if ($this->status === 'needs_grading') {
                $query->whereHas('answers', function ($a) {
                    $a->whereNull('reviewed_by')
                      ->whereHas('question', fn ($q) => $q->where('question_type', 'essay'));
                });
            } elseif ($this->status === 'disc') {
                $query->where(function ($q) {
                    $q->whereHas('discTestResult')
                      ->orWhereHas('test', function ($t) {
                          $this->applyLike($t, 'title', 'disc');
                      });
                });
            } else {
                $query->where('test_attempts.status', $this->status);
            }
        }

        // Sorting
        if ($this->sortField === 'employee') {
            $query->leftJoin('users', 'test_attempts.user_id', '=', 'users.id')
                  ->orderBy('users.name', $this->sortDirection);
        } elseif ($this->sortField === 'score') {
            $query->orderBy('test_attempts.total_score', $this->sortDirection);
        } elseif ($this->sortField === 'started_at') {
            $query->orderBy('test_attempts.started_at', $this->sortDirection);
        } else {
            $query->orderBy('test_attempts.id', $this->sortDirection);
        }

        $attempts = $query->paginate($this->perPage);

        return view('livewire.admin.employee-test-evaluation.table', [
            'attempts' => $attempts,
            'companies' => $companies,
            'departments' => $departments,
            'tests' => $tests,
        ]);
    }
}

