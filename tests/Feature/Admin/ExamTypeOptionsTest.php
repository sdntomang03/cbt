<?php

namespace Tests\Feature\Admin;

use App\Models\Exam;
use App\Models\ExamType;
use App\Models\Level;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExamTypeOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_create_form_lists_exam_types_from_the_database(): void
    {
        $school = School::create(['name' => 'Sekolah Kategori']);
        $admin = User::factory()->create(['school_id' => null]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $examType = ExamType::create(['school_id' => $school->id, 'name' => 'Penilaian Tengah Semester']);

        $this->actingAs($admin)
            ->get(route('admin.exams.create'))
            ->assertOk()
            ->assertSee('value="'.$examType->id.'"', false)
            ->assertSee($examType->name);
    }

    public function test_admin_edit_form_selects_the_exam_types_database_value(): void
    {
        $school = School::create(['name' => 'Sekolah Kategori']);
        $admin = User::factory()->create(['school_id' => null]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $examType = ExamType::create(['school_id' => $school->id, 'name' => 'Penilaian Akhir Semester']);
        $level = Level::create(['school_id' => $school->id, 'name' => 'Kelas 1']);
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Matematika']);
        $exam = Exam::create([
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'exam_type_id' => $examType->id,
            'level_id' => $level->id,
            'subject_id' => $subject->id,
            'title' => 'Ujian Semester',
            'slug' => 'ujian-semester',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.exams.edit', $exam))
            ->assertOk()
            ->assertSee('value="'.$examType->id.'" selected', false)
            ->assertSee($examType->name);
    }

    public function test_teacher_create_form_only_lists_exam_types_from_their_school(): void
    {
        $school = School::create(['name' => 'Sekolah Guru']);
        $otherSchool = School::create(['name' => 'Sekolah Lain']);
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
        $schoolType = ExamType::create(['school_id' => $school->id, 'name' => 'Ulangan Harian']);
        ExamType::create(['school_id' => $otherSchool->id, 'name' => 'Kategori Sekolah Lain']);

        $this->actingAs($teacher)
            ->get(route('admin.exams.create'))
            ->assertOk()
            ->assertSee($schoolType->name)
            ->assertDontSee('Kategori Sekolah Lain');
    }
}
