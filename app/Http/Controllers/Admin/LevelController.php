<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Models\Module;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LevelController extends Controller
{
    public function index(Request $request)
    {
        [$schools, $selectedSchoolId, $school] = $this->schoolSelection($request);
        $levels = $selectedSchoolId
            ? Level::where('school_id', $selectedSchoolId)
                ->withCount(['exams', 'classrooms'])
                ->orderBy('name')
                ->get()
            : collect();

        return view('admin.academic-catalog.index', [
            'items' => $levels,
            'schools' => $schools,
            'school' => $school,
            'selectedSchoolId' => $selectedSchoolId,
            'routePrefix' => 'levels',
            'title' => 'Tingkat / Kelas',
            'itemLabel' => 'Tingkat / Kelas',
            'usageLabel' => 'Ujian dan kelas',
        ]);
    }

    public function store(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $data = $this->validated($request, $schoolId);

        Level::create([
            'school_id' => $schoolId,
            'name' => $data['name'],
        ]);

        return redirect()->route('admin.levels.index', ['school_id' => $schoolId])
            ->with('success', 'Tingkat / kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Level $level)
    {
        $schoolId = $this->schoolId($request);
        $this->ensureBelongsToSchool($level, $schoolId);
        $data = $this->validated($request, $schoolId, $level);

        $level->update([
            'school_id' => $schoolId,
            'name' => $data['name'],
        ]);

        return redirect()->route('admin.levels.index', ['school_id' => $schoolId])
            ->with('success', 'Tingkat / kelas berhasil diperbarui.');
    }

    public function destroy(Request $request, Level $level)
    {
        $schoolId = $this->schoolId($request);
        $this->ensureBelongsToSchool($level, $schoolId);

        if (DB::table('exams')->where('level_id', $level->id)->exists()
            || Module::where('level_id', $level->id)->exists()) {
            return redirect()->route('admin.levels.index', ['school_id' => $schoolId])
                ->with('error', 'Tingkat / kelas tidak dapat dihapus karena masih digunakan oleh ujian atau modul.');
        }

        $level->delete();

        return redirect()->route('admin.levels.index', ['school_id' => $schoolId])
            ->with('success', 'Tingkat / kelas berhasil dihapus.');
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

    private function validated(Request $request, int $schoolId, ?Level $level = null): array
    {
        $uniqueName = Rule::unique('levels', 'name')->where('school_id', $schoolId);
        if ($level) {
            $uniqueName->ignore($level->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255', $uniqueName],
        ]);
    }

    private function ensureBelongsToSchool(Level $level, int $schoolId): void
    {
        abort_unless((int) $level->school_id === $schoolId, 404);
    }
}
