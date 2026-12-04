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

class SubjectLevelCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_subjects_and_levels_for_a_selected_school(): void
    {
        $school = School::create(['name' => 'Sekolah Akademik']);
        $admin = User::factory()->create(['school_id' => null]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $this->actingAs($admin)
            ->get(route('admin.subjects.index'))
            ->assertOk()
            ->assertSee('Pilih sekolah terlebih dahulu.');

        $this->actingAs($admin)
            ->post(route('admin.subjects.store'), [
                'school_id' => $school->id,
                'name' => 'Matematika',
            ])
            ->assertRedirect(route('admin.subjects.index', ['school_id' => $school->id]));

        $subject = Subject::where('school_id', $school->id)->firstOrFail();
        $this->assertSame('Matematika', $subject->name);
        $this->actingAs($admin)
            ->get(route('admin.subjects.index', ['school_id' => $school->id]))
            ->assertOk()
            ->assertSee('Matematika')
            ->assertSee('Mata Pelajaran Baru');

        $this->actingAs($admin)
            ->put(route('admin.subjects.update', $subject), [
                'school_id' => $school->id,
                'name' => 'Matematika Lanjutan',
            ])
            ->assertRedirect(route('admin.subjects.index', ['school_id' => $school->id]));

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'name' => 'Matematika Lanjutan',
            'school_id' => $school->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.subjects.destroy', $subject), ['school_id' => $school->id])
            ->assertRedirect(route('admin.subjects.index', ['school_id' => $school->id]));
        $this->assertDatabaseMissing('subjects', ['id' => $subject->id]);

        $this->actingAs($admin)
            ->post(route('admin.levels.store'), [
                'school_id' => $school->id,
                'name' => 'Kelas 1',
            ])
            ->assertRedirect(route('admin.levels.index', ['school_id' => $school->id]));

        $level = Level::where('school_id', $school->id)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.levels.index', ['school_id' => $school->id]))
            ->assertOk()
            ->assertSee('Kelas 1')
            ->assertSee('Tingkat / Kelas Baru');

        $this->actingAs($admin)
            ->put(route('admin.levels.update', $level), [
                'school_id' => $school->id,
                'name' => 'Kelas 2',
            ])
            ->assertRedirect(route('admin.levels.index', ['school_id' => $school->id]));

        $this->assertDatabaseHas('levels', [
            'id' => $level->id,
            'name' => 'Kelas 2',
            'school_id' => $school->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.levels.destroy', $level), ['school_id' => $school->id])
            ->assertRedirect(route('admin.levels.index', ['school_id' => $school->id]));
        $this->assertDatabaseMissing('levels', ['id' => $level->id]);
    }

    public function test_operator_cannot_manage_catalog_items_outside_their_school(): void
    {
        $school = School::create(['name' => 'Sekolah Operator']);
        $otherSchool = School::create(['name' => 'Sekolah Lain']);
        $operator = User::factory()->create(['school_id' => $school->id]);
        $operator->assignRole(Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']));
        $otherSubject = Subject::create(['school_id' => $otherSchool->id, 'name' => 'Mapel Rahasia']);

        $this->actingAs($operator)
            ->get(route('admin.subjects.index'))
            ->assertOk()
            ->assertDontSee('Mapel Rahasia');

        $this->actingAs($operator)
            ->put(route('admin.subjects.update', $otherSubject), [
                'name' => 'Diubah',
            ])
            ->assertNotFound();

        $this->actingAs($operator)
            ->post(route('admin.levels.store'), [
                'school_id' => $otherSchool->id,
                'name' => 'Kelas Salah Sekolah',
            ])
            ->assertRedirect(route('admin.levels.index', ['school_id' => $school->id]));

        $this->assertDatabaseHas('levels', [
            'school_id' => $school->id,
            'name' => 'Kelas Salah Sekolah',
        ]);
        $this->assertDatabaseMissing('levels', [
            'school_id' => $otherSchool->id,
            'name' => 'Kelas Salah Sekolah',
        ]);
    }

    public function test_subject_or_level_in_use_by_an_exam_cannot_be_deleted(): void
    {
        $school = School::create(['name' => 'Sekolah Terpakai']);
        $admin = User::factory()->create(['school_id' => $school->id]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Mapel Terpakai']);
        $level = Level::create(['school_id' => $school->id, 'name' => 'Kelas Terpakai']);
        $examType = ExamType::create(['school_id' => $school->id, 'name' => 'Ujian']);
        $exam = Exam::create([
            'school_id' => $school->id,
            'teacher_id' => $admin->id,
            'exam_type_id' => $examType->id,
            'level_id' => $level->id,
            'subject_id' => $subject->id,
            'title' => 'Ujian Terhubung',
            'slug' => 'ujian-terhubung',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.subjects.destroy', $subject), ['school_id' => $school->id])
            ->assertRedirect(route('admin.subjects.index', ['school_id' => $school->id]))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('admin.levels.destroy', $level), ['school_id' => $school->id])
            ->assertRedirect(route('admin.levels.index', ['school_id' => $school->id]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('exams', ['id' => $exam->id]);
        $this->assertDatabaseHas('subjects', ['id' => $subject->id]);
        $this->assertDatabaseHas('levels', ['id' => $level->id]);
    }
}
