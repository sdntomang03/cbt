<?php

namespace App\Http\Controllers;

use App\Enums\ExamStatus;
use App\Exports\GradesExport;
use App\Models\Exam; // Pastikan Enum sudah dibuat sebelumnya
use App\Models\ExamType;
use App\Models\Level;
use App\Models\School;
use App\Models\ScoringProfile;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole('admin');
        $schoolId = $user->school_id;

        $examTypes = ExamType::when(! $isAdmin, fn ($query) => $query->where('school_id', $schoolId))->get();
        $levels = Level::when(! $isAdmin, fn ($query) => $query->where('school_id', $schoolId))->get();
        $subjects = Subject::when(! $isAdmin, fn ($query) => $query->where('school_id', $schoolId))->get();

        // 1. TAMBAHAN: Ambil daftar guru di sekolah yang sama (Kecuali diri sendiri)
        $teachers = User::when(! $isAdmin, fn ($query) => $query->where('school_id', $schoolId))
            ->where('id', '!=', $user->id)
            ->role('guru') // <-- Tambahkan baris ini untuk memfilter berdasarkan role
            ->orderBy('name', 'asc') // Opsional: agar daftar guru berurutan sesuai abjad
            ->get();

        $activeTypeId = $request->get('exam_type_id', $examTypes->first()?->id);

        // 2. TAMBAHAN: Masukkan 'invitedTeachers' ke dalam eager loading with()
        $query = Exam::with(['examType', 'level', 'subject', 'invitedTeachers'])
            ->withCount('questions');

        if (! $isAdmin) {
            $query->where('school_id', $schoolId);
        }

        if ($activeTypeId) {
            $query->where('exam_type_id', $activeTypeId);
        }

        if (! $isAdmin) {
            $query->where(function ($q) use ($user) {
                $q->where('teacher_id', $user->id)
                    ->orWhereHas('invitedTeachers', function ($subQuery) use ($user) {
                        $subQuery->where('user_id', $user->id);
                    });
            });
        }

        $exams = $query->latest()->paginate(10)->withQueryString();
        $schools = $isAdmin ? School::all() : [];

        // 3. TAMBAHAN: Jangan lupa passing variabel $teachers ke compact()
        return view('exams.index', compact('exams', 'examTypes', 'activeTypeId', 'schools', 'levels', 'subjects', 'teachers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'exam_type_id' => 'required|exists:exam_types,id',
            'duration_minutes' => 'required|integer|min:1',
            'status' => ['required', Rule::enum(ExamStatus::class)],
            'level_id' => 'required|exists:levels,id',
            'subject_id' => 'required|exists:subjects,id',
            'max_tolerances' => 'nullable|integer|min:1',

            // VALIDASI SEO & PUBLIKASI
            'description' => 'nullable|string',
            'meta_description' => 'nullable|string|max:160',
            'meta_keywords' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'scoring' => ['required', Rule::in(['average', 'total'])],

            'has_sections' => 'boolean',
            'sections' => 'nullable|array',
            'sections.*.section_id' => 'nullable|required_if:has_sections,1|exists:sections,id',
            'sections.*.scoring_profile_id' => 'nullable|exists:scoring_profiles,id',
        ]);

        try {
            $validated['slug'] = Str::slug($request->title).'-'.Str::random(5);
            $validated['teacher_id'] = Auth::id();
            $validated['school_id'] = Auth::user()->school_id;

            // Tangkap Data Boolean (Checkbox)
            $validated['random_question'] = $request->has('random_question');
            $validated['random_answer'] = $request->has('random_answer');
            $validated['show_explanation'] = $request->has('show_explanation');
            $validated['require_token'] = $request->has('require_token');
            $validated['enable_violation'] = $request->has('enable_violation');
            $validated['is_public'] = $request->has('is_public');
            $validated['is_premium'] = $request->has('is_premium');

            $validated['max_tolerances'] = $request->max_tolerances ?? 3;

            // =========================================================
            // PROSES UPLOAD THUMBNAIL & KONVERSI KE WEBP
            // =========================================================
            if ($request->hasFile('thumbnail')) {
                $file = $request->file('thumbnail');

                // Cek apakah file yang diupload sudah berekstensi WebP
                if ($file->getClientOriginalExtension() === 'webp') {
                    // Jika sudah WebP, simpan secara normal
                    $validated['thumbnail'] = $file->store('exam_thumbnails', 'public');
                } else {
                    // Konversi gambar ke WebP secara Native menggunakan GD PHP
                    $image = imagecreatefromstring(file_get_contents($file->getRealPath()));

                    // Pertahankan background transparan (untuk PNG)
                    imagepalettetotruecolor($image);
                    imagealphablending($image, false);
                    imagesavealpha($image, true);

                    // Generate nama file acak
                    $filename = 'exam_thumbnails/'.Str::random(40).'.webp';

                    // Tangkap output gambar ke dalam memori
                    ob_start();
                    imagewebp($image, null, 80); // Kualitas 80 dari 100
                    $imageContent = ob_get_clean();

                    // Bersihkan memori RAM
                    imagedestroy($image);

                    // Simpan file WebP
                    Storage::disk('public')->put($filename, $imageContent);
                    $validated['thumbnail'] = $filename;
                }
            }

            $exam = Exam::create($validated);
            if ($request->has_sections && ! empty($request->sections)) {
                // Jika admin mencentang "Gunakan Seksi" dan mengisi form seksi
                $order = 1;
                foreach ($request->sections as $sectionData) {
                    $exam->sections()->create([
                        'section_id' => $sectionData['section_id'],
                        'scoring_profile_id' => $sectionData['scoring_profile_id'] ?? null,
                        'order' => $order++,
                    ]);
                }
            } else {
                // Jika tidak menggunakan seksi khusus, buat 1 seksi default
                $defaultSection = Section::firstOrCreate(
                    ['abbreviation' => 'UTAMA'],
                    ['name' => 'Sesi Utama']
                );
                $exam->sections()->create([
                    'section_id' => $defaultSection->id,
                    'order' => 1,
                ]);
            }

            return redirect()->route('admin.exams.index')->with('success', 'Ujian berhasil dibuat!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan ujian: '.$e->getMessage());
        }
    }

    public function update(Request $request, Exam $exam)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'exam_type_id' => 'required|exists:exam_types,id',
            'duration_minutes' => 'required|integer|min:1',
            'status' => ['required', Rule::enum(ExamStatus::class)],
            'level_id' => 'required|exists:levels,id',
            'subject_id' => 'required|exists:subjects,id',
            'max_tolerances' => 'nullable|integer|min:1',

            // VALIDASI SEO & PUBLIKASI
            'description' => 'nullable|string',
            'meta_description' => 'nullable|string|max:160',
            'meta_keywords' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'scoring' => ['required', Rule::in(['average', 'total'])],
            'has_sections' => 'boolean',
            'sections' => 'nullable|array',
            'sections.*.section_id' => 'nullable|required_if:has_sections,1|exists:sections,id',
            'sections.*.scoring_profile_id' => 'nullable|exists:scoring_profiles,id',
        ]);

        try {
            if ($request->title !== $exam->title) {
                $validated['slug'] = Str::slug($request->title).'-'.Str::random(5);
            }

            $validated['random_question'] = $request->has('random_question');
            $validated['random_answer'] = $request->has('random_answer');
            $validated['show_explanation'] = $request->has('show_explanation');
            $validated['require_token'] = $request->has('require_token');
            $validated['enable_violation'] = $request->has('enable_violation');
            $validated['is_public'] = $request->has('is_public');
            $validated['is_premium'] = $request->has('is_premium');
            $validated['max_tolerances'] = $request->max_tolerances ?? 3;

            // =========================================================
            // PROSES UPLOAD THUMBNAIL & KONVERSI KE WEBP
            // =========================================================
            if ($request->hasFile('thumbnail')) {
                // 1. Hapus gambar lama jika ada
                if ($exam->thumbnail) {
                    Storage::disk('public')->delete($exam->thumbnail);
                }

                $file = $request->file('thumbnail');

                // 2. Cek apakah file yang diupload sudah berekstensi WebP
                if ($file->getClientOriginalExtension() === 'webp') {
                    // Jika sudah WebP, langsung simpan secara normal
                    $validated['thumbnail'] = $file->store('exam_thumbnails', 'public');
                } else {
                    // 3. Konversi gambar ke WebP secara Native menggunakan GD PHP
                    $image = imagecreatefromstring(file_get_contents($file->getRealPath()));

                    // Pertahankan background transparan (untuk PNG)
                    imagepalettetotruecolor($image);
                    imagealphablending($image, false);
                    imagesavealpha($image, true);

                    // Generate nama file acak
                    $filename = 'exam_thumbnails/'.Str::random(40).'.webp';

                    // Tangkap output gambar ke dalam memori
                    ob_start();
                    imagewebp($image, null, 80); // Angka 80 adalah tingkat Kualitas (0-100)
                    $imageContent = ob_get_clean();

                    // Bersihkan memori RAM
                    imagedestroy($image);

                    // Simpan file WebP menggunakan Storage Laravel
                    Storage::disk('public')->put($filename, $imageContent);
                    $validated['thumbnail'] = $filename;
                }
            }

            $exam->update($validated);

            // =========================================================
            // PROSES UPDATE SEKSI UJIAN (BARU)
            // =========================================================
            if ($request->has_sections && ! empty($request->sections)) {
                $order = 1;
                $keptSectionIds = [];

                foreach ($request->sections as $sectionData) {
                    if (isset($sectionData['id']) && $sectionData['id']) {
                        // Update seksi yang sudah ada
                        $section = $exam->sections()->find($sectionData['id']);
                        if ($section) {
                            $section->update([
                                'section_id' => $sectionData['section_id'],
                                'scoring_profile_id' => $sectionData['scoring_profile_id'] ?? null,
                                'order' => $order++,
                            ]);
                            $keptSectionIds[] = $section->id;
                        }
                    } else {
                        // Buat seksi baru
                        $newSection = $exam->sections()->create([
                            'section_id' => $sectionData['section_id'],
                            'scoring_profile_id' => $sectionData['scoring_profile_id'] ?? null,
                            'order' => $order++,
                        ]);
                        $keptSectionIds[] = $newSection->id;
                    }
                }
                // Hapus seksi lama yang tidak ada di form (Opsional/Hati-hati jika sudah ada soal)
                // $exam->sections()->whereNotIn('id', $keptSectionIds)->delete();

            } else {
                if (! $exam->sections()->exists()) {
                    $defaultSection = Section::firstOrCreate(
                        ['abbreviation' => 'UTAMA'],
                        ['name' => 'Sesi Utama']
                    );
                    $exam->sections()->create([
                        'section_id' => $defaultSection->id,
                        'order' => 1,
                    ]);
                }
            }

            return redirect()->route('admin.exams.index')->with('success', 'Ujian berhasil diperbarui!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui ujian: '.$e->getMessage());
        }
    }

    public function destroy(Exam $exam)
    {
        $user = Auth::user();

        if (! $user->hasRole('admin') && (int) $exam->teacher_id !== (int) $user->id) {
            abort(403);
        }

        // Hapus file gambar thumbnail fisik dari storage jika ada
        if ($exam->thumbnail) {
            Storage::disk('public')->delete($exam->thumbnail);
        }

        $exam->delete();

        return redirect()->route('admin.exams.index')->with('success', 'Ujian dihapus!');
    }

    public function exportGrades(Request $request, $examId)
    {
        $user = auth()->user();
        $schoolIdFilter = null;

        if ($user->hasRole('admin')) {
            // Admin bisa filter sekolah tertentu dari request, atau semua jika kosong
            $schoolIdFilter = $request->get('school_id');
        } else {
            // Guru atau Operator dipaksa hanya sekolah mereka sendiri
            $schoolIdFilter = $user->school_id;
        }

        // 1. Ambil data ujian dari database
        // (Ganti 'Exam' menjadi 'MathExam' jika Anda menggunakan model MathExam)
        $exam = Exam::findOrFail($examId);

        // 2. Bersihkan judul dari spasi dan karakter aneh (misal: "Ujian MTK 1!" menjadi "ujian_mtk_1")
        $safeTitle = Str::slug($exam->title, '_');

        // 3. Rangkai nama file dengan judul ujian
        $fileName = 'Nilai_'.$safeTitle.'_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new GradesExport($examId, $schoolIdFilter), $fileName);
    }

    // Method untuk menyimpan Tipe Ujian Baru
    public function storeType(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        ExamType::create([
            'name' => $request->name,
            'school_id' => Auth::user()->school_id,
        ]);

        return redirect()->back()->with('success', 'Tipe Ujian baru berhasil ditambahkan!');
    }

    /**
     * Menampilkan Halaman Form Buat Ujian
     */
    public function create()
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $examTypes = ExamType::when(! $user->hasRole('admin'), fn ($query) => $query->where('school_id', $schoolId))
            ->orderBy('name')
            ->get();
        $levels = Level::where('school_id', $schoolId)->get();
        $subjects = Subject::where('school_id', $schoolId)->get();

        // ADD THIS: Fetch Scoring Profiles
        $scoringProfiles = ScoringProfile::where('school_id', $schoolId)
            ->orWhereNull('school_id') // Include global profiles
            ->get();
        $sections = Section::orderBy('name')->get();

        return view('exams.form', compact('examTypes', 'levels', 'subjects', 'scoringProfiles', 'sections'));
    }

    /**
     * Menampilkan Halaman Form Edit Ujian
     */
    public function edit(Exam $exam)
    {
        abort_if($exam->teacher_id !== Auth::id() && ! Auth::user()->hasRole('admin'), 403);

        if (! $exam->sections()->exists()) {
            $defaultSection = Section::firstOrCreate(
                ['abbreviation' => 'UTAMA'],
                ['name' => 'Sesi Utama']
            );
            $exam->sections()->create([
                'section_id' => $defaultSection->id,
                'order' => 1,
            ]);
        }

        $user = Auth::user();
        $schoolId = $user->school_id;
        $examTypes = ExamType::when(! $user->hasRole('admin'), fn ($query) => $query->where('school_id', $schoolId))
            ->orderBy('name')
            ->get();
        $levels = Level::where('school_id', $schoolId)->get();
        $subjects = Subject::where('school_id', $schoolId)->get();
        $scoringProfiles = ScoringProfile::where('school_id', $schoolId)
            ->orWhereNull('school_id')
            ->get();
        $sections = Section::orderBy('name')->get();

        return view('exams.form', compact('exam', 'examTypes', 'levels', 'subjects', 'scoringProfiles', 'sections'));
    }

    public function preview(Request $request)
    {
        // Buat model tiruan, tidak disimpan ke database
        $exam = new Exam;

        // Tangkap inputan dari form test
        $exam->title = $request->input('title', 'Judul Ujian Preview');
        $exam->description = $request->input('description', 'Ini adalah deskripsi mode preview.');
        $exam->content = $request->input('content', '<p>Tidak ada konten yang diisi.</p>');
        $exam->duration_minutes = $request->input('duration_minutes', 60);
        $exam->questions_count = 10; // Angka statis untuk desain
        $exam->thumbnail = null;

        // Kirim ke view preview beserta flag 'isPreview'
        return view('exams.preview', [
            'exam' => $exam,
            'isPreview' => true,
        ]);
    }

    public function livePreview()
    {
        return view('exams.live-preview');
    }

    public function syncInvites(Request $request, Exam $exam)
    {
        // Proteksi: Hanya pembuat ujian atau admin yang boleh mengatur undangan
        if ($exam->teacher_id !== Auth::id() && ! Auth::user()->hasRole('admin')) {
            abort(403, 'Anda tidak memiliki hak untuk mengatur undangan ujian ini.');
        }

        $request->validate([
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => 'exists:users,id',
        ]);

        // Fungsi sync akan otomatis menambah/menghapus relasi di tabel exam_invitations
        $exam->invitedTeachers()->sync($request->teacher_ids ?? []);

        return redirect()->back()->with('success', 'Hak akses guru undangan berhasil diperbarui!');
    }
}
