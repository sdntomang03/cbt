<x-app-layout>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/katex.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        [x-cloak] {
            display: none !important;
        }

        body {
            font-family: 'Nunito', sans-serif;
            background-color: #f8fafc;
        }

        .bounce-active:active {
            transform: scale(0.98);
        }

        .prose-custom p {
            font-weight: 300 !important;
            color: #334155 !important;
            line-height: 1.7;
        }

        .prose-custom strong,
        .prose-custom b {
            font-weight: 800 !important;
            color: #0f172a !important;
        }

        .prose-custom .katex {
            font-size: 1.1em;
        }

        .hide-scroll::-webkit-scrollbar {
            display: none;
        }
    </style>

    <x-slot name="header">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 lg:gap-6 py-2">

            <div class="flex items-center gap-3 lg:gap-4 w-full lg:w-auto">
                <a href="{{ route('admin.exams.index') }}"
                    class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-slate-400 hover:text-indigo-600 shadow-sm border border-slate-200 transition-all hover:-translate-x-0.5 shrink-0">
                    <i class="fas fa-arrow-left text-sm"></i>
                </a>

                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div
                        class="w-10 h-10 lg:w-11 lg:h-11 rounded-xl bg-indigo-600 flex items-center justify-center shadow-md shadow-indigo-200 shrink-0">
                        <i class="fas fa-layer-group text-white text-sm lg:text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none mb-1">Bank
                            Soal</p>
                        <h2
                            class="font-black text-base lg:text-lg text-slate-800 tracking-tight leading-tight truncate">
                            {{ $exam->title }}
                        </h2>
                    </div>
                </div>

                <div
                    class="hidden sm:flex flex-col items-center justify-center bg-indigo-50 border border-indigo-100 rounded-xl px-3 lg:px-4 py-1.5 lg:py-2 shrink-0">
                    <span class="text-xl lg:text-2xl font-black text-indigo-600 leading-none">{{ $questions->total()
                        }}</span>
                    <span
                        class="text-[9px] lg:text-[10px] font-bold text-indigo-400 uppercase tracking-wider leading-none mt-0.5">Soal</span>
                </div>
            </div>

            <div class="flex items-center justify-start lg:justify-end gap-2 flex-wrap w-full lg:w-auto mt-2 lg:mt-0">

                <form action="{{ route('admin.exams.soal.import.preview', $exam->hashid) }}" method="POST"
                    enctype="multipart/form-data" id="formImportExcel" class="hidden">
                    @csrf
                    <input type="file" name="file_excel" id="fileExcel" accept=".xlsx,.xls,.csv"
                        onchange="document.getElementById('formImportExcel').submit()">
                </form>

                <a href="{{ route('admin.soal.template') }}" target="_blank" title="Download Template Excel"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-white border border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-file-download text-slate-400 text-xs"></i>
                    <span class="hidden md:inline">Template</span>
                </a>

                <a href="{{ route('admin.exams.soal.export', $exam) }}" title="Download Soal Excel"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-download text-indigo-500 text-xs"></i>
                    <span class="hidden md:inline">Download Soal</span>
                </a>

                <button type="button" onclick="document.getElementById('fileExcel').click()" title="Import dari Excel"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-file-excel text-emerald-500 text-xs"></i>
                    <span class="hidden md:inline">Excel</span>
                </button>

                <a href="{{ route('admin.exams.soal.bank', $exam) }}"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-cyan-50 border border-cyan-200 text-cyan-700 hover:bg-cyan-100 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-database text-cyan-500 text-xs"></i>
                    <span class="hidden md:inline">Bank Soal</span>
                </a>

                <a href="{{ route('admin.exams.soal.answer-keys', $exam) }}"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-key text-emerald-500 text-xs"></i>
                    <span class="hidden md:inline">Kunci Jawaban</span>
                </a>

                <a href="{{ route('admin.soal.import_json_view', $exam) }}"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 hover:bg-amber-100 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-file-code text-amber-500 text-xs"></i>
                    <span class="hidden md:inline">JSON</span>
                </a>

                <a href="{{ route('admin.soal.chart.generator', $exam) }}"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-fuchsia-50 border border-fuchsia-200 text-fuchsia-700 hover:bg-fuchsia-100 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-chart-pie text-fuchsia-500 text-xs"></i>
                    <span class="hidden md:inline">Chart</span>
                </a>

                <a href="{{ route('admin.exams.soal.ai_generator', $exam) }}"
                    class="inline-flex items-center gap-2 px-3 lg:px-4 py-2 lg:py-2.5 rounded-xl bg-violet-50 border border-violet-200 text-violet-700 hover:bg-violet-100 font-semibold text-sm transition-all shadow-sm">
                    <i class="fas fa-robot text-violet-500 text-xs"></i>
                    <span class="hidden md:inline">AI Soal</span>
                </a>

                <div class="w-px h-8 bg-slate-200 hidden sm:block mx-0.5 lg:mx-1"></div>

                <a href="{{ route('admin.exams.soal.create', ['exam' => $exam->hashid, 'section_id' => request('section_id')]) }}"
                    class="inline-flex items-center gap-2 px-4 lg:px-5 py-2 lg:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm transition-all shadow-md shadow-indigo-200">
                    <i class="fas fa-plus text-xs"></i>
                    <span>Buat Soal</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-10 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
            <div class="mb-6 rounded-xl border-l-4 border-emerald-500 bg-emerald-50 p-4 text-emerald-700 font-bold">
                {{ session('success') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mb-6 rounded-xl border-l-4 border-rose-500 bg-rose-50 p-4 text-rose-700 font-bold">
                @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            {{-- ════════ NAVIGASI TAB SEKSI (Hanya muncul jika lebih dari 1 seksi) ════════ --}}
            @if($sections->count() > 1)
            <div class="flex gap-3 overflow-x-auto pb-4 mb-2 hide-scroll">
                {{-- Tombol Semua Seksi --}}
                <a href="{{ route('admin.exams.soal.index', $exam) }}"
                    class="px-7 py-3 rounded-2xl text-sm font-black transition-all shrink-0 bounce-active border {{ !request('section_id') ? 'bg-slate-800 text-white border-slate-800 shadow-xl shadow-slate-200' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50' }}">
                    <i class="fas fa-layer-group mr-2 opacity-50"></i> Semua Soal
                </a>

                {{-- Looping Tab Seksi --}}
                @foreach($exam->sections->sortBy('order') as $sec)
                <a href="{{ route('admin.exams.soal.index', ['exam' => $exam, 'section_id' => $sec->id]) }}"
                    class="px-7 py-3 rounded-2xl text-sm font-black transition-all shrink-0 bounce-active border {{ request('section_id') == $sec->id ? 'bg-indigo-600 text-white border-indigo-600 shadow-xl shadow-indigo-200' : 'bg-white text-slate-500 border-slate-200 hover:bg-indigo-50 hover:text-indigo-600' }}">
                    <span>{{ $sec->section?->abbreviation }} - {{ $sec->section?->name }}</span>
                    <span
                        class="ml-2 px-2 py-0.5 rounded-lg text-[10px] {{ request('section_id') == $sec->id ? 'bg-indigo-500/50' : 'bg-slate-100 text-slate-400' }}">
                        {{ $sec->questions()->count() }}
                    </span>
                </a>
                @endforeach
            </div>
            @endif

            @if(request()->filled('section_id'))
            <form id="bulkDeleteForm" action="{{ route('admin.exams.soal.bulk-destroy', $exam) }}" method="POST"
                class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                onsubmit="return confirm('Hapus semua soal yang dipilih dari seksi ini?')">
                @csrf
                @method('DELETE')
                <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                <div class="flex items-center gap-3">
                    <input type="checkbox" id="selectAllQuestions"
                        class="h-5 w-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="selectAllQuestions" class="text-sm font-bold text-slate-700">
                        Pilih semua soal di halaman ini
                    </label>
                    <span id="selectedQuestionCount" class="text-xs font-bold text-slate-400">0 dipilih</span>
                </div>
                <button id="bulkDeleteButton" type="submit" disabled
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-40">
                    <i class="fas fa-trash-alt"></i> Hapus Terpilih
                </button>
            </form>
            @endif

            {{-- Toolbar Pencarian & Filter Server-Side --}}
            <form method="GET" action="{{ route('admin.exams.soal.index', $exam) }}"
                class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 mb-6 flex flex-col md:flex-row justify-between items-center gap-4">

                {{-- Pertahankan filter section_id saat melakukan pencarian --}}
                @if(request('section_id'))
                <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                @endif

                <div class="relative w-full md:w-96">
                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari narasi soal (Tekan Enter)..."
                        class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border-slate-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-all">
                </div>

                <div
                    class="flex items-center gap-4 w-full md:w-auto justify-between md:justify-end text-sm text-slate-500 font-semibold">
                    <span>
                        Menampilkan {{ $questions->firstItem() ?? 0 }}-{{ $questions->lastItem() ?? 0 }} dari {{
                        $questions->total() }}
                    </span>
                    <select name="per_page" onchange="this.form.submit()"
                        class="bg-slate-50 border-slate-200 rounded-xl text-sm py-2 pl-3 pr-8 focus:ring-indigo-500 cursor-pointer">
                        <option value="10" {{ request('per_page')==10 ? 'selected' : '' }}>10 baris</option>
                        <option value="25" {{ request('per_page')==25 ? 'selected' : '' }}>25 baris</option>
                        <option value="50" {{ request('per_page')==50 ? 'selected' : '' }}>50 baris</option>
                    </select>
                </div>
            </form>

            {{-- Container Daftar Soal --}}
            <div class="grid gap-6">
                @forelse($questions as $index => $q)
                @php
                $types = [
                'single_choice' => ['label' => 'Pilgan', 'icon' => 'fa-dot-circle', 'color' => 'bg-violet-400', 'badge'
                => 'bg-violet-50 text-violet-600 border-violet-100'],
                'complex_choice' => ['label' => 'PG Kompleks', 'icon' => 'fa-check-square', 'color' => 'bg-fuchsia-400',
                'badge' => 'bg-fuchsia-50 text-fuchsia-600 border-fuchsia-100'],
                'true_false' => ['label' => 'Benar/Salah', 'icon' => 'fa-list-ol', 'color' => 'bg-emerald-400', 'badge'
                => 'bg-emerald-50 text-emerald-600 border-emerald-100'],
                'matching' => ['label' => 'Menjodohkan', 'icon' => 'fa-exchange-alt', 'color' => 'bg-amber-400', 'badge'
                => 'bg-amber-50 text-amber-600 border-amber-100'],
                'essay' => ['label' => 'Uraian', 'icon' => 'fa-align-left', 'color' => 'bg-violet-400', 'badge' =>
                'bg-violet-50 text-violet-600 border-violet-100'],
                ];
                $types['tkp'] = ['label' => 'TKP Berbobot', 'icon' => 'fa-weight-hanging', 'color' => 'bg-orange-400',
                'badge' => 'bg-orange-50 text-orange-600 border-orange-100'];
                $t = $types[$q->type] ?? ['label' => $q->type, 'icon' => 'fa-question', 'color' => 'bg-slate-300',
                'badge' => 'bg-slate-50 text-slate-400'];
                if ($q->type === 'essay' && ! $q->manual_grading) {
                    $t['label'] = 'Isian Singkat';
                    $t['icon'] = 'fa-keyboard';
                    $t['color'] = 'bg-blue-400';
                    $t['badge'] = 'bg-blue-50 text-blue-600 border-blue-100';
                }
                @endphp

                <div
                    class="bg-white rounded-[2.5rem] p-2 pr-8 shadow-sm border border-white hover:border-indigo-100 transition-all group relative">
                    <div class="flex flex-col md:flex-row gap-6">

                        {{-- Nomor Urut Absolut --}}
                        <div
                            class="w-full md:w-20 bg-slate-50 rounded-[2rem] flex flex-row md:flex-col items-center py-4 md:py-6 px-6 md:px-0 gap-4 md:gap-2 shrink-0 self-stretch justify-between md:justify-center">
                            <span class="text-xl md:text-3xl font-black text-slate-300">
                                #{{ $questions->firstItem() + $index }}
                            </span>
                            <div class="w-12 md:w-8 h-1.5 rounded-full {{ $t['color'] }}"></div>
                        </div>

                        <div class="flex-1 py-4 md:py-8 px-4 md:px-0">
                            <div class="flex justify-between items-start mb-6">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-wide border-2 {{ $t['badge'] }}">
                                        <i class="fas {{ $t['icon'] }} mr-1.5"></i> {{ $t['label'] }}
                                    </span>

                                    {{-- Tampilkan Label Seksi Jika Sedang View "Semua Soal" --}}
                                    @if(!request('section_id') && $q->section)
                                    <span
                                        class="px-3 py-1.5 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-600 text-[10px] font-bold uppercase">
                                        <i class="fas fa-layer-group mr-1"></i> {{ $q->section->section?->name }}
                                    </span>
                                    @endif

                                    @if($q->subject)
                                    <span
                                        class="px-3 py-1.5 rounded-full bg-slate-50 border border-slate-100 text-slate-500 text-[10px] font-bold uppercase">
                                        <i class="fas fa-book mr-1"></i> {{ $q->subject->name }}
                                    </span>
                                    @endif
                                    @if($q->level)
                                    <span
                                        class="px-3 py-1.5 rounded-full bg-slate-50 border border-slate-100 text-slate-500 text-[10px] font-bold uppercase">
                                        <i class="fas fa-layer-group mr-1"></i> {{ $q->level->name }}
                                    </span>
                                    @endif
                                </div>

                                <div
                                    class="flex gap-2 opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-all duration-300">
                                    @if(request()->filled('section_id'))
                                    <label class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-indigo-100 hover:text-indigo-600"
                                        title="Pilih soal">
                                        <input type="checkbox" name="question_ids[]" value="{{ $q->id }}"
                                            form="bulkDeleteForm"
                                            class="question-select h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="sr-only">Pilih soal {{ $questions->firstItem() + $index }}</span>
                                    </label>
                                    @endif
                                    <a href="{{ route('admin.exams.soal.edit', [$exam, $q]) }}"
                                        class="w-10 h-10 rounded-full bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white transition flex items-center justify-center bounce-active shadow-sm">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                    <button type="button"
                                        onclick="confirmDelete('{{ route('admin.exams.soal.destroy', [$exam->hashid, $q->id]) }}')"
                                        class="w-10 h-10 rounded-full bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white transition flex items-center justify-center bounce-active shadow-sm">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="prose-custom max-w-none text-slate-700 mb-6">
                                {!! \App\Support\HtmlSanitizer::clean($q->content) !!}
                            </div>

                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                                <h5 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">
                                    {{ $q->type === 'essay' && $q->manual_grading ? 'Acuan Jawaban:' : 'Kunci Jawaban:' }}
                                </h5>

                                @if(in_array($q->type, ['single_choice', 'complex_choice', 'tkp']))
                                <div class="space-y-2">
                                    @foreach($q->options as $opt)
                                    <div
                                        class="flex items-start gap-2 {{ $opt->is_correct ? 'text-emerald-600' : 'text-slate-400 opacity-50' }}">
                                        <i
                                            class="fas mt-1 text-sm {{ $opt->is_correct ? 'fa-check-circle' : 'fa-times' }}"></i>
                                        <div class="text-sm prose-custom prose-sm prose-p:my-0">{!! \App\Support\HtmlSanitizer::clean($opt->option_text) !!}</div>
                                    </div>
                                    @endforeach
                                </div>

                                @elseif($q->type === 'true_false')
                                <div class="space-y-2 bg-white p-3 rounded-xl border border-slate-200">
                                    @foreach($q->options as $opt)
                                    <div
                                        class="flex items-start justify-between gap-4 py-2 border-b border-slate-100 last:border-0 last:pb-0">
                                        <div class="text-sm prose-custom prose-sm prose-p:my-0 flex-1">{!! \App\Support\HtmlSanitizer::clean($opt->option_text ?? '- Pernyataan Kosong -') !!}</div>
                                        <div class="shrink-0">
                                            <span
                                                class="px-3 py-1 rounded-md text-[10px] font-black tracking-widest uppercase shadow-sm {{ $opt->is_correct ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white' }}">
                                                {{ $opt->is_correct ? 'BENAR' : 'SALAH' }}
                                            </span>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>

                                @elseif($q->type === 'matching')
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    @foreach($q->matches ?? [] as $m)
                                    <div
                                        class="bg-white p-2 rounded-lg border border-slate-200 flex items-center justify-between text-xs shadow-sm">
                                        <span class="prose-custom truncate w-[45%]">{!! \App\Support\HtmlSanitizer::clean(strip_tags($m->premise_text ??
                                            '')) !!}</span>
                                        <i class="fas fa-arrow-right text-indigo-300"></i>
                                        <span class="prose-custom truncate w-[45%] text-right">{!! \App\Support\HtmlSanitizer::clean(strip_tags($m->target_text ?? '')) !!}</span>
                                    </div>
                                    @endforeach
                                </div>

                                @elseif($q->type === 'essay')
                                <div class="flex flex-wrap gap-2">
                                    @foreach($q->options as $opt)
                                    <div
                                        class="text-sm font-bold text-indigo-700 bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-100 flex items-center gap-2">
                                        <i class="fas fa-check text-indigo-400 text-[10px]"></i>
                                        <span class="prose-custom prose-p:my-0">{!! \App\Support\HtmlSanitizer::clean($opt->option_text ?? '-') !!}</span>
                                    </div>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="bg-white rounded-[2.5rem] p-16 text-center border border-dashed border-slate-300">
                    <div
                        class="w-24 h-24 bg-slate-50 rounded-full flex items-center justify-center text-4xl text-slate-300 mx-auto mb-6">
                        <i class="fas {{ request('search') ? 'fa-search' : 'fa-folder-open' }}"></i>
                    </div>
                    <h3 class="text-2xl font-black text-slate-800 mb-2">
                        {{ request('search') ? 'Soal Tidak Ditemukan' : 'Belum Ada Soal' }}
                    </h3>
                    <p class="text-slate-500 font-medium mb-8">
                        {{ request('search') ? 'Ubah kata kunci pencarian Anda.' : 'Ujian ini atau seksi ini masih
                        kosong.' }}
                    </p>
                </div>
                @endforelse

                {{-- Tampilan Paginasi Laravel Tailwind --}}
                <div class="mt-6">
                    {{ $questions->links() }}
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/katex.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/contrib/auto-render.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('selectAllQuestions');
            const selectedCount = document.getElementById('selectedQuestionCount');
            const deleteButton = document.getElementById('bulkDeleteButton');
            const questionCheckboxes = Array.from(document.querySelectorAll('.question-select'));

            if (!selectAll || !selectedCount || !deleteButton) return;

            const updateSelection = () => {
                const checkedCount = questionCheckboxes.filter(checkbox => checkbox.checked).length;
                selectedCount.textContent = `${checkedCount} dipilih`;
                deleteButton.disabled = checkedCount === 0;
                selectAll.checked = checkedCount === questionCheckboxes.length && checkedCount > 0;
                selectAll.indeterminate = checkedCount > 0 && checkedCount < questionCheckboxes.length;
            };

            selectAll.addEventListener('change', () => {
                questionCheckboxes.forEach(checkbox => {
                    checkbox.checked = selectAll.checked;
                });
                updateSelection();
            });

            questionCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSelection);
            });
        });

        // Render Matematika
        document.addEventListener("DOMContentLoaded", function() {
            if (typeof renderMathInElement !== 'undefined') {
                renderMathInElement(document.body, {
                    delimiters: [
                        {left: '$$', right: '$$', display: true},
                        {left: '$', right: '$', display: false},
                        {left: '\\(', right: '\\)', display: false},
                        {left: '\\[', right: '\\]', display: true}
                    ],
                    throwOnError: false
                });
            }
        });

        // -------------------------------------------------------------
        // Fungsi Konfirmasi dan Eksekusi Hapus (Lepas) Soal
        // -------------------------------------------------------------
        function confirmDelete(deleteUrl) {
            Swal.fire({
                title: 'Keluarkan Soal?',
                text: "Soal ini akan dikeluarkan dari ujian (namun tetap aman di Bank Soal).",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Ya, Keluarkan!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {

                    // Tampilkan loading
                    Swal.fire({
                        title: 'Memproses...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Eksekusi hapus menggunakan Axios
                    axios.delete(deleteUrl, {
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}' // <-- Mengamankan request
                        }
                    })
                    .then(response => {
                        Swal.fire(
                            'Berhasil!',
                            response.data.message,
                            'success'
                        ).then(() => {
                            window.location.reload();
                        });
                    })
                    .catch(error => {
                        console.error(error);
                        Swal.fire(
                            'Gagal!',
                            'Terjadi kesalahan saat mengeluarkan soal.',
                            'error'
                        );
                    });
                }
            });
        }
    </script>
</x-app-layout>