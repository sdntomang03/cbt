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

class ExamDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_an_exam_created_by_another_teacher(): void
    {
        $school = School::create(['name' => 'Sekolah Ujian']);
        $admin = User::factory()->create(['school_id' => null]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
        $exam = $this->createExam($school, $teacher);

        $this->actingAs($admin)
            ->get(route('admin.exams.index'))
            ->assertOk()
            ->assertSee('title="Hapus"', false);

        $this->actingAs($admin)
            ->delete(route('admin.exams.destroy', $exam))
            ->assertRedirect(route('admin.exams.index'))
            ->assertSessionHas('success', 'Ujian dihapus!');

        $this->assertDatabaseMissing('exams', ['id' => $exam->id]);
    }

    public function test_teacher_cannot_delete_an_exam_created_by_another_teacher(): void
    {
        $school = School::create(['name' => 'Sekolah Ujian']);
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
        $otherTeacher = User::factory()->create(['school_id' => $school->id]);
        $exam = $this->createExam($school, $otherTeacher);

        $this->actingAs($teacher)
            ->delete(route('admin.exams.destroy', $exam))
            ->assertForbidden();

        $this->assertDatabaseHas('exams', ['id' => $exam->id]);
    }

    private function createExam(School $school, User $teacher): Exam
    {
        $examType = ExamType::create(['school_id' => $school->id, 'name' => 'Ujian']);
        $level = Level::create(['name' => 'Umum']);
        $subject = Subject::create(['name' => 'Umum']);

        return Exam::create([
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'exam_type_id' => $examType->id,
            'level_id' => $level->id,
            'subject_id' => $subject->id,
            'title' => 'Ujian Uji',
            'slug' => 'ujian-uji-'.uniqid(),
            'status' => 'published',
        ]);
    }
}
