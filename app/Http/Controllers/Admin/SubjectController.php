<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\School;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        [$schools, $selectedSchoolId, $school] = $this->schoolSelection($request);
        $subjects = $selectedSchoolId
            ? Subject::where('school_id', $selectedSchoolId)->withCount('exams')->orderBy('name')->get()
            : collect();

        return view('admin.academic-catalog.index', [
            'items' => $subjects,
            'schools' => $schools,
            'school' => $school,
            'selectedSchoolId' => $selectedSchoolId,
            'routePrefix' => 'subjects',
            'title' => 'Mata Pelajaran',
            'itemLabel' => 'Mata Pelajaran',
            'usageLabel' => 'Ujian',
        ]);
    }

    public function store(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $data = $this->validated($request, $schoolId);

        Subject::create([
            'school_id' => $schoolId,
            'name' => $data['name'],
        ]);

        return redirect()->route('admin.subjects.index', ['school_id' => $schoolId])
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, Subject $subject)
    {
        $schoolId = $this->schoolId($request);
        $this->ensureBelongsToSchool($subject, $schoolId);
        $data = $this->validated($request, $schoolId, $subject);

        $subject->update([
            'school_id' => $schoolId,
            'name' => $data['name'],
        ]);

        return redirect()->route('admin.subjects.index', ['school_id' => $schoolId])
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Subject $subject)
    {
        $schoolId = $this->schoolId($request);
        $this->ensureBelongsToSchool($subject, $schoolId);

        if (DB::table('exams')->where('subject_id', $subject->id)->exists()
            || Module::where('subject_id', $subject->id)->exists()) {
            return redirect()->route('admin.subjects.index', ['school_id' => $schoolId])
                ->with('error', 'Mata pelajaran tidak dapat dihapus karena masih digunakan oleh ujian atau modul.');
        }

        $subject->delete();

        return redirect()->route('admin.subjects.index', ['school_id' => $schoolId])
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    private function schoolSelection(Request $request): array
    {
        $user = $request->user();
        $schools = $user->hasRole('admin') ? School::orderBy('name')->get() : collect();
        $schoolId = $user->hasRole('admin')
            ? ($request->validate([
                'school_id' => ['nullable', 'integer', Rule::exists('schools', 'id')],
            ])['school_id'] ?? null)
            : $this->currentSchoolId($user->school_id);

        return [$schools, $schoolId, $schoolId ? School::findOrFail($schoolId) : null];
    }

    private function schoolId(Request $request): int
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            return (int) $request->validate([
                'school_id' => ['required', 'integer', Rule::exists('schools', 'id')],
            ])['school_id'];
        }

        return $this->currentSchoolId($user->school_id);
    }

    private function currentSchoolId(?int $schoolId): int
    {
        abort_if(! $schoolId, 403, 'Akun belum terhubung ke sekolah.');

        return $schoolId;
    }

    private function validated(Request $request, int $schoolId, ?Subject $subject = null): array
    {
        $uniqueName = Rule::unique('subjects', 'name')->where('school_id', $schoolId);
        if ($subject) {
            $uniqueName->ignore($subject->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255', $uniqueName],
        ]);
    }

    private function ensureBelongsToSchool(Subject $subject, int $schoolId): void
    {
        abort_unless((int) $subject->school_id === $schoolId, 404);
    }
}
