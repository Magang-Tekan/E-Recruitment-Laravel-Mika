<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Company;
use App\Models\Department;
use App\Models\TestCategory;
use App\Models\QuestionBank;
use App\Models\EmployeeTestAccess;
use App\Models\User;
use App\Livewire\Traits\WithTableSkeleton;

class EmployeeTestTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';
    public $companyId = '';
    public $departmentId = '';
    public $categoryId = '';
    public $targetEmployeeType = '';
    public $statusFilter = '';
    public $perPage = 10;

    // Modal Peserta & Token Sesi
    public bool $showAccessModal = false;
    public ?int $accessTestId = null;
    public string $accessSearch = '';
    public string $accessFilter = 'all';
    public int $tokenTtlMinutes = 15;
    public string $blockReasonInput = 'Tidak hadir di kantor — wajib kerjakan di kantor';

    // Bank soal dimuat hanya saat modal Buat/Edit dibuka, bukan di setiap render.
    public bool $questionBankLoaded = false;
    protected ?Test $loadedAccessTest = null;

    public function loadQuestionBank(): void
    {
        $this->questionBankLoaded = true;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCompanyId()
    {
        $this->departmentId = '';
        $this->resetPage();
    }

    public function updatingDepartmentId()
    {
        $this->resetPage();
    }

    public function updatingCategoryId()
    {
        $this->resetPage();
    }

    public function updatingTargetEmployeeType()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->companyId = '';
        $this->departmentId = '';
        $this->categoryId = '';
        $this->targetEmployeeType = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        abort_unless($isAdmin, 403);
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeAdmin();

        $test = Test::where('test_type', 'employee')->findOrFail($id);
        $test->is_active = ! (bool) $test->is_active;
        $test->save();

        session()->flash(
            'update',
            $test->is_active
                ? "Paket asesmen '{$test->title}' berhasil diaktifkan."
                : "Paket asesmen '{$test->title}' berhasil dinonaktifkan."
        );
    }

    public function openAccessModal(int $testId): void
    {
        $this->authorizeAdmin();
        $test = Test::where('test_type', 'employee')
            ->with('departments:id')
            ->findOrFail($testId);

        $this->loadedAccessTest = $test;
        $this->accessTestId = $test->id;
        $this->tokenTtlMinutes = in_array((int) $test->session_token_ttl_minutes, [10, 15], true)
            ? (int) $test->session_token_ttl_minutes
            : 15;
        $this->accessSearch = '';
        $this->accessFilter = 'all';
        $this->showAccessModal = true;
    }

    public function closeAccessModal(): void
    {
        $this->showAccessModal = false;
        $this->accessTestId = null;
        $this->loadedAccessTest = null;
        $this->accessSearch = '';
        $this->accessFilter = 'all';
    }

    public function generateToken(?int $ttlMinutes = null): void
    {
        $this->authorizeAdmin();
        if (! $this->accessTestId) {
            return;
        }

        $test = Test::where('test_type', 'employee')->with('departments:id')->findOrFail($this->accessTestId);
        $ttl = $ttlMinutes ?? $this->tokenTtlMinutes;
        $ttl = in_array((int) $ttl, [10, 15], true) ? (int) $ttl : 15;
        $this->tokenTtlMinutes = $ttl;

        $token = $test->generateSessionToken($ttl);
        $this->loadedAccessTest = $test;
        session()->flash('access_message', "Token sesi baru ({$token}) berlaku {$ttl} menit berhasil dibuat.");
    }

    public function revokeToken(): void
    {
        $this->authorizeAdmin();
        if (! $this->accessTestId) {
            return;
        }

        $test = Test::where('test_type', 'employee')->with('departments:id')->findOrFail($this->accessTestId);
        $test->update([
            'session_token'            => null,
            'session_token_expires_at' => null,
        ]);
        $this->loadedAccessTest = $test;

        session()->flash('access_message', 'Token sesi berhasil dicabut.');
    }

    public function setEmployeeAttendance(int $userId, string $status): void
    {
        $this->authorizeAdmin();
        if (! $this->accessTestId) {
            return;
        }

        if (! in_array($status, [EmployeeTestAccess::ATTENDANCE_PENDING, EmployeeTestAccess::ATTENDANCE_PRESENT, EmployeeTestAccess::ATTENDANCE_ABSENT], true)) {
            return;
        }

        $test = Test::where('test_type', 'employee')->with('departments:id')->findOrFail($this->accessTestId);
        $this->loadedAccessTest = $test;
        $isBlocked = $status === EmployeeTestAccess::ATTENDANCE_ABSENT;
        $reason = $isBlocked ? (trim($this->blockReasonInput) ?: 'Tidak hadir di kantor — wajib kerjakan di kantor') : null;

        EmployeeTestAccess::updateOrCreate(
            ['test_id' => $test->id, 'user_id' => $userId],
            [
                'attendance_status' => $status,
                'is_blocked'        => $isBlocked,
                'block_reason'      => $reason,
                'updated_by'        => auth()->id(),
            ]
        );
    }

    public function toggleEmployeeBlock(int $userId, ?string $reason = null): void
    {
        $this->authorizeAdmin();
        if (! $this->accessTestId) {
            return;
        }

        $test = Test::where('test_type', 'employee')->with('departments:id')->findOrFail($this->accessTestId);
        $this->loadedAccessTest = $test;
        $existing = EmployeeTestAccess::where('test_id', $test->id)
            ->where('user_id', $userId)
            ->first();

        $nextBlocked = ! (bool) ($existing?->is_blocked ?? false);
        $nextStatus = $nextBlocked
            ? EmployeeTestAccess::ATTENDANCE_ABSENT
            : EmployeeTestAccess::ATTENDANCE_PRESENT;

        EmployeeTestAccess::updateOrCreate(
            ['test_id' => $test->id, 'user_id' => $userId],
            [
                'attendance_status' => $nextStatus,
                'is_blocked'        => $nextBlocked,
                'block_reason'      => $nextBlocked
                    ? (trim((string) ($reason ?? $this->blockReasonInput)) ?: 'Akses tes dinonaktifkan oleh HR/Admin')
                    : null,
                'updated_by'        => auth()->id(),
            ]
        );
    }

    public function render()
    {
        $companies = Company::query()->select('id', 'name')->orderBy('name', 'asc')->get();
        $companiesById = $companies->keyBy('id');
        $departments = Department::query()
            ->select('id', 'name', 'company_id')
            ->orderBy('name', 'asc')
            ->get()
            ->each(function (Department $dept) use ($companiesById) {
                $dept->setRelation('company', $companiesById->get($dept->company_id));
            });
        $filterDepartments = $this->companyId
            ? $departments->where('company_id', (int) $this->companyId)->values()
            : $departments;

        $categories = TestCategory::query()->select('id', 'name')->orderBy('name', 'asc')->get();

        // Muat bank soal hanya saat modal Buat/Edit dibuka (atau saat validasi gagal dan modal
        // otomatis terbuka). Setelah render, flag direset agar render berikutnya ringan lagi.
        $questionBankNeeded = ! $this->showAccessModal
            && ($this->questionBankLoaded || $this->getErrorBag()->isNotEmpty());

        $allQuestions = $questionBankNeeded
            ? QuestionBank::query()
                ->select('id', 'category_id', 'question', 'question_type', 'points')
                ->with('category:id,name')
                ->orderBy('category_id', 'asc')
                ->orderBy('id', 'asc')
                ->get()
            : collect();

        $this->questionBankLoaded = false;

        // Saat modal Peserta & Token terbuka, soal tidak perlu dimuat ulang: detail/edit tertutup.
        // Relasi company, department, dan category di-hydrate dari master di atas tanpa query ulang.
        $testRelations = [
            'departments:id,name,company_id',
        ];
        if (! $this->showAccessModal) {
            $testRelations[] = 'questions:id,question,question_type,points';
        }

        $categoriesById = $categories->keyBy('id');
        $departmentsById = $departments->keyBy('id');

        $tests = Test::with($testRelations)
            ->withCount([
                'questions',
                'attempts',
                'departments',
                'employeeAccesses as blocked_employees_count' => fn ($q) => $q->where('is_blocked', true),
            ])
            ->where('test_type', 'employee')
            ->when($this->search, function ($query) {
                $search = strtolower(trim($this->search));
                $query->whereRaw('LOWER(title) LIKE ?', ['%' . $search . '%']);
            })
            ->when($this->companyId, function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('departments', function ($d) {
                        $d->where('company_id', $this->companyId);
                    })->orWhereHas('department', function ($d) {
                        $d->where('company_id', $this->companyId);
                    });
                });
            })
            ->when($this->departmentId, function ($query) {
                if ($this->departmentId === 'all') {
                    $query->whereDoesntHave('departments')
                          ->whereNull('department_id');
                } else {
                    $query->where(function ($q) {
                        $q->whereHas('departments', function ($d) {
                            $d->where('departments.id', $this->departmentId);
                        })->orWhere('department_id', $this->departmentId);
                    });
                }
            })
            ->when($this->categoryId, function ($query) {
                $query->where('category_id', $this->categoryId);
            })
            ->when($this->targetEmployeeType, function ($query) {
                $query->where('target_employee_type', $this->targetEmployeeType);
            })
            ->when($this->statusFilter !== '', function ($query) {
                if ($this->statusFilter === 'active') {
                    $query->where('is_active', true);
                } elseif ($this->statusFilter === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderBy('id', 'desc')
            ->paginate($this->perPage);

        $tests->getCollection()->each(function (Test $test) use ($categoriesById, $departmentsById, $companiesById) {
            $test->setRelation('category', $categoriesById->get($test->category_id));
            $test->setRelation('department', $test->department_id ? $departmentsById->get($test->department_id) : null);
            $test->departments->each(function (Department $dept) use ($companiesById) {
                $dept->setRelation('company', $companiesById->get($dept->company_id));
            });
        });

        $accessTest = null;
        $accessEmployees = collect();
        $accessRecords = collect();
        $accessAttempts = collect();

        if ($this->showAccessModal && $this->accessTestId) {
            $accessTest = $this->loadedAccessTest
                ?? $tests->getCollection()->firstWhere('id', $this->accessTestId)
                ?? Test::where('test_type', 'employee')->with('departments:id')->find($this->accessTestId);

            if ($accessTest) {
                $accessRecords = EmployeeTestAccess::where('test_id', $accessTest->id)
                    ->get(['id', 'test_id', 'user_id', 'attendance_status', 'is_blocked', 'block_reason'])
                    ->keyBy('user_id');

                $accessAttempts = TestAttempt::where('test_id', $accessTest->id)
                    ->where('attempt_type', 'employee')
                    ->orderBy('id', 'asc')
                    ->get(['id', 'user_id', 'status'])
                    ->keyBy('user_id');

                $employees = $accessTest->eligibleEmployeesQuery()
                    ->leftJoin('departments', 'departments.id', '=', 'employee_profiles.department_id')
                    ->select([
                        'users.id',
                        'users.name',
                        'users.email',
                        'employee_profiles.full_name as emp_full_name',
                        'employee_profiles.nik as emp_nik',
                        'departments.name as emp_department_name',
                    ])
                    ->distinct()
                    ->when($this->accessSearch !== '', function ($q) {
                        $term = '%' . strtolower(trim($this->accessSearch)) . '%';
                        $q->where(function ($sub) use ($term) {
                            $sub->whereRaw('LOWER(users.name) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(users.email) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(employee_profiles.full_name) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(employee_profiles.nik) LIKE ?', [$term]);
                        });
                    })
                    ->orderBy('users.name', 'asc')
                    ->get();

                $accessEmployees = $employees->filter(function (User $emp) use ($accessRecords) {
                    $rec = $accessRecords->get($emp->id);
                    $status = $rec?->attendance_status ?? EmployeeTestAccess::ATTENDANCE_PENDING;
                    $blocked = (bool) ($rec?->is_blocked ?? false);

                    return match ($this->accessFilter) {
                        'present' => $status === EmployeeTestAccess::ATTENDANCE_PRESENT && ! $blocked,
                        'absent'  => $status === EmployeeTestAccess::ATTENDANCE_ABSENT,
                        'blocked' => $blocked,
                        default   => true,
                    };
                })->values();
            }
        }

        // Data untuk modal (detail/edit/hapus) dikirim sekali sebagai map id => data ringkas,
        // bukan json_encode($test) berulang di setiap tombol aksi.
        $testsById = $tests->getCollection()->mapWithKeys(function (Test $test) {
            return [$test->id => [
                'id'                     => $test->id,
                'title'                  => $test->title,
                'category_id'            => $test->category_id,
                'category'               => $test->category ? ['name' => $test->category->name] : null,
                'target_employee_type'   => $test->target_employee_type,
                'duration_minutes'       => $test->duration_minutes,
                'passing_score'          => $test->passing_score,
                'total_questions'        => $test->total_questions,
                'is_random'              => (bool) $test->is_random,
                'is_active'              => (bool) $test->is_active,
                'require_session_token'  => (bool) $test->require_session_token,
                'session_token_ttl_minutes' => $test->session_token_ttl_minutes,
                'enabled_packages'       => $test->enabled_packages,
                'department_id'          => $test->department_id,
                'department'             => $test->department ? ['name' => $test->department->name] : null,
                'departments'            => $test->departments->map(fn (Department $d) => [
                    'id'      => $d->id,
                    'name'    => $d->name,
                    'company' => $d->company ? ['name' => $d->company->name] : null,
                ])->values(),
                'questions'              => $this->showAccessModal
                    ? []
                    : $test->questions->map(fn (QuestionBank $q) => [
                        'id'            => $q->id,
                        'question'      => $q->question,
                        'question_type' => $q->question_type,
                        'points'        => $q->points,
                    ])->values(),
                'attempts_count'         => (int) ($test->attempts_count ?? 0),
            ]];
        });

        return view('livewire.admin.employee-test.table', [
            'tests' => $tests,
            'testsById' => $testsById,
            'companies' => $companies,
            'departments' => $departments,
            'filterDepartments' => $filterDepartments,
            'categories' => $categories,
            'allQuestions' => $allQuestions,
            'fatPackageCatalog' => Test::fatPackageCatalog(),
            'accessTest' => $accessTest,
            'accessEmployees' => $accessEmployees,
            'accessRecords' => $accessRecords,
            'accessAttempts' => $accessAttempts,
        ]);
    }
}

