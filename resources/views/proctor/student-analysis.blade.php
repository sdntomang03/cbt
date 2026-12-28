<x-app-layout>
    @push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css">
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/contrib/auto-render.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.ql-formula').forEach(function (element) {
                const formula = element.getAttribute('data-value');
                if (!formula) return;

                const decoded = formula.replace(/&gt;/g, '>').replace(/&lt;/g, '<').replace(/&amp;/g, '&');
                try {
                    window.katex.render(decoded, element, { throwOnError: false });
                } catch (error) {
                    console.error('KaTeX Error:', error);
                }
            });

            renderMathInElement(document.body, {
                delimiters: [
                    { left: '$$', right: '$$', display: true },
                    { left: '$', right: '$', display: false },
                    { left: '\\(', right: '\\)', display: false },
                    { left: '\\[', right: '\\]', display: true }
                ],
                throwOnError: false
            });
        });
    </script>
    @endpush

    <div class="min-h-screen py-10 bg-slate-50 font-nunito">
        <div class="max-w-5xl mx-auto px-4 sm:px-6">

            <!-- Header Halaman -->
            <div
                class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm mb-6 flex flex-wrap justify-between items-center gap-4">
                <div class="flex items-center gap-4">
                    <div
                        class="w-14 h-14 bg-indigo-100 text-indigo-600 rounded-2xl flex items-center justify-center text-xl font-black shadow-inner">
                        {{ substr($student->name, 0, 1) }}
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-slate-800 tracking-tight">{{ $student->name }}</h2>
                        <p class="text-slate-500 font-bold text-sm">{{ $examSession->exam->title }} &bull; {{
                            $student->school->name ?? 'Sekolah Pusat' }}</p>
                    </div>
                </div>
                <div
                    class="text-right bg-slate-50 px-6 py-3 rounded-2xl border border-slate-100 flex gap-4 items-center">
                    <div class="text-right">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Total Soal</p>
                        <p class="text-lg font-black text-slate-700 leading-none">{{ count($answers) }}</p>
                    </div>
                    <div class="w-px h-8 bg-slate-200"></div>
                    <div class="text-right">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Skor Akhir</p>
                        <p class="text-3xl font-black text-emerald-500 leading-none">{{ $examUser->score }}</p>
                    </div>
                </div>
            </div>

            @if(session('success'))
            <div class="mb-6 rounded-xl border-l-4 border-emerald-500 bg-emerald-50 p-4 font-bold text-emerald-700">
                {{ session('success') }}
            </div>
            @endif
            @if($errors->any())
            <div class="mb-6 rounded-xl border-l-4 border-rose-500 bg-rose-50 p-4 text-rose-700">
                <p class="font-black">Nilai belum dapat disimpan:</p>
                <ul class="mt-1 list-inside list-disc text-sm font-bold">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
            @endif

            @php
            $hasTkp = $answers->contains(fn ($answer) => $answer->question?->type === 'tkp');
            @endphp
            <!-- Legenda -->
            <div class="flex gap-4 mb-6 px-2">
                @if($hasTkp)
                <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                    <div class="w-4 h-4 rounded-md bg-indigo-100 flex items-center justify-center">
                        <i class="fas fa-weight-hanging text-[8px] text-indigo-600"></i>
                    </div>
                    Bobot pilihan TKP
                </div>
                @endif
                @if(!$hasTkp)
                <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                    <div
                        class="w-4 h-4 rounded-md border-2 border-emerald-500 bg-emerald-50 flex items-center justify-center">
                        <i class="fas fa-check text-[8px] text-emerald-600"></i></div>
                    Kunci Jawaban Benar
                </div>
                <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                    <div class="w-4 h-4 rounded-md bg-slate-800 flex items-center justify-center"><i
                            class="fas fa-times text-[8px] text-white"></i></div>
                    Jawaban Siswa (Salah)
                </div>
                <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                    <div class="w-4 h-4 rounded-md bg-emerald-500 flex items-center justify-center"><i
                            class="fas fa-check text-[8px] text-white"></i></div>
                    Jawaban Siswa (Benar)
                </div>
                @endif
            </div>

            <!-- Daftar Soal & Jawaban -->
            <div class="space-y-6">
                @forelse($answers as $index => $ans)
                @php
                $q = $ans->question;
                $isManualEssay = $q?->type === 'essay' && $q->manual_grading;
                $isCorrect = $isManualEssay
                    ? ($ans->graded_at && (float) $ans->score >= (float) $q->max_score)
                    : $ans->score > 0;
                $studentAns = $ans->formatted_answer;
                $isTkp = $q->type === 'tkp';
                $statusClass = $isManualEssay
                    ? ($ans->graded_at ? 'bg-indigo-500 text-white' : 'bg-amber-400 text-white')
                    : ($isTkp ? 'bg-indigo-500 text-white' : ($isCorrect ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white'));
                $statusText = $isManualEssay
                    ? ($ans->graded_at ? 'Nilai: '.$ans->score.' / '.$q->max_score : 'Belum Dinilai')
                    : ($isTkp ? 'Bobot Pilihan: '.$ans->score : ($isCorrect ? 'Poin: '.$ans->score : 'Salah (0)'));
                $cardClass = $isManualEssay
                    ? ($ans->graded_at ? 'border-indigo-200 shadow-[0_4px_20px_rgba(99,102,241,0.05)]' : 'border-amber-200 shadow-[0_4px_20px_rgba(245,158,11,0.05)]')
                    : ($isCorrect ? 'border-emerald-200 shadow-[0_4px_20px_rgba(16,185,129,0.05)]' : 'border-rose-200 shadow-[0_4px_20px_rgba(244,63,94,0.05)]');
                @endphp

                <div
                    class="bg-white border rounded-[2rem] p-6 sm:p-8 relative overflow-hidden {{ $cardClass }}">

                    <!-- Pita Status -->
                    <div
                        class="absolute top-0 right-0 px-5 py-1.5 text-[10px] font-black uppercase tracking-wider rounded-bl-2xl {{ $statusClass }}">
                        {{ $statusText }}
                    </div>

                    <!-- Konten Soal -->
                    <div class="flex gap-4 mb-6 mt-3">
                        <div
                            class="w-10 h-10 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center font-black shrink-0 shadow-sm border border-slate-200">
                            {{ $index + 1 }}
                        </div>
                        <div class="prose prose-slate max-w-none prose-p:leading-relaxed text-slate-800">
                            {!! \App\Support\HtmlSanitizer::clean($q->content) !!}
                        </div>
                    </div>

                    <!-- Blok Opsi Jawaban (Visual Ujian) -->
                    <div class="ml-14 mt-6">

                        {{-- TIPE: PILIHAN GANDA (SINGLE & COMPLEX) --}}
                        @if($q->type === 'tkp')
                        <div class="space-y-3">
                            @php
                            $abjad = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                            $selectedTkpId = is_array($studentAns) ? null : (int) $studentAns;
                            @endphp
                            @foreach($q->options as $opt)
                            @php
                            $isSelectedTkp = $selectedTkpId === (int) $opt->id;
                            @endphp
                            <div class="relative p-4 rounded-xl border-2 flex gap-4 items-center {{ $isSelectedTkp ? 'border-indigo-500 bg-indigo-50 ring-1 ring-indigo-500' : 'border-slate-200 bg-white' }}">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-sm shrink-0 {{ $isSelectedTkp ? 'bg-indigo-500 text-white' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $abjad[$loop->index] ?? '*' }}
                                </div>
                                <div class="prose prose-sm max-w-none flex-1 leading-snug">{!! \App\Support\HtmlSanitizer::clean($opt->option_text) !!}</div>
                                <span class="shrink-0 px-3 py-1.5 rounded-lg {{ $isSelectedTkp ? 'bg-indigo-500 text-white' : 'bg-indigo-50 text-indigo-700' }} text-xs font-black">
                                    Bobot {{ number_format((float) ($opt->score_weight ?? 0), 2) }}
                                </span>
                                @if($isSelectedTkp)
                                <span class="absolute -top-2 -right-2 px-2 py-1 rounded-full bg-indigo-600 text-white text-[9px] font-black uppercase">Pilihan siswa</span>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @elseif($q->type === 'single_choice' || $q->type === 'complex_choice')
                        <div class="space-y-3">
                            @php
                            $abjad = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                            // Pastikan studentAns menjadi array untuk memudahkan pengecekan, baik single maupun complex
                            $studentSelectedIds = is_array($studentAns) ? $studentAns : [$studentAns];
                            @endphp

                            @foreach($q->options as $optIndex => $opt)
                            @php
                            $isKey = $opt->is_correct;
                            $isChosen = in_array($opt->id, $studentSelectedIds);

                            // Styling kelas berdasarkan status pilihan
                            $boxClass = "border-slate-200 bg-white text-slate-600"; // Default
                            $iconHtml = "";

                            if($isKey && $isChosen) {
                            $boxClass = "border-emerald-500 bg-emerald-50 text-emerald-800 ring-1 ring-emerald-500";
                            $iconHtml = "<div
                                class='absolute -right-2 -top-2 w-6 h-6 bg-emerald-500 rounded-full flex items-center justify-center border-2 border-white shadow-sm'>
                                <i class='fas fa-check text-[10px] text-white'></i></div>";
                            } elseif($isKey && !$isChosen) {
                            $boxClass = "border-emerald-400 bg-emerald-50/50 text-emerald-700 border-dashed";
                            $iconHtml = "<div
                                class='absolute -right-2 -top-2 w-6 h-6 bg-white border-2 border-emerald-400 rounded-full flex items-center justify-center shadow-sm'>
                                <i class='fas fa-check text-[10px] text-emerald-500'></i></div>";
                            } elseif(!$isKey && $isChosen) {
                            $boxClass = "border-rose-400 bg-rose-50 text-rose-800";
                            $iconHtml = "<div
                                class='absolute -right-2 -top-2 w-6 h-6 bg-slate-800 rounded-full flex items-center justify-center border-2 border-white shadow-sm'>
                                <i class='fas fa-times text-[10px] text-white'></i></div>";
                            }
                            @endphp

                            <div
                                class="relative p-4 rounded-xl border-2 transition-all flex gap-4 items-center {{ $boxClass }}">
                                <!-- Huruf Abjad -->
                                <div
                                    class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-sm shrink-0
                                            {{ ($isChosen && $isKey) ? 'bg-emerald-500 text-white' :
                                               (($isChosen && !$isKey) ? 'bg-slate-800 text-white' :
                                               ($isKey ? 'bg-emerald-100 text-emerald-600 border border-emerald-300' : 'bg-slate-100 text-slate-500')) }}">
                                    {{ $abjad[$optIndex] ?? '*' }}
                                </div>

                                <!-- Teks Opsi -->
                                <div class="prose prose-sm max-w-none flex-1 leading-snug">
                                    {!! \App\Support\HtmlSanitizer::clean($opt->option_text) !!}
                                </div>

                                <!-- Ikon Status -->
                                {!! \App\Support\HtmlSanitizer::clean($iconHtml) !!}
                            </div>
                            @endforeach
                        </div>

                        {{-- TIPE: ESSAY --}}
                        @elseif($q->type === 'essay')
                        <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Jawaban
                                Siswa:</p>
                            <div
                                class="text-sm font-bold text-slate-800 bg-white p-4 rounded-xl border border-slate-200 mb-4">
                                {{ $studentAns ?? '- Tidak Menjawab -' }}
                            </div>

                            <p class="text-[10px] font-black text-emerald-500 uppercase tracking-widest mb-2">
                                {{ $q->manual_grading ? 'Acuan Jawaban Uraian:' : 'Kemungkinan Jawaban Isian Singkat:' }}
                            </p>
                            <div
                                class="text-sm text-emerald-700 bg-emerald-50 p-4 rounded-xl border border-emerald-200 border-dashed">
                                {!! \App\Support\HtmlSanitizer::clean($q->options->first()->option_text ?? '<i>Tidak ada referensi kunci</i>') !!}
                            </div>
                            @if($q->manual_grading)
                            <div class="mt-5 rounded-xl border border-indigo-100 bg-white p-4">
                                @if($ans->graded_at)
                                <p class="text-xs font-black text-indigo-700">
                                    Dinilai {{ $ans->grading_method === 'ai' ? 'dengan AI' : 'secara manual' }}
                                    @if($ans->graded_by)
                                    oleh {{ $ans->gradedBy?->name ?? 'Guru' }}
                                    @endif
                                </p>
                                @if($ans->grading_feedback)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $ans->grading_feedback }}</p>
                                @endif
                                @else
                                <p class="mb-3 text-xs font-black text-amber-600">Jawaban ini belum dinilai.</p>
                                @endif

                                <form action="{{ route('proctor.sessions.answers.grade', [$examSession, $ans->id]) }}"
                                    method="POST" class="mt-3 space-y-3">
                                    @csrf
                                    <label class="block max-w-xs">
                                        <span class="mb-1 block text-xs font-black text-slate-600">
                                            Nilai (maks. {{ number_format((float) $q->max_score, 2) }})
                                        </span>
                                        <input type="number" name="score" min="0" max="{{ $q->max_score }}" step="0.01"
                                            value="{{ old('score', $ans->score) }}" required
                                            class="w-full rounded-lg border-slate-200 text-sm font-bold text-slate-700 focus:ring-indigo-500">
                                    </label>
                                    <label class="block">
                                        <span class="mb-1 block text-xs font-black text-slate-600">Umpan balik (opsional)</span>
                                        <textarea name="feedback" rows="2" maxlength="2000"
                                            class="w-full rounded-lg border-slate-200 text-sm text-slate-700 focus:ring-indigo-500">{{ old('feedback', $ans->grading_feedback) }}</textarea>
                                    </label>
                                    <button type="submit"
                                        class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-black text-white hover:bg-indigo-700">
                                        Simpan Nilai Manual
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>

                        {{-- TIPE: TRUE / FALSE --}}
                        @elseif(in_array($q->type, ['true_false', 'true_false_multi']))
                        <div class="space-y-3">
                            @foreach($q->options as $opt)
                            @php
                            $isKeyTrue = $opt->is_correct; // True = 'benar', False = 'salah' di database
                            $studentPicked = isset($studentAns[$opt->id]) ? strtolower($studentAns[$opt->id]) : null;

                            $answeredCorrectly = ($isKeyTrue && $studentPicked === 'benar') || (!$isKeyTrue &&
                            $studentPicked === 'salah');
                            @endphp
                            <div
                                class="p-4 rounded-xl border-2 flex flex-col sm:flex-row sm:items-center gap-4 {{ $answeredCorrectly ? 'border-emerald-200 bg-emerald-50/50' : 'border-rose-200 bg-rose-50/50' }}">

                                <!-- Teks Pernyataan -->
                                <div class="prose prose-sm flex-1 text-slate-700">
                                    {!! \App\Support\HtmlSanitizer::clean($opt->option_text) !!}
                                </div>

                                <!-- Pilihan -->
                                <div class="flex gap-2 shrink-0">
                                    <div
                                        class="px-3 py-1.5 rounded-lg border-2 text-xs font-black uppercase
                                                {{ $studentPicked === 'benar' ? ($answeredCorrectly ? 'bg-emerald-500 border-emerald-500 text-white' : 'bg-slate-800 border-slate-800 text-white') :
                                                   ($isKeyTrue ? 'bg-emerald-50 border-emerald-400 text-emerald-600 border-dashed' : 'bg-white border-slate-200 text-slate-400 opacity-50') }}">
                                        Benar
                                    </div>
                                    <div
                                        class="px-3 py-1.5 rounded-lg border-2 text-xs font-black uppercase
                                                {{ $studentPicked === 'salah' ? ($answeredCorrectly ? 'bg-emerald-500 border-emerald-500 text-white' : 'bg-slate-800 border-slate-800 text-white') :
                                                   (!$isKeyTrue ? 'bg-emerald-50 border-emerald-400 text-emerald-600 border-dashed' : 'bg-white border-slate-200 text-slate-400 opacity-50') }}">
                                        Salah
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        {{-- TIPE: MATCHING --}}
                        @elseif($q->type === 'matching')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Jawaban
                                    Siswa</p>
                                @if(is_array($studentAns) && count($studentAns) > 0)
                                @foreach($studentAns as $premiseId => $targetId)
                                @php
                                $premise = $q->matches->where('id', $premiseId)->first();
                                $target = $q->matches->where('id', $targetId)->first();
                                $isMatchCorrect = ($premiseId == $targetId);
                                @endphp
                                <div
                                    class="flex flex-col gap-1 p-3 rounded-xl border-2 {{ $isMatchCorrect ? 'border-emerald-200 bg-emerald-50' : 'border-rose-200 bg-rose-50' }} text-xs">
                                    <div class="text-slate-700 font-bold">{!! \App\Support\HtmlSanitizer::clean($premise ? $premise->premise_text : '?') !!}</div>
                                    <div class="text-slate-400 flex items-center gap-2"><i
                                            class="fas fa-link text-[10px]"></i> Dipasangkan ke:</div>
                                    <div class="{{ $isMatchCorrect ? 'text-emerald-700' : 'text-rose-700' }} font-bold">
                                        {!! \App\Support\HtmlSanitizer::clean($target ? $target->target_text : '?') !!}</div>
                                </div>
                                @endforeach
                                @else
                                <div class="p-3 text-sm text-slate-400 italic border border-slate-200 rounded-xl">-
                                    Kosong -</div>
                                @endif
                            </div>
                            <div class="space-y-2">
                                <p class="text-[10px] font-black text-emerald-500 uppercase tracking-widest mb-2">Kunci
                                    Seharusnya</p>
                                @foreach($q->matches as $match)
                                <div
                                    class="flex flex-col gap-1 p-3 rounded-xl border-2 border-emerald-100 border-dashed bg-white text-xs">
                                    <div class="text-slate-600">{!! \App\Support\HtmlSanitizer::clean($match->premise_text) !!}</div>
                                    <div class="text-emerald-300 flex items-center gap-2"><i
                                            class="fas fa-check text-[10px]"></i> Target:</div>
                                    <div class="text-emerald-600 font-bold">{!! \App\Support\HtmlSanitizer::clean($match->target_text) !!}</div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- FALLBACK --}}
                        @else
                        <pre
                            class="text-xs bg-slate-200 p-3 rounded-xl overflow-x-auto">{{ json_encode($studentAns, JSON_PRETTY_PRINT) }}</pre>
                        @endif

                    </div>
                </div>
                @empty
                <div class="bg-white rounded-3xl p-10 text-center border border-slate-200">
                    <i class="fas fa-box-open text-4xl text-slate-300 mb-4"></i>
                    <h3 class="text-lg font-bold text-slate-700">Tidak ada rekam jejak jawaban.</h3>
                </div>
                @endforelse
            </div>

        </div>
    </div>
</x-app-layout>