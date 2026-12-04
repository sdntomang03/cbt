<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamSection;
use App\Models\ExamSession;
use App\Models\Level;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use App\Services\AttemptScoringService;

class ProctorEssayGradingTest extends TestCase
{
    use RefreshDatabase;

    private User $grader;

    private ExamSession $examSession;

    private Question $question;

    protected function setUp(): void
    {
        parent::setUp();

        $school = School::create(['name' => 'Sekolah Essay Test']);
        $this->grader = User::factory()->create(['school_id' => $school->id]);
        $this->grader->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $exam = Exam::create([
            'school_id' => $school->id,
            'teacher_id' => $this->grader->id,
            'level_id' => Level::create(['name' => 'Kelas Essay'])->id,
            'subject_id' => Subject::create(['name' => 'Mapel Essay'])->id,
            'title' => 'Ujian Essay',
            'slug' => 'ujian-essay',
            'status' => 'published',
        ]);
        $this->examSession = ExamSession::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'session_name' => 'Sesi Essay',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        $section = Section::create(['name' => 'Essay', 'abbreviation' => 'ES']);
        $examSection = ExamSection::create([
            'exam_id' => $exam->id,
            'section_id' => $section->id,
            'order' => 1,
        ]);
        $this->question = Question::create([
            'exam_section_id' => $examSection->id,
            'user_id' => $this->grader->id,
            'type' => 'essay',
            'content' => 'Jelaskan konsep pengujian.',
            'manual_grading' => true,
            'max_score' => 5,
        ]);
        QuestionOption::create([
            'question_id' => $this->question->id,
            'option_text' => 'Referensi konsep',
            'is_correct' => true,
        ]);
    }

    public function test_teacher_can_manually_grade_and_recalculate_a_completed_attempt(): void
    {
        $student = User::factory()->create(['school_id' => $this->grader->school_id]);
        $attempt = $this->createAttempt($student, 'completed');
        $answer = $this->createAnswer($attempt, 'Penjelasan siswa');

        $response = $this->actingAs($this->grader)->post(
            route('proctor.sessions.answers.grade', [$this->examSession, $answer->id]),
            ['score' => 3.5, 'feedback' => 'Penjelasan cukup lengkap.']
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'score' => 3.5,
            'grading_method' => 'manual',
            'grading_feedback' => 'Penjelasan cukup lengkap.',
            'graded_by' => $this->grader->id,
        ]);
        $this->assertNotNull($answer->fresh()->graded_at);
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'raw_score' => 3.5,
            'final_score' => 70,
        ]);
    }

    public function test_manual_grade_endpoint_returns_json_for_ajax_requests(): void
    {
        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'ongoing');
        $answer = $this->createAnswer($attempt, 'Penjelasan siswa');

        $this->actingAs($this->grader)
            ->postJson(route('proctor.sessions.answers.grade', [$this->examSession, $answer->id]), [
                'score' => 3.25,
                'feedback' => 'Bagus.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Nilai berhasil disimpan.')
            ->assertJsonPath('score', 3.25)
            ->assertJsonPath('maximum', 5);

        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'score' => 3.25,
            'grading_method' => 'manual',
        ]);
    }

    public function test_manual_grading_can_save_scores_for_all_answers_in_one_request(): void
    {
        $completedStudent = User::factory()->create();
        $completedAttempt = $this->createAttempt($completedStudent, 'completed');
        $completedAnswer = $this->createAnswer($completedAttempt, 'Jawaban siswa satu');

        $ongoingStudent = User::factory()->create();
        $ongoingAttempt = $this->createAttempt($ongoingStudent, 'ongoing');
        $ongoingAnswer = $this->createAnswer($ongoingAttempt, 'Jawaban siswa dua');

        $this->actingAs($this->grader)
            ->postJson(route('proctor.sessions.manual-grading.grade-all', [$this->examSession, $this->question]), [
                'answers' => [
                    $completedAnswer->id => ['score' => 4, 'feedback' => 'Bagus.'],
                    $ongoingAnswer->id => ['score' => 2.5, 'feedback' => 'Cukup.'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('graded_count', 2)
            ->assertJsonPath('grades.0.score', 4)
            ->assertJsonPath('grades.1.score', 2.5);

        $this->assertDatabaseHas('student_answers', [
            'id' => $completedAnswer->id,
            'score' => 4,
            'grading_method' => 'manual',
            'grading_feedback' => 'Bagus.',
            'graded_by' => $this->grader->id,
        ]);
        $this->assertDatabaseHas('student_answers', [
            'id' => $ongoingAnswer->id,
            'score' => 2.5,
            'grading_method' => 'manual',
            'grading_feedback' => 'Cukup.',
        ]);
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $completedAttempt->id,
            'raw_score' => 4,
            'final_score' => 80,
        ]);
    }

    public function test_manual_bulk_grading_rejects_answers_outside_the_selected_question_or_session(): void
    {
        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'ongoing');
        $otherQuestion = Question::create([
            'exam_section_id' => $this->question->exam_section_id,
            'user_id' => $this->grader->id,
            'type' => 'essay',
            'content' => 'Soal lain.',
            'manual_grading' => true,
            'max_score' => 5,
        ]);
        $answer = StudentAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $otherQuestion->id,
            'answer' => 'Jawaban lain.',
        ]);

        $this->actingAs($this->grader)
            ->postJson(route('proctor.sessions.manual-grading.grade-all', [$this->examSession, $this->question]), [
                'answers' => [
                    $answer->id => ['score' => 4, 'feedback' => null],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('answers');

        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'graded_at' => null,
        ]);
    }

    public function test_manual_grade_rejects_scores_above_the_question_maximum(): void
    {
        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'completed');
        $answer = $this->createAnswer($attempt, 'Jawaban siswa');

        $this->actingAs($this->grader)
            ->from(route('proctor.monitor', $this->examSession))
            ->post(route('proctor.sessions.answers.grade', [$this->examSession, $answer->id]), [
                'score' => 5.01,
            ])
            ->assertSessionHasErrors('score');

        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'score' => 0,
            'graded_at' => null,
        ]);
    }

    public function test_manual_grading_pages_list_questions_and_answers_for_all_participants(): void
    {
        $sectionId = $this->question->exam_section_id;
        $shortAnswerQuestion = Question::create([
            'exam_section_id' => $sectionId,
            'user_id' => $this->grader->id,
            'type' => 'essay',
            'content' => 'Sebutkan ibu kota Indonesia.',
            'manual_grading' => false,
        ]);
        QuestionOption::create([
            'question_id' => $shortAnswerQuestion->id,
            'option_text' => 'Jakarta',
            'is_correct' => true,
        ]);

        $firstStudent = User::factory()->create(['name' => 'Peserta Satu']);
        $secondStudent = User::factory()->create(['name' => 'Peserta Dua']);
        $firstAttempt = $this->createAttempt($firstStudent, 'completed');
        $secondAttempt = $this->createAttempt($secondStudent, 'completed');
        $this->createAnswer($firstAttempt, 'Jakarta');
        $this->createAnswer($secondAttempt, 'DKI Jakarta');
        StudentAnswer::create([
            'exam_attempt_id' => $firstAttempt->id,
            'question_id' => $shortAnswerQuestion->id,
            'answer' => 'Jakarta',
        ]);
        StudentAnswer::create([
            'exam_attempt_id' => $secondAttempt->id,
            'question_id' => $shortAnswerQuestion->id,
            'answer' => 'Bandung',
        ]);

        $this->actingAs($this->grader)
            ->get(route('proctor.sessions.manual-grading.index', $this->examSession))
            ->assertOk()
            ->assertSee('Isian Singkat')
            ->assertSee('Uraian')
            ->assertSee('Sebutkan ibu kota Indonesia.')
            ->assertSee('Jelaskan konsep pengujian.');

        $this->actingAs($this->grader)
            ->get(route('proctor.sessions.manual-grading.question', [$this->examSession, $shortAnswerQuestion]))
            ->assertOk()
            ->assertSee('Peserta Satu')
            ->assertSee('Peserta Dua')
            ->assertSee('Jakarta')
            ->assertSee('Bandung')
            ->assertSee('Simpan Koreksi Semua Siswa')
            ->assertSee('Nilai Jawaban Belum Dinilai dengan AI');
    }

    public function test_manual_correction_can_override_a_short_answer_score(): void
    {
        $this->question->delete();
        $question = Question::create([
            'exam_section_id' => ExamSection::where('exam_id', $this->examSession->exam_id)->value('id'),
            'user_id' => $this->grader->id,
            'type' => 'essay',
            'content' => 'Sebutkan ibu kota Indonesia.',
            'manual_grading' => false,
        ]);
        QuestionOption::create([
            'question_id' => $question->id,
            'option_text' => 'Jakarta',
            'is_correct' => true,
        ]);
        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'completed');
        $answer = StudentAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $question->id,
            'answer' => 'Jawaban yang dinilai manual',
        ]);

        $this->actingAs($this->grader)
            ->post(route('proctor.sessions.answers.grade', [$this->examSession, $answer->id]), [
                'score' => 0.5,
                'feedback' => 'Diberi nilai parsial oleh guru.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'score' => 0.5,
            'grading_method' => 'manual',
            'grading_feedback' => 'Diberi nilai parsial oleh guru.',
        ]);
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'raw_score' => 0.5,
            'final_score' => 50,
        ]);
    }

    public function test_ungraded_manual_essay_does_not_keep_an_old_automatic_score(): void
    {
        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'ongoing');
        $answer = $this->createAnswer($attempt, 'Jawaban siswa');
        $answer->update(['score' => 4]);

        app(AttemptScoringService::class)->scoreAttempt($attempt);

        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'score' => 0,
            'graded_at' => null,
        ]);
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'raw_score' => 0,
            'final_score' => 0,
        ]);
    }

    public function test_student_analysis_shows_manual_grade_form_and_maximum_score(): void
    {
        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'completed');
        $this->createAnswer($attempt, 'Jawaban siswa');

        $this->actingAs($this->grader)
            ->get(route('proctor.sessions.student-analysis', [$this->examSession, $student]))
            ->assertOk()
            ->assertSee('Simpan Nilai Manual')
            ->assertSee('Nilai (maks. 5.00)')
            ->assertSee('Jawaban siswa');
    }

    public function test_monitor_offers_ai_grading_with_a_privacy_confirmation(): void
    {
        config(['services.deepseek.key' => 'test-key']);

        $this->actingAs($this->grader)
            ->get(route('proctor.monitor', $this->examSession))
            ->assertOk()
            ->assertSee('Koreksi Uraian AI')
            ->assertSee('Koreksi Manual')
            ->assertSee('Teks soal dan jawaban siswa yang belum dinilai akan dikirim ke DeepSeek AI tanpa nama siswa.');
    }

    public function test_ai_grading_only_grades_ungraded_answers_and_recalculates_scores(): void
    {
        config(['services.deepseek.key' => 'test-key']);
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'grades' => [
                                ['index' => 0, 'score' => 4, 'feedback' => 'Penjelasan sudah baik.'],
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $alreadyGradedStudent = User::factory()->create();
        $alreadyGradedAttempt = $this->createAttempt($alreadyGradedStudent, 'completed');
        $alreadyGradedAnswer = $this->createAnswer($alreadyGradedAttempt, 'Nilai manual');
        $alreadyGradedAnswer->update([
            'score' => 2,
            'grading_method' => 'manual',
            'graded_by' => $this->grader->id,
            'graded_at' => now(),
        ]);

        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'completed');
        $answer = $this->createAnswer($attempt, 'Jawaban untuk AI');

        $response = $this->actingAs($this->grader)->postJson(
            route('proctor.sessions.grade-essays-ai', $this->examSession)
        );

        $response->assertOk()
            ->assertJsonPath('graded_count', 1);
        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'score' => 4,
            'grading_method' => 'ai',
            'grading_feedback' => 'Penjelasan sudah baik.',
        ]);
        $this->assertDatabaseHas('student_answers', [
            'id' => $alreadyGradedAnswer->id,
            'score' => 2,
            'grading_method' => 'manual',
        ]);
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'raw_score' => 4,
            'final_score' => 80,
        ]);

        Http::assertSent(function (ClientRequest $request): bool {
            $payload = json_decode($request->data()['messages'][1]['content'], true);

            return count($payload['responses']) === 1
                && $payload['responses'][0]['answer'] === 'Jawaban untuk AI'
                && ! array_key_exists('student_id', $payload['responses'][0])
                && ! array_key_exists('student_name', $payload['responses'][0]);
        });
    }

    public function test_question_page_ai_grades_all_ungraded_answers_for_that_question_only(): void
    {
        config(['services.deepseek.key' => 'test-key']);
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'grades' => [
                                ['index' => 0, 'score' => 3, 'feedback' => 'Penjelasan cukup.'],
                                ['index' => 1, 'score' => 4, 'feedback' => 'Penjelasan baik.'],
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $firstStudent = User::factory()->create();
        $firstAttempt = $this->createAttempt($firstStudent, 'completed');
        $firstAnswer = $this->createAnswer($firstAttempt, 'Jawaban satu');
        $secondStudent = User::factory()->create();
        $secondAttempt = $this->createAttempt($secondStudent, 'ongoing');
        $secondAnswer = $this->createAnswer($secondAttempt, 'Jawaban dua');

        $otherQuestion = Question::create([
            'exam_section_id' => $this->question->exam_section_id,
            'user_id' => $this->grader->id,
            'type' => 'essay',
            'content' => 'Soal lain.',
            'manual_grading' => true,
            'max_score' => 5,
        ]);
        $otherAnswer = StudentAnswer::create([
            'exam_attempt_id' => $firstAttempt->id,
            'question_id' => $otherQuestion->id,
            'answer' => 'Jawaban untuk soal lain.',
        ]);

        $this->actingAs($this->grader)
            ->postJson(route('proctor.sessions.manual-grading.grade-ai', [$this->examSession, $this->question]))
            ->assertOk()
            ->assertJsonPath('graded_count', 2)
            ->assertJsonPath('grades.0.answer_id', $firstAnswer->id)
            ->assertJsonPath('grades.1.answer_id', $secondAnswer->id);

        $this->assertDatabaseHas('student_answers', [
            'id' => $firstAnswer->id,
            'score' => 3,
            'grading_method' => 'ai',
        ]);
        $this->assertDatabaseHas('student_answers', [
            'id' => $secondAnswer->id,
            'score' => 4,
            'grading_method' => 'ai',
        ]);
        $this->assertDatabaseHas('student_answers', [
            'id' => $otherAnswer->id,
            'graded_at' => null,
        ]);
        $this->assertDatabaseHas('exam_attempts', [
            'id' => $firstAttempt->id,
            'raw_score' => 3,
            'final_score' => 30,
        ]);
    }

    public function test_ai_grading_surfaces_service_failures_without_changing_answers(): void
    {
        config(['services.deepseek.key' => 'test-key']);
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $student = User::factory()->create();
        $attempt = $this->createAttempt($student, 'completed');
        $answer = $this->createAnswer($attempt, 'Jawaban siswa');

        $this->actingAs($this->grader)->postJson(
            route('proctor.sessions.grade-essays-ai', $this->examSession)
        )->assertStatus(502)
            ->assertJsonPath('message', 'Layanan AI gagal mengoreksi jawaban uraian.');

        $this->assertDatabaseHas('student_answers', [
            'id' => $answer->id,
            'score' => 0,
            'graded_at' => null,
        ]);
    }

    private function createAttempt(User $student, string $status): ExamAttempt
    {
        return ExamAttempt::create([
            'exam_session_id' => $this->examSession->id,
            'user_id' => $student->id,
            'status' => $status,
        ]);
    }

    private function createAnswer(ExamAttempt $attempt, string $text): StudentAnswer
    {
        return StudentAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $this->question->id,
            'answer' => $text,
        ]);
    }
}
