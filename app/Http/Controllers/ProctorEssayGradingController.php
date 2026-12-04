<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Models\ExamSection;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Services\AttemptScoringService;
use App\Services\EssayAiGradingException;
use App\Services\EssayAiGradingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProctorEssayGradingController extends Controller
{
    public function manualIndex(ExamSession $examSession)
    {
        $this->ensureCanGrade($examSession);

        $questions = $examSession->exam->questions()
            ->where('questions.type', 'essay')
            ->with('options')
            ->orderBy('exam_section_id')
            ->orderBy('questions.id')
            ->get();
        $attemptIds = ExamAttempt::where('exam_session_id', $examSession->id)->pluck('id');
        $answersByQuestion = $attemptIds->isEmpty() || $questions->isEmpty()
            ? collect()
            : StudentAnswer::withoutGlobalScopes()
                ->whereIn('exam_attempt_id', $attemptIds)
                ->whereIn('question_id', $questions->modelKeys())
                ->get()
                ->groupBy('question_id');

        $questions->each(function (Question $question) use ($answersByQuestion) {
            $answers = $answersByQuestion->get($question->id, collect())
                ->filter(fn (StudentAnswer $answer) => $this->hasAnswer($answer->answer));
            $question->setAttribute('answered_count', $answers->count());
            $question->setAttribute('graded_count', $answers->filter(fn ($answer) => $answer->graded_at)->count());
        });

        $participantCount = $attemptIds->count();

        return view('proctor.manual-grading.index', compact(
            'examSession',
            'questions',
            'participantCount'
        ));
    }

    public function manualQuestion(ExamSession $examSession, Question $question)
    {
        $this->ensureCanGrade($examSession);
        $this->ensureGradeableEssayBelongsToSession($examSession, $question);
        $question->loadMissing(['options', 'section.scoringProfile']);

        $attempts = ExamAttempt::with('user')
            ->where('exam_session_id', $examSession->id)
            ->get()
            ->sortBy(fn (ExamAttempt $attempt) => mb_strtolower($attempt->user?->name ?? ''))
            ->values();
        $answers = $attempts->isEmpty()
            ? collect()
            : StudentAnswer::withoutGlobalScopes()
                ->whereIn('exam_attempt_id', $attempts->modelKeys())
                ->where('question_id', $question->id)
                ->get()
                ->keyBy('exam_attempt_id');
        $profile = $question->section?->scoringProfile;
        $scoring = app(AttemptScoringService::class);
        $maximum = $scoring->scoreQuestion($question, 'grading-preview', $profile)['maximum'];
        $participants = $attempts->map(function (ExamAttempt $attempt) use ($answers, $question, $profile, $scoring, $maximum) {
            $answer = $answers->get($attempt->id);
            $hasAnswer = $answer && $this->hasAnswer($answer->answer);
            $score = $hasAnswer
                ? $scoring->scoreQuestion(
                    $question,
                    $answer->answer,
                    $profile,
                    $answer->graded_at ? (float) $answer->score : null
                )
                : ['score' => 0.0, 'maximum' => $question->manual_grading ? (float) $question->max_score : 1.0];
            $answerText = $answer?->answer;
            if (! is_string($answerText)) {
                $answerText = $answerText === null
                    ? ''
                    : (json_encode($answerText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
            }

            return [
                'attempt' => $attempt,
                'answer' => $answer,
                'has_answer' => (bool) $hasAnswer,
                'answer_text' => $answerText,
                'score' => $score['score'],
                'maximum' => $maximum,
            ];
        });

        return view('proctor.manual-grading.question', compact(
            'examSession',
            'question',
            'participants',
            'maximum'
        ))->with('answerCount', $participants->filter(fn ($participant) => $participant['has_answer'])->count());
    }

    public function grade(Request $request, ExamSession $examSession, int $answerId)
    {
        $this->ensureCanGrade($examSession);

        $answer = StudentAnswer::withoutGlobalScopes()->findOrFail($answerId);
        $attempt = ExamAttempt::whereKey($answer->exam_attempt_id)
            ->where('exam_session_id', $examSession->id)
            ->firstOrFail();
        $question = Question::withoutGlobalScopes()->findOrFail($answer->question_id);
        $this->ensureGradeableEssayBelongsToSession($examSession, $question);
        $question->loadMissing(['section.scoringProfile', 'options']);
        $maximum = app(AttemptScoringService::class)->scoreQuestion(
            $question,
            'grading-preview',
            $question->section?->scoringProfile
        )['maximum'];

        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:'.$maximum],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($answer, $attempt, $data) {
            $answer->update([
                'score' => round((float) $data['score'], 2),
                'grading_method' => 'manual',
                'grading_feedback' => $data['feedback'] ?? null,
                'graded_by' => auth()->id(),
                'graded_at' => now(),
            ]);

            if ($attempt->status === 'completed') {
                app(AttemptScoringService::class)->scoreAttempt($attempt);
            }
        });

        $message = 'Nilai berhasil disimpan.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'score' => round((float) $data['score'], 2),
                'maximum' => $maximum,
            ]);
        }

        return back()->with('success', $message);
    }

    public function gradeAllManual(Request $request, ExamSession $examSession, Question $question)
    {
        $this->ensureCanGrade($examSession);
        $this->ensureGradeableEssayBelongsToSession($examSession, $question);
        $question->loadMissing(['section.scoringProfile', 'options']);
        $maximum = app(AttemptScoringService::class)->scoreQuestion(
            $question,
            'grading-preview',
            $question->section?->scoringProfile
        )['maximum'];

        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.score' => ['required', 'numeric', 'min:0', 'max:'.$maximum],
            'answers.*.feedback' => ['nullable', 'string', 'max:2000'],
        ]);
        $answerIds = array_keys($data['answers']);
        if (collect($answerIds)->contains(fn ($id) => ! ctype_digit((string) $id))) {
            throw ValidationException::withMessages(['answers' => 'Daftar jawaban tidak valid.']);
        }

        $attempts = ExamAttempt::where('exam_session_id', $examSession->id)->get()->keyBy('id');
        $answers = StudentAnswer::withoutGlobalScopes()
            ->whereIn('exam_attempt_id', $attempts->modelKeys())
            ->where('question_id', $question->id)
            ->whereIn('id', $answerIds)
            ->get()
            ->keyBy('id');

        if ($answers->count() !== count($data['answers'])) {
            throw ValidationException::withMessages(['answers' => 'Sebagian jawaban tidak ditemukan pada soal dan sesi ini. Muat ulang halaman lalu coba kembali.']);
        }

        $savedGrades = [];
        DB::transaction(function () use ($data, $answers, $attempts, &$savedGrades) {
            $completedAttemptIds = [];

            foreach ($data['answers'] as $answerId => $grade) {
                $answer = $answers->get($answerId);
                $answer->update([
                    'score' => round((float) $grade['score'], 2),
                    'grading_method' => 'manual',
                    'grading_feedback' => $grade['feedback'] ?? null,
                    'graded_by' => auth()->id(),
                    'graded_at' => now(),
                ]);
                $savedGrades[] = [
                    'answer_id' => (int) $answerId,
                    'score' => round((float) $grade['score'], 2),
                    'feedback' => $grade['feedback'] ?? null,
                ];

                if ($attempts->get($answer->exam_attempt_id)?->status === 'completed') {
                    $completedAttemptIds[] = $answer->exam_attempt_id;
                }
            }

            foreach ($attempts->whereIn('id', array_unique($completedAttemptIds)) as $attempt) {
                app(AttemptScoringService::class)->scoreAttempt($attempt);
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($savedGrades).' nilai berhasil disimpan.',
            'graded_count' => count($savedGrades),
            'grades' => $savedGrades,
            'maximum' => $maximum,
        ]);
    }

    public function gradeAllWithAi(
        ExamSession $examSession,
        EssayAiGradingService $gradingService
    ) {
        return $this->gradeWithAi($examSession, $gradingService);
    }

    public function gradeQuestionWithAi(
        ExamSession $examSession,
        Question $question,
        EssayAiGradingService $gradingService
    ) {
        $this->ensureCanGrade($examSession);
        $this->ensureGradeableEssayBelongsToSession($examSession, $question);
        abort_unless($question->manual_grading, 422, 'Koreksi AI hanya tersedia untuk soal uraian.');

        return $this->gradeWithAi($examSession, $gradingService, $question);
    }

    private function gradeWithAi(
        ExamSession $examSession,
        EssayAiGradingService $gradingService,
        ?Question $onlyQuestion = null
    ) {
        $this->ensureCanGrade($examSession);

        $questions = Question::withoutGlobalScopes()
            ->whereIn('exam_section_id', ExamSection::where('exam_id', $examSession->exam_id)->select('id'))
            ->where('type', 'essay')
            ->where('manual_grading', true)
            ->when($onlyQuestion, fn ($query) => $query->whereKey($onlyQuestion->id))
            ->with('options')
            ->orderBy('exam_section_id')
            ->orderBy('id')
            ->get();
        $attempts = ExamAttempt::where('exam_session_id', $examSession->id)
            ->whereIn('status', ['ongoing', 'completed'])
            ->get();

        $answers = $attempts->isEmpty() || $questions->isEmpty()
            ? collect()
            : StudentAnswer::withoutGlobalScopes()
                ->whereIn('exam_attempt_id', $attempts->modelKeys())
                ->whereIn('question_id', $questions->modelKeys())
                ->whereNull('graded_at')
                ->orderBy('question_id')
                ->get()
                ->filter(fn ($answer) => $this->hasAnswer($answer->answer))
                ->values();

        if ($answers->isEmpty()) {
            return response()->json([
                'message' => 'Tidak ada jawaban uraian yang belum dinilai.',
            ], 422);
        }

        $gradesByAnswerId = [];
        $answersByQuestion = $answers->groupBy('question_id');

        try {
            foreach ($questions as $question) {
                $questionAnswers = $answersByQuestion->get($question->id, collect())->values();
                if ($questionAnswers->isEmpty()) {
                    continue;
                }

                $responses = $questionAnswers
                    ->map(fn ($answer) => $this->answerText($answer->answer))
                    ->all();
                $grades = $gradingService->grade($question, $responses);

                foreach ($questionAnswers as $index => $answer) {
                    $gradesByAnswerId[$answer->id] = [
                        ...$grades[$index],
                        'attempt_id' => $answer->exam_attempt_id,
                    ];
                }
            }
        } catch (EssayAiGradingException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->httpStatus);
        }

        $gradedCount = 0;
        DB::transaction(function () use ($attempts, $gradesByAnswerId, &$gradedCount, &$savedGrades) {
            $gradedAttemptIds = [];
            $savedGrades = [];

            foreach ($gradesByAnswerId as $answerId => $grade) {
                $updated = StudentAnswer::withoutGlobalScopes()
                    ->whereKey($answerId)
                    ->whereNull('graded_at')
                    ->update([
                        'score' => $grade['score'],
                        'grading_method' => 'ai',
                        'grading_feedback' => $grade['feedback'],
                        'graded_by' => auth()->id(),
                        'graded_at' => now(),
                    ]);

                if (! $updated) {
                    continue;
                }

                $gradedCount += $updated;
                $gradedAttemptIds[] = $grade['attempt_id'];
                $savedGrades[] = [
                    'answer_id' => (int) $answerId,
                    'score' => $grade['score'],
                    'feedback' => $grade['feedback'],
                ];
            }

            $completedAttemptIds = collect($gradedAttemptIds)
                ->unique()
                ->intersect($attempts->where('status', 'completed')->modelKeys());

            foreach ($attempts->whereIn('id', $completedAttemptIds) as $attempt) {
                app(AttemptScoringService::class)->scoreAttempt($attempt);
            }
        });

        return response()->json([
            'message' => $gradedCount.' jawaban uraian berhasil dikoreksi AI.',
            'graded_count' => $gradedCount,
            'grades' => $savedGrades,
        ]);
    }

    private function ensureCanGrade(ExamSession $examSession): void
    {
        $user = auth()->user();
        $exam = $examSession->exam;

        if (! $user->hasRole('admin')
            && (int) $exam->teacher_id !== (int) $user->id
            && ! $exam->invitedTeachers()->whereKey($user->id)->exists()) {
            abort(403, 'Anda tidak memiliki akses untuk menilai ujian ini.');
        }
    }

    private function ensureGradeableEssayBelongsToSession(ExamSession $examSession, Question $question): void
    {
        abort_unless(
            $question->type === 'essay'
                && ExamSection::where('exam_id', $examSession->exam_id)
                    ->whereKey($question->exam_section_id)
                    ->exists(),
            404
        );
    }

    private function hasAnswer(mixed $answer): bool
    {
        if (is_string($answer)) {
            return trim($answer) !== '';
        }

        return $answer !== null && $answer !== [];
    }

    private function answerText(mixed $answer): string
    {
        if (is_string($answer)) {
            return trim($answer);
        }

        if (is_scalar($answer) || $answer === null) {
            return (string) $answer;
        }

        return json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }
}
