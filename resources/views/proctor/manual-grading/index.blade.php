<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-black text-slate-800">Koreksi Manual</h2>
                <p class="mt-1 text-xs font-bold uppercase tracking-widest text-slate-400">
                    {{ $examSession->exam->title }} · {{ $examSession->session_name }}
                </p>
            </div>
            <a href="{{ route('proctor.monitor', $examSession) }}"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">
                <i class="fas fa-arrow-left mr-2"></i>Kembali ke Monitor
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5 text-sm font-semibold text-emerald-800">
            Pilih soal untuk melihat jawaban semua peserta dan memberi nilai satu per satu.
            Tersedia {{ $participantCount }} peserta pada sesi ini.
        </div>

        @forelse($questions as $question)
            @php
                $isEssay = (bool) $question->manual_grading;
                $answeredCount = (int) $question->answered_count;
                $gradedCount = (int) $question->graded_count;
            @endphp
            <a href="{{ route('proctor.sessions.manual-grading.question', [$examSession, $question]) }}"
                class="block rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow-md sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 font-black text-emerald-700">
                            #{{ $loop->iteration }}
                        </span>
                        <div class="min-w-0">
                            <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-wide {{ $isEssay ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">
                                {{ $isEssay ? 'Uraian' : 'Isian Singkat' }}
                            </span>
                            <div class="mt-2 line-clamp-2 text-sm font-bold text-slate-800">
                                {{ \Illuminate\Support\Str::limit(strip_tags($question->content), 180) }}
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-bold text-slate-500">
                        <span>{{ $answeredCount }} / {{ $participantCount }} terjawab</span>
                        <span>{{ $gradedCount }} terkoreksi</span>
                        <i class="fas fa-chevron-right text-emerald-500"></i>
                    </div>
                </div>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <i class="fas fa-clipboard-check mb-3 text-3xl text-slate-300"></i>
                <p class="font-bold text-slate-600">Belum ada soal isian singkat atau uraian pada ujian ini.</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
