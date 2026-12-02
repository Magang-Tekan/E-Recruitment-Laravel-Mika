<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Test;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Company;
use App\Models\TestCategory;
use App\Models\QuestionBank;
use App\Livewire\Traits\WithTableSkeleton;

class TestTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';
    public $companyId = '';
    public $jobId = '';
    public $categoryId = '';
    public $statusFilter = '';
    public $perPage = 10;

    public function updatingSearch()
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

    public function updatingCategoryId()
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
        $this->jobId = '';
        $this->categoryId = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function toggleActive(int $id): void
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        abort_unless($isAdmin, 403);

        $test = Test::findOrFail($id);
        $test->is_active = ! (bool) $test->is_active;
        $test->save();

        session()->flash(
            'update',
            $test->is_active
                ? "Paket ujian '{$test->title}' berhasil diaktifkan."
                : "Paket ujian '{$test->title}' berhasil dinonaktifkan."
        );
    }

    public function render()
    {
        $companies = Company::orderBy('name', 'asc')->get();

        $allJobs = Job::with('company')->orderBy('title', 'asc')->get();

        $jobs = Job::with('company')
            ->when($this->companyId, function ($query) {
                $query->where('company_id', $this->companyId);
            })
            ->orderBy('title', 'asc')
            ->get();

        $categories = TestCategory::orderBy('name', 'asc')->get();

        $allQuestions = QuestionBank::with(['category', 'options'])
            ->orderBy('category_id', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $tests = Test::with(['jobs.company', 'jobs.department', 'job.company', 'category', 'questions'])
            ->withCount(['questions', 'attempts', 'jobs'])
            ->where(function ($q) {
                $q->where('test_type', 'recruitment')
                  ->orWhereNull('test_type')
                  ->orWhereNotNull('job_id')
                  ->orWhereHas('jobs');
            })
            ->when($this->search, function ($query) {
                $search = strtolower(trim($this->search));
                $query->whereRaw('LOWER(title) LIKE ?', ['%' . $search . '%']);
            })
            ->when($this->companyId, function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('jobs', function ($j) {
                        $j->where('jobs.company_id', $this->companyId);
                    })->orWhereHas('job', function ($j) {
                        $j->where('company_id', $this->companyId);
                    });
                });
            })
            ->when($this->jobId, function ($query) {
                if ($this->jobId === 'all') {
                    $query->whereDoesntHave('jobs')->whereNull('job_id');
                } else {
                    $query->where(function ($q) {
                        $q->whereHas('jobs', function ($j) {
                            $j->where('jobs.id', $this->jobId);
                        })->orWhere('job_id', $this->jobId);
                    });
                }
            })
            ->when($this->categoryId, function ($query) {
                $query->where('category_id', $this->categoryId);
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

        return view('livewire.admin.test.table', [
            'tests' => $tests,
            'companies' => $companies,
            'jobs' => $jobs,
            'allJobs' => $allJobs,
            'categories' => $categories,
            'allQuestions' => $allQuestions,
            'globalTestDeadlineDays' => JobApplication::defaultTestDeadlineDays(),
            'fatPackageCatalog' => Test::fatPackageCatalog(),
        ]);
    }
}
