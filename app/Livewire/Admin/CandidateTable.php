<?php

namespace App\Livewire\Admin;

use App\Livewire\Traits\WithTableSkeleton;
use App\Models\ApplicantJobPreference;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class CandidateTable extends Component
{
    use WithPagination, WithTableSkeleton;

    public $search = '';
    public $perPage = 10;
    public $selectedCandidateId = null;
    public $showDetailModal = false;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function openDetailModal($candidateId)
    {
        $this->selectedCandidateId = (int) $candidateId;
        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedCandidateId = null;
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

    private function resolveRoleMap(): array
    {
        return Cache::remember('candidate_role_ids_map', 300, function () {
            $roles = Role::select('id', 'name')->get();

            $applicantIds = [3];
            $excludedIds = [1, 2];

            foreach ($roles as $role) {
                $name = strtolower(trim((string) $role->name));
                if ($name === 'applicant') {
                    $applicantIds[] = (int) $role->id;
                } elseif (in_array($name, ['admin', 'superadmin', 'recruiter'], true)) {
                    $excludedIds[] = (int) $role->id;
                }
            }

            return [
                'applicant' => array_values(array_unique($applicantIds)),
                'excluded'  => array_values(array_unique($excludedIds)),
            ];
        });
    }

    private function applyCandidateScope(
        $query,
        $user,
        bool $isRecruiter,
        $userPosId,
        $userDeptId,
        bool $isDesignatedRecruiter,
        array $roleMap
    ): void {
        $query->where(function ($q) use ($roleMap) {
            $q->whereIn('users.role_id', $roleMap['applicant'])
              ->orWhereHas('applicantProfile');
        })
        ->whereNotIn('users.role_id', $roleMap['excluded'])
        ->when($isRecruiter && $user, function ($query) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
            $query->whereHas('applicantProfile.jobApplications.job', function ($jq) use ($user, $userPosId, $userDeptId, $isDesignatedRecruiter) {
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
        });
    }

    public function render()
    {
        $user = auth()->user();
        $isAdmin = $user && ($user->role_id == 1 || in_array(strtolower($user->role?->name ?? ''), ['admin', 'superadmin']));
        $isRecruiter = !$isAdmin && $user && ($user->role_id == 2 || strtolower($user->role?->name ?? '') === 'recruiter' || (bool) $user->is_recruiter);
        $userDeptId = $user?->employeeProfile?->department_id;
        $userPosId  = $user?->employeeProfile?->position_id;
        $isDesignatedRecruiter = $user && ((bool) $user->is_recruiter && !$isAdmin && $user->role_id != 2);
        $roleMap = $this->resolveRoleMap();

        $query = User::select('users.id', 'users.name', 'users.email', 'users.avatar', 'users.role_id')
            ->with([
                'applicantProfile' => fn ($q) => $q->select(
                    'id', 'user_id', 'nik', 'full_name', 'phone', 'city', 'province', 'photo'
                )->withCount('jobApplications'),
                'applicantProfile.educations:id,profile_id,school_name,degree,major,study_program,start_year,end_year',
            ]);

        $this->applyCandidateScope($query, $user, $isRecruiter, $userPosId, $userDeptId, $isDesignatedRecruiter, $roleMap);

        $searchTerm = trim((string) $this->search);
        if ($searchTerm !== '') {
            $query->where(function ($q) use ($searchTerm) {
                $this->applyLike($q, 'users.name', $searchTerm);
                $this->applyOrLike($q, 'users.email', $searchTerm);
                $q->orWhereHas('applicantProfile', function ($apq) use ($searchTerm) {
                    $this->applyLike($apq, 'full_name', $searchTerm);
                    $this->applyOrLike($apq, 'city', $searchTerm);
                    $this->applyOrLike($apq, 'province', $searchTerm);
                    $this->applyOrLike($apq, 'nik', $searchTerm);
                    $this->applyOrLike($apq, 'phone', $searchTerm);
                });
            });
        }

        $candidates = $query->orderBy('users.id', 'desc')
            ->paginate($this->perPage);

        $selectedCandidate = null;
        if ($this->showDetailModal && $this->selectedCandidateId) {
            $detailQuery = User::with([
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
                'applicantProfile.jobPreference' => fn ($q) => $q->with(ApplicantJobPreference::PREF_RELATIONS),
                'applicantProfile.jobApplications.job.company',
                'applicantProfile.jobApplications.job.department',
            ]);

            $this->applyCandidateScope($detailQuery, $user, $isRecruiter, $userPosId, $userDeptId, $isDesignatedRecruiter, $roleMap);
            $selectedCandidate = $detailQuery->find($this->selectedCandidateId);

            if ($selectedCandidate && $selectedCandidate->applicantProfile) {
                $selectedCandidate->applicantProfile->setRelation('user', $selectedCandidate);
            }
        }

        return view('livewire.admin.candidates.table', [
            'candidates'        => $candidates,
            'selectedCandidate' => $selectedCandidate,
            'isAdmin'           => $isAdmin,
            'isRecruiter'       => $isRecruiter,
        ]);
    }
}
