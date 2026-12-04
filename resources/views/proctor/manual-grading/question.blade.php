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
            <div class="prose prose-slate max-w-none text-slate-800">{!! $question->content !!}</div>
            @if($question->options->isNotEmpty())
                <div class="mt-5 rounded-xl border border-emerald-100 bg-emerald-50 p-4">
                    <p class="mb-2 text-xs font-black uppercase tracking-wide text-emerald-700">
                        {{ $question->manual_grading ? 'Acuan Jawaban' : 'Kemungkinan Jawaban Isian Singkat' }}
                    </p>
                    @foreach($question->options->where('is_correct', true) as $option)
                        <div class="prose prose-sm max-w-none text-emerald-900">{!! $option->option_text !!}</div>
                    @endforeach
                </div>
            @endif
        </section>

        @forelse($participants as $participant)
            @php
                $attempt = $participant['attempt'];
                $answer = $participant['answer'];
                $hasAnswer = $participant['has_answer'];
            @endphp
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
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
                    <form action="{{ route('proctor.sessions.answers.grade', [$examSession, $answer->id]) }}"
                        method="POST" data-grade-form class="grid gap-4 rounded-xl border border-slate-100 bg-white sm:grid-cols-[180px_1fr_auto] sm:items-end">
                        @csrf
                        <label class="block">
                            <span class="mb-1 block text-xs font-black text-slate-600">Nilai (maks. {{ number_format((float) $maximum, 2) }})</span>
                            <input type="number" name="score" min="0" max="{{ $maximum }}" step="0.01"
                                value="{{ old('score', $participant['score']) }}" required
                                class="w-full rounded-lg border-slate-200 text-sm font-bold text-slate-700 focus:ring-emerald-500">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-xs font-black text-slate-600">Umpan balik (opsional)</span>
                            <textarea name="feedback" rows="2" maxlength="2000"
                                class="w-full rounded-lg border-slate-200 text-sm text-slate-700 focus:ring-emerald-500">{{ old('feedback', $answer->grading_feedback) }}</textarea>
                        </label>
                        <button type="submit" data-grade-submit
                            class="rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-black text-white hover:bg-emerald-700">
                            Simpan Nilai
                        </button>
                        <p data-grade-message role="status" aria-live="polite" class="text-sm font-bold sm:col-span-3"></p>
                    </form>
                @endif
            </section>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center font-bold text-slate-500">
                Belum ada peserta pada sesi ini.
            </div>
        @endforelse
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-grade-form]').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const button = form.querySelector('[data-grade-submit]');
                    const message = form.querySelector('[data-grade-message]');
                    const status = form.closest('section').querySelector('[data-grade-status]');
                    const originalButtonText = button.textContent;

                    button.disabled = true;
                    button.textContent = 'Menyimpan...';
                    message.textContent = '';
                    message.className = 'text-sm font-bold sm:col-span-3';

                    try {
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

                        message.textContent = result.message;
                        message.classList.add('text-emerald-700');
                        status.textContent = `Dinilai manual · ${Number(result.score).toFixed(2)} / ${Number(result.maximum).toFixed(2)}`;
                        status.className = 'rounded-full bg-indigo-50 px-3 py-1 text-xs font-black text-indigo-700';
                    } catch (error) {
                        message.textContent = error.message || 'Terjadi kesalahan saat menyimpan nilai.';
                        message.classList.add('text-rose-700');
                    } finally {
                        button.disabled = false;
                        button.textContent = originalButtonText;
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
