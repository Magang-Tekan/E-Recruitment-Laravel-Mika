<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Test;
use App\Models\TestCategory;
use App\Models\QuestionBank;
use Illuminate\Support\Facades\DB;

class EmployeeTestController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'department_ids' => 'nullable|array',
            'department_ids.*' => 'exists:departments,id',
            'target_employee_type' => 'nullable|string|in:all,permanent,contract,internship,probation',
            'category_id' => 'required|exists:test_categories,id',
            'title' => 'required|string|max:255',
            'duration_minutes' => 'required|integer|min:1',
            'passing_score' => 'required|numeric|min:0|max:100',
            'total_questions' => 'required|integer|min:1',
            'is_random' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'require_session_token' => 'nullable|boolean',
            'session_token_ttl_minutes' => 'nullable|integer|in:10,15',
            'enabled_packages' => 'nullable|array',
            'enabled_packages.*' => 'integer|in:1,2,3,4',
            'selected_questions' => 'nullable|array',
            'selected_questions.*' => 'exists:question_banks,id',
        ]);

        $category = TestCategory::find($request->category_id);
        $isFat = Test::isFatSignature($category?->name, $request->title);
        $enabledPackages = $isFat ? Test::normalizeEnabledPackages($request->input('enabled_packages')) : null;
        if ($isFat && $request->boolean('enabled_packages_submitted') && empty($enabledPackages)) {
            return redirect()->route('admin.employee_test')
                ->withInput()
                ->with('error', 'Minimal 1 paket soal FAT (Paket 1–4) harus diaktifkan.');
        }

        try {
            DB::beginTransaction();

            $selectedQuestions = $request->input('selected_questions', []);
            $totalQuestions = $request->filled('total_questions') && (int) $request->total_questions > 0
                ? (int) $request->total_questions
                : count($selectedQuestions);

            // Handle department_ids (multi-select) or legacy single department_id
            $departmentIds = $request->input('department_ids', []);
            if (empty($departmentIds) && $request->filled('department_id')) {
                $departmentIds = [$request->department_id];
            }
            $departmentIds = array_values(array_filter($departmentIds));
            $primaryDepartmentId = !empty($departmentIds) ? $departmentIds[0] : null;

            $test = Test::create([
                'test_type' => 'employee',
                'job_id' => null,
                'department_id' => $primaryDepartmentId,
                'target_employee_type' => $request->filled('target_employee_type') ? $request->target_employee_type : 'all',
                'category_id' => $request->category_id,
                'title' => $request->title,
                'duration_minutes' => $request->duration_minutes,
                'passing_score' => $request->passing_score,
                'total_questions' => $totalQuestions,
                'is_random' => $request->boolean('is_random'),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'require_session_token' => $request->boolean('require_session_token'),
                'session_token_ttl_minutes' => in_array((int) $request->input('session_token_ttl_minutes', 15), [10, 15], true)
                    ? (int) $request->input('session_token_ttl_minutes', 15)
                    : 15,
                'enabled_packages' => $enabledPackages,
            ]);

            // Sync many-to-many departments
            $test->departments()->sync($departmentIds);

            if (!empty($selectedQuestions)) {
                $orderedQuestions = QuestionBank::whereIn('id', $selectedQuestions)->get()->sortBy(function ($q) {
                    return $q->metadata['number'] ?? $q->id;
                })->values();

                $syncData = [];
                foreach ($orderedQuestions as $index => $q) {
                    $syncData[$q->id] = ['order_number' => $index + 1];
                }
                $test->questions()->sync($syncData);
            }

            DB::commit();

            return redirect()->route('admin.employee_test')
                ->with('create', 'Paket Asesmen Karyawan berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.employee_test')
                ->with('error', 'Gagal membuat paket asesmen karyawan: ' . $e->getMessage());
        }
    }

    public function update(Request $request, string $id)
    {
        $test = Test::where('test_type', 'employee')->findOrFail($id);

        $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'department_ids' => 'nullable|array',
            'department_ids.*' => 'exists:departments,id',
            'target_employee_type' => 'nullable|string|in:all,permanent,contract,internship,probation',
            'category_id' => 'required|exists:test_categories,id',
            'title' => 'required|string|max:255',
            'duration_minutes' => 'required|integer|min:1',
            'passing_score' => 'required|numeric|min:0|max:100',
            'total_questions' => 'required|integer|min:1',
            'is_random' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'require_session_token' => 'nullable|boolean',
            'session_token_ttl_minutes' => 'nullable|integer|in:10,15',
            'enabled_packages' => 'nullable|array',
            'enabled_packages.*' => 'integer|in:1,2,3,4',
            'selected_questions' => 'nullable|array',
            'selected_questions.*' => 'exists:question_banks,id',
        ]);

        $category = TestCategory::find($request->category_id);
        $isFat = Test::isFatSignature($category?->name, $request->title);
        $enabledPackages = $isFat ? Test::normalizeEnabledPackages($request->input('enabled_packages')) : null;
        if ($isFat && $request->boolean('enabled_packages_submitted') && empty($enabledPackages)) {
            return redirect()->route('admin.employee_test')
                ->withInput()
                ->with('error', 'Minimal 1 paket soal FAT (Paket 1–4) harus diaktifkan.');
        }

        try {
            DB::beginTransaction();

            $selectedQuestions = $request->input('selected_questions', []);
            $totalQuestions = $request->filled('total_questions') && (int) $request->total_questions > 0
                ? (int) $request->total_questions
                : count($selectedQuestions);

            // Handle department_ids (multi-select) or legacy single department_id
            $departmentIds = $request->input('department_ids', []);
            if ($request->has('department_ids')) {
                $departmentIds = array_values(array_filter($departmentIds));
            } elseif ($request->filled('department_id')) {
                $departmentIds = [$request->department_id];
            } else {
                $departmentIds = [];
            }
            $primaryDepartmentId = !empty($departmentIds) ? $departmentIds[0] : null;

            $requireToken = $request->boolean('require_session_token');
            $ttlMinutes = in_array((int) $request->input('session_token_ttl_minutes', 15), [10, 15], true)
                ? (int) $request->input('session_token_ttl_minutes', 15)
                : 15;

            $test->update([
                'department_id' => $primaryDepartmentId,
                'target_employee_type' => $request->filled('target_employee_type') ? $request->target_employee_type : 'all',
                'category_id' => $request->category_id,
                'title' => $request->title,
                'duration_minutes' => $request->duration_minutes,
                'passing_score' => $request->passing_score,
                'total_questions' => $totalQuestions,
                'is_random' => $request->boolean('is_random'),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $test->is_active,
                'require_session_token' => $requireToken,
                'session_token_ttl_minutes' => $ttlMinutes,
                'session_token' => $requireToken ? $test->session_token : null,
                'session_token_expires_at' => $requireToken ? $test->session_token_expires_at : null,
                'enabled_packages' => $isFat ? ($request->boolean('enabled_packages_submitted') ? $enabledPackages : $test->enabled_packages) : null,
            ]);

            // Sync many-to-many departments
            $test->departments()->sync($departmentIds);

            if (!empty($selectedQuestions)) {
                $orderedQuestions = QuestionBank::whereIn('id', $selectedQuestions)->get()->sortBy(function ($q) {
                    return $q->metadata['number'] ?? $q->id;
                })->values();

                $syncData = [];
                foreach ($orderedQuestions as $index => $q) {
                    $syncData[$q->id] = ['order_number' => $index + 1];
                }
                $test->questions()->sync($syncData);
            } else {
                $test->questions()->detach();
            }

            DB::commit();

            return redirect()->route('admin.employee_test')
                ->with('create', 'Paket Asesmen Karyawan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.employee_test')
                ->with('error', 'Gagal memperbarui paket asesmen: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, string $id)
    {
        try {
            $test = Test::where('test_type', 'employee')->findOrFail($id);

            // Proteksi: Cegah hapus jika sudah ada karyawan yang mengerjakan/memiliki riwayat evaluasi kecuali dikonfirmasi paksa
            $attemptCount = $test->attempts()->count();
            if ($attemptCount > 0 && !$request->boolean('force_delete')) {
                return redirect()->route('admin.employee_test')
                    ->with('error', "Paket Asesmen Karyawan tidak dapat dihapus karena memiliki {$attemptCount} riwayat pengerjaan/evaluasi karyawan. Centang konfirmasi hapus paksa jika ingin tetap menghapus.");
            }

            DB::beginTransaction();

            $test->departments()->detach();
            $test->questions()->detach();
            $test->delete();

            DB::commit();

            $successMsg = $attemptCount > 0
                ? "Paket Asesmen Karyawan beserta {$attemptCount} riwayat pengerjaan karyawan berhasil dihapus."
                : "Paket Asesmen Karyawan berhasil dihapus.";

            return redirect()->route('admin.employee_test')
                ->with('delete', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.employee_test')
                ->with('error', 'Gagal menghapus paket asesmen: ' . $e->getMessage());
        }
    }
}
