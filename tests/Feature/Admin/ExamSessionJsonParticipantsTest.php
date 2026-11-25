<?php

namespace Tests\Feature\Admin;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\Level;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExamSessionJsonParticipantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_student_participants_by_username_json(): void
    {
        $school = School::create(['name' => 'Sekolah Peserta']);
        $admin = User::factory()->create(['school_id' => $school->id]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $studentRole = Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);

        $exam = Exam::create([
            'school_id' => $school->id,
            'teacher_id' => $admin->id,
            'level_id' => Level::create(['name' => 'Umum'])->id,
            'subject_id' => Subject::create(['name' => 'Umum'])->id,
            'exam_type_id' => ExamType::create([
                'school_id' => $school->id,
                'name' => 'Ujian',
            ])->id,
            'title' => 'Ujian Peserta JSON',
            'slug' => 'ujian-peserta-json',
        ]);
        $session = ExamSession::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'session_name' => 'Sesi JSON',
            'token' => 'ABC123',
            'start_time' => now(),
            'end_time' => now()->addHour(),
        ]);

        $student = User::factory()->create([
            'username' => 'siswa-json',
            'school_id' => $school->id,
        ]);
        $student->assignRole($studentRole);

        $this->actingAs($admin)
            ->get(route('admin.exam-sessions.students.index', $session))
            ->assertOk()
            ->assertSee('Tambah via JSON')
            ->assertSee('usernames_json');

        $this->actingAs($admin)
            ->post(route('admin.exam-sessions.students.import-json', $session), [
                'usernames_json' => '["siswa-json"]',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', '1 peserta berhasil ditambahkan ke sesi ujian.');

        $this->assertDatabaseHas('exam_attempts', [
            'exam_session_id' => $session->id,
            'user_id' => $student->id,
            'school_id' => $school->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.exam-sessions.students.import-json', $session), [
                'usernames_json' => '["siswa-json"]',
            ])
            ->assertSessionHas('success', 'Semua username sudah terdaftar di sesi ujian.');

        $this->actingAs($admin)
            ->from(route('admin.exam-sessions.students.index', $session))
            ->post(route('admin.exam-sessions.students.import-json', $session), [
                'usernames_json' => '["username-tidak-ada"]',
            ])
            ->assertRedirect(route('admin.exam-sessions.students.index', $session))
            ->assertSessionHasErrors('usernames_json');

        $this->assertDatabaseCount('exam_attempts', 1);
    }

    public function test_json_participants_reject_invalid_json_and_non_student_users(): void
    {
        $school = School::create(['name' => 'Sekolah JSON Invalid']);
        $admin = User::factory()->create(['school_id' => $school->id]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);
        $teacher = User::factory()->create(['username' => 'guru-json']);
        $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
        $exam = Exam::create([
            'school_id' => $school->id,
            'teacher_id' => $admin->id,
            'level_id' => Level::create(['name' => 'Umum'])->id,
            'subject_id' => Subject::create(['name' => 'Umum'])->id,
            'title' => 'Ujian JSON Invalid',
            'slug' => 'ujian-json-invalid',
        ]);
        $session = ExamSession::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'session_name' => 'Sesi JSON Invalid',
            'token' => 'DEF456',
            'start_time' => now(),
            'end_time' => now()->addHour(),
        ]);

        foreach (['{"username":"guru-json"}', '["guru-json"]'] as $json) {
            $this->actingAs($admin)
                ->from(route('admin.exam-sessions.students.index', $session))
                ->post(route('admin.exam-sessions.students.import-json', $session), [
                    'usernames_json' => $json,
                ])
                ->assertRedirect(route('admin.exam-sessions.students.index', $session))
                ->assertSessionHasErrors('usernames_json');
        }

        $this->assertDatabaseCount('exam_attempts', 0);
    }
}
