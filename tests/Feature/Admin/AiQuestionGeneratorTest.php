<?php

namespace Tests\Feature\Admin;

use App\Models\Exam;
use App\Models\ExamType;
use App\Models\Level;
use App\Models\Question;
use App\Models\School;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiQuestionGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Exam $exam;

    private array $examSections;

    protected function setUp(): void
    {
        parent::setUp();

        $school = School::create(['name' => 'Sekolah Ujian']);
        $this->admin = User::factory()->create(['school_id' => $school->id]);
        $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $examType = ExamType::create(['school_id' => $school->id, 'name' => 'CPNS']);
        $level = Level::create(['name' => 'Umum']);
        $subject = Subject::create(['name' => 'CPNS']);
        $this->exam = Exam::create([
            'school_id' => $school->id,
            'teacher_id' => $this->admin->id,
            'exam_type_id' => $examType->id,
            'level_id' => $level->id,
            'subject_id' => $subject->id,
            'title' => 'Simulasi CPNS',
            'slug' => 'simulasi-cpns',
        ]);

        $sections = [
            Section::create(['abbreviation' => 'TIU', 'name' => 'Tes Intelegensia Umum']),
            Section::create(['abbreviation' => 'TKP', 'name' => 'Tes Karakteristik Pribadi']),
        ];
        $this->examSections = collect($sections)->map(fn (Section $section, int $index) => $this->exam->sections()->create([
            'section_id' => $section->id,
            'order' => $index + 1,
        ]))->all();
    }

    public function test_generator_uses_the_exam_route_key_and_offers_tkp_and_exam_sections(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.exams.soal.ai_generator', $this->exam))
            ->assertOk()
            ->assertSee(route('admin.exams.soal.index', $this->exam), false)
            ->assertSee('TKP Berbobot (CPNS)')
            ->assertSee('TKP - Tes Karakteristik Pribadi')
            ->assertSee('TIU - Tes Intelegensia Umum');
    }

    public function test_essay_editor_offers_manual_and_ai_reference_answer_entry(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.exams.soal.create', $this->exam))
            ->assertOk()
            ->assertSee('Acuan Jawaban')
            ->assertSee('Buat dengan AI')
            ->assertSee('Isian Singkat')
            ->assertSee('Uraian')
            ->assertSee(route('admin.exams.soal.generate-reference', $this->exam), false);
    }

    public function test_ai_can_generate_an_editable_essay_reference_draft(): void
    {
        config(['services.deepseek.key' => 'test-key']);
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Fotosintesis mengubah energi cahaya menjadi energi kimia.'],
                ]],
            ]),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.exams.soal.generate-reference', $this->exam), [
                'question' => '<p>Jelaskan proses fotosintesis.</p>',
                'max_score' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('reference_answer', 'Fotosintesis mengubah energi cahaya menjadi energi kimia.');

        Http::assertSent(function (ClientRequest $request): bool {
            $prompt = json_decode($request->data()['messages'][1]['content'], true);

            return $prompt['question'] === 'Jelaskan proses fotosintesis.'
                && (float) $prompt['maximum_score'] === 5.0;
        });
    }

    public function test_ai_reference_generation_reports_missing_deepseek_configuration(): void
    {
        config(['services.deepseek.key' => null]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.exams.soal.generate-reference', $this->exam), [
                'question' => 'Jelaskan proses fotosintesis.',
            ])
            ->assertStatus(503)
            ->assertJsonPath('message', 'DEEPSEEK_API_KEY belum dikonfigurasi di file .env.');
    }

    public function test_manual_essay_reference_is_saved_with_the_question(): void
    {
        $section = $this->examSections[0];
        $reference = '<p>Fotosintesis menghasilkan glukosa dan oksigen.</p>';

        $this->actingAs($this->admin)
            ->postJson(route('admin.exams.soal.store', $this->exam), [
                'type' => 'essay',
                'content' => base64_encode('<p>Jelaskan proses fotosintesis.</p>'),
                'explanation' => null,
                'exam_section_id' => $section->id,
                'manual_grading' => true,
                'max_score' => 5,
                'options' => [[
                    'option_text' => base64_encode($reference),
                    'is_correct' => true,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $question = Question::where('exam_section_id', $section->id)->firstOrFail();
        $this->assertSame('essay', $question->type);
        $this->assertTrue($question->manual_grading);
        $this->assertSame('5.00', $question->max_score);
        $this->assertSame($reference, $question->options()->firstOrFail()->option_text);
    }

    public function test_short_answer_keeps_multiple_exact_accepted_answers(): void
    {
        $section = $this->examSections[0];

        $this->actingAs($this->admin)
            ->postJson(route('admin.exams.soal.store', $this->exam), [
                'type' => 'short_answer',
                'content' => base64_encode('<p>Sebutkan nama ibu kota Indonesia.</p>'),
                'explanation' => null,
                'exam_section_id' => $section->id,
                'options' => [
                    ['option_text' => base64_encode('Jakarta'), 'is_correct' => true],
                    ['option_text' => base64_encode('DKI Jakarta'), 'is_correct' => true],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $question = Question::where('exam_section_id', $section->id)->firstOrFail();
        $this->assertSame('essay', $question->type);
        $this->assertFalse($question->manual_grading);
        $this->assertSame(['Jakarta', 'DKI Jakarta'], $question->options()->orderBy('id')->pluck('option_text')->all());
    }

    public function test_tkp_question_and_score_weights_are_saved_to_the_selected_exam_section(): void
    {
        $section = $this->examSections[1];
        $questionData = [[
            'type' => 'tkp',
            'content' => '<p>Bagaimana Anda merespons keluhan warga?</p>',
            'explanation' => '<p>Dahulukan pelayanan yang profesional.</p>',
            'options' => [
                ['option_text' => 'Mengabaikan keluhan.', 'is_correct' => false, 'score_weight' => 1],
                ['option_text' => 'Menunda tanpa alasan.', 'is_correct' => false, 'score_weight' => 2],
                ['option_text' => 'Mengarahkan ke petugas lain.', 'is_correct' => false, 'score_weight' => 3],
                ['option_text' => 'Mendengarkan dan menindaklanjuti.', 'is_correct' => false, 'score_weight' => 4],
                ['option_text' => 'Mendengar, memeriksa, lalu memberi solusi.', 'is_correct' => false, 'score_weight' => 5],
            ],
        ]];

        $this->actingAs($this->admin)
            ->post(route('admin.exams.soal.ai_preview', $this->exam), [
                'exam_section_id' => $section->id,
                'json_data' => json_encode($questionData),
            ])
            ->assertOk()
            ->assertSee('TKP - Tes Karakteristik Pribadi')
            ->assertSee('Bobot 5');

        $this->actingAs($this->admin)
            ->post(route('admin.soal.import_json_store', $this->exam), [
                'exam_section_id' => $section->id,
                'json_data' => base64_encode(json_encode($questionData)),
                'selected_indexes' => [0],
            ])
            ->assertRedirect(route('admin.exams.soal.index', [
                'exam' => $this->exam,
                'section_id' => $section->id,
            ]));

        $question = Question::where('content', $questionData[0]['content'])->firstOrFail();
        $this->assertSame($section->id, $question->exam_section_id);
        $this->assertSame([1.0, 2.0, 3.0, 4.0, 5.0], $question->options()->orderBy('id')->pluck('score_weight')->all());
    }

    public function test_tkp_preview_rejects_missing_or_invalid_score_weights(): void
    {
        $section = $this->examSections[1];
        $questionData = [[
            'type' => 'tkp',
            'content' => '<p>Bagaimana Anda merespons keluhan warga?</p>',
            'options' => [
                ['option_text' => 'Respons pertama.', 'score_weight' => 1],
                ['option_text' => 'Respons kedua.', 'score_weight' => 2],
                ['option_text' => 'Respons ketiga.', 'score_weight' => 3],
                ['option_text' => 'Respons keempat.', 'score_weight' => 3],
                ['option_text' => 'Respons kelima.', 'score_weight' => 5],
            ],
        ]];
        $generatorUrl = route('admin.exams.soal.ai_generator', $this->exam);

        $this->actingAs($this->admin)
            ->from($generatorUrl)
            ->post(route('admin.exams.soal.ai_preview', $this->exam), [
                'exam_section_id' => $section->id,
                'json_data' => json_encode($questionData),
            ])
            ->assertRedirect($generatorUrl)
            ->assertSessionHasErrors('error');
    }
}
