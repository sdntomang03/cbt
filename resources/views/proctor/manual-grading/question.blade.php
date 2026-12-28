<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-black text-slate-800">Koreksi Jawaban</h2>
                <p class="mt-1 text-xs font-bold uppercase tracking-widest text-slate-400">
                    {{ $examSession->exam->title }} · {{ $examSession->session_name }}
                </p>
            </div>
            <a href="{{ route('proctor.sessions.manual-grading.index', $examSession) }}"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">
                <i class="fas fa-arrow-left mr-2"></i>Daftar Soal
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="rounded-xl border-l-4 border-emerald-500 bg-emerald-50 p-4 font-bold text-emerald-700">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border-l-4 border-rose-500 bg-rose-50 p-4 text-rose-700">
                <p class="font-black">Nilai belum dapat disimpan:</p>
                <ul class="mt-1 list-inside list-disc text-sm font-bold">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-wide {{ $question->manual_grading ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">
                    {{ $question->manual_grading ? 'Uraian' : 'Isian Singkat' }}
                </span>
                <span class="text-xs font-bold text-slate-500">Nilai maksimal {{ number_format((float) $maximum, 2) }}</span>
            </div>
            <div class="prose prose-slate max-w-none text-slate-800">{!! \App\Support\HtmlSanitizer::clean($question->content) !!}</div>
            @if($question->options->isNotEmpty())
                <div class="mt-5 rounded-xl border border-emerald-100 bg-emerald-50 p-4">
                    <p class="mb-2 text-xs font-black uppercase tracking-wide text-emerald-700">
                        {{ $question->manual_grading ? 'Acuan Jawaban' : 'Kemungkinan Jawaban Isian Singkat' }}
                    </p>
                    @foreach($question->options->where('is_correct', true) as $option)
                        <div class="prose prose-sm max-w-none text-emerald-900">{!! \App\Support\HtmlSanitizer::clean($option->option_text) !!}</div>
                    @endforeach
                </div>
            @endif
        </section>

        @if($question->manual_grading && $answerCount > 0)
            <form action="{{ route('proctor.sessions.manual-grading.grade-ai', [$examSession, $question]) }}"
                method="POST" data-ai-grade-form>
                @csrf
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-violet-200 bg-violet-50 p-5">
                    <div class="max-w-2xl text-sm font-semibold text-violet-900">
                        <p class="font-black">Koreksi AI untuk jawaban uraian</p>
                        <p class="mt-1 text-xs leading-relaxed">
                            AI akan menilai semua jawaban uraian yang belum dinilai pada soal ini. Teks soal dan jawaban dikirim ke DeepSeek tanpa nama siswa; nilai yang sudah tersimpan tidak akan ditimpa.
                        </p>
                    </div>
                    <button type="submit" data-ai-grade-submit
                        class="rounded-xl bg-violet-700 px-4 py-3 text-xs font-black text-white hover:bg-violet-800">
                        <i class="fas fa-wand-magic-sparkles mr-1"></i> Nilai Jawaban Belum Dinilai dengan AI
                    </button>
                    <p data-ai-grade-message role="status" aria-live="polite" class="w-full text-sm font-bold"></p>
                </div>
            </form>
        @endif

        <form action="{{ route('proctor.sessions.manual-grading.grade-all', [$examSession, $question]) }}"
            method="POST" data-bulk-grade-form>
            @csrf
            @forelse($participants as $participant)
            @php
                $attempt = $participant['attempt'];
                $answer = $participant['answer'];
                $hasAnswer = $participant['has_answer'];
            @endphp
            <section @if($hasAnswer) data-answer-card="{{ $answer->id }}" @endif
                class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-black text-slate-800">{{ $attempt->user?->name ?? 'Peserta tidak ditemukan' }}</h3>
                        <p class="mt-1 text-xs font-semibold text-slate-500">
                            {{ $attempt->user?->username ?? '-' }} ·
                            {{ $attempt->status === 'completed' ? 'Selesai' : ($attempt->status === 'ongoing' ? 'Sedang mengerjakan' : 'Belum mulai') }}
                        </p>
                    </div>
                    @if($hasAnswer && $answer->graded_at)
                        <span data-grade-status class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-black text-indigo-700">
                            {{ $answer->grading_method === 'ai' ? 'Dinilai AI' : 'Dinilai manual' }} ·
                            {{ number_format((float) $participant['score'], 2) }} / {{ number_format((float) $maximum, 2) }}
                        </span>
                    @elseif($hasAnswer && $question->manual_grading)
                        <span data-grade-status class="rounded-full bg-amber-50 px-3 py-1 text-xs font-black text-amber-700">Belum dinilai</span>
                    @elseif($hasAnswer)
                        <span data-grade-status class="rounded-full bg-sky-50 px-3 py-1 text-xs font-black text-sky-700">
                            Otomatis · {{ number_format((float) $participant['score'], 2) }} / {{ number_format((float) $maximum, 2) }}
                        </span>
                    @else
                        <span data-grade-status class="rounded-full bg-slate-100 px-3 py-1 text-xs font-black text-slate-500">Belum menjawab</span>
                    @endif
                </div>

                <div class="mb-4 whitespace-pre-wrap rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">
                    {{ $participant['answer_text'] !== '' ? $participant['answer_text'] : 'Tidak ada jawaban.' }}
                </div>

                @if($hasAnswer)
                    <div class="grid gap-4 rounded-xl border border-slate-100 bg-white sm:grid-cols-[180px_1fr] sm:items-end">
                        <label class="block">
                            <span class="mb-1 block text-xs font-black text-slate-600">Nilai (maks. {{ number_format((float) $maximum, 2) }})</span>
                            <input type="number" name="answers[{{ $answer->id }}][score]" min="0" max="{{ $maximum }}" step="0.01"
                                value="{{ old('score', $participant['score']) }}" required
                                data-grade-score
                                class="w-full rounded-lg border-slate-200 text-sm font-bold text-slate-700 focus:ring-emerald-500">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-xs font-black text-slate-600">Umpan balik (opsional)</span>
                            <textarea name="answers[{{ $answer->id }}][feedback]" rows="2" maxlength="2000" data-grade-feedback
                                class="w-full rounded-lg border-slate-200 text-sm text-slate-700 focus:ring-emerald-500">{{ old('feedback', $answer->grading_feedback) }}</textarea>
                        </label>
                    </div>
                @endif
            </section>
            @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center font-bold text-slate-500">
                Belum ada peserta pada sesi ini.
            </div>
            @endforelse
            @if($answerCount > 0)
                <div class="sticky bottom-4 z-10 rounded-2xl border border-emerald-200 bg-white/95 p-4 shadow-xl backdrop-blur sm:flex sm:items-center sm:justify-between sm:gap-4">
                    <p data-bulk-grade-message role="status" aria-live="polite" class="mb-3 text-sm font-bold sm:mb-0"></p>
                    <button type="submit" data-bulk-grade-submit
                        class="w-full rounded-xl bg-emerald-600 px-5 py-3 text-sm font-black text-white hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                        <i class="fas fa-save mr-1"></i> Simpan Koreksi Semua Siswa
                    </button>
                </div>
            @endif
        </form>
    </div>

    @push('scripts')
        <script>
            const sendGradeRequest = async (form) => {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const result = await response.json();

                if (!response.ok) {
                    const validationMessage = result.errors
                        ? Object.values(result.errors).flat()[0]
                        : null;
                    throw new Error(validationMessage || result.message || 'Nilai gagal disimpan.');
                }

                return result;
            };

            const updateGradeCards = (grades, maximum, method) => {
                grades.forEach((grade) => {
                    const card = document.querySelector(`[data-answer-card="${grade.answer_id}"]`);
                    if (!card) return;

                    const status = card.querySelector('[data-grade-status]');
                    status.textContent = `Dinilai ${method} · ${Number(grade.score).toFixed(2)} / ${Number(maximum).toFixed(2)}`;
                    status.className = 'rounded-full bg-indigo-50 px-3 py-1 text-xs font-black text-indigo-700';
                    card.querySelector('[data-grade-score]').value = grade.score;
                    card.querySelector('[data-grade-feedback]').value = grade.feedback || '';
                });
            };

            const bulkForm = document.querySelector('[data-bulk-grade-form]');
            if (bulkForm) {
                bulkForm.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const button = bulkForm.querySelector('[data-bulk-grade-submit]');
                    const message = bulkForm.querySelector('[data-bulk-grade-message]');
                    button.disabled = true;
                    button.textContent = 'Menyimpan seluruh nilai...';
                    message.textContent = '';

                    try {
                        const result = await sendGradeRequest(bulkForm);
                        message.textContent = result.message;
                        message.className = 'mb-3 text-sm font-bold text-emerald-700 sm:mb-0';
                        updateGradeCards(result.grades, result.maximum, 'manual');
                    } catch (error) {
                        message.textContent = error.message || 'Terjadi kesalahan saat menyimpan nilai.';
                        message.className = 'mb-3 text-sm font-bold text-rose-700 sm:mb-0';
                    } finally {
                        button.disabled = false;
                        button.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Koreksi Semua Siswa';
                    }
                });
            }

            const aiForm = document.querySelector('[data-ai-grade-form]');
            if (aiForm) {
                aiForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    if (!window.confirm('Jawaban uraian yang belum dinilai akan dikirim ke DeepSeek AI tanpa nama siswa. Lanjutkan koreksi untuk semua siswa pada soal ini?')) return;

                    const button = aiForm.querySelector('[data-ai-grade-submit]');
                    const message = aiForm.querySelector('[data-ai-grade-message]');
                    button.disabled = true;
                    button.textContent = 'AI sedang mengoreksi...';
                    message.textContent = '';

                    try {
                        const result = await sendGradeRequest(aiForm);
                        message.textContent = result.message;
                        message.className = 'w-full text-sm font-bold text-emerald-700';
                        updateGradeCards(result.grades || [], {{ $maximum }}, 'AI');
                    } catch (error) {
                        message.textContent = error.message || 'Terjadi kesalahan saat menghubungi layanan AI.';
                        message.className = 'w-full text-sm font-bold text-rose-700';
                    } finally {
                        button.disabled = false;
                        button.innerHTML = '<i class="fas fa-wand-magic-sparkles mr-1"></i> Nilai Jawaban Belum Dinilai dengan AI';
                    }
                });
            }
        </script>
    @endpush
</x-app-layout>
