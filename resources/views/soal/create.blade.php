<x-app-layout>
    <x-slot name="header">

        <div class="flex items-center gap-5 py-2 w-full">
            <a href="{{ route('admin.exams.soal.index', $exam) }}"
                class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-slate-500 hover:text-indigo-600 shadow-sm border border-slate-100 transition-all hover:-translate-x-1 shrink-0">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0">
                <h2 class="font-black text-2xl md:text-3xl text-slate-800 tracking-tight truncate">Buat Soal Baru</h2>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest truncate">{{ $exam->title }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-10 mx-auto w-full px-4 sm:px-6 lg:px-8" x-data="questionEditor({
            submitUrl: '{{ route('admin.exams.soal.store', $exam) }}',
        aiReferenceUrl: '{{ route('admin.exams.soal.generate-reference', $exam) }}',
            redirectUrl: '{{ route('admin.exams.soal.index', $exam) }}',
            subjects: {{ $subjects->toJson() }},
            levels: {{ $levels->toJson() }},
            isEdit: false
        })">

        <div
            class="bg-white rounded-[2rem] sm:rounded-[2.5rem] shadow-sm border border-slate-200 p-4 sm:p-6 lg:p-8 w-full">

            {{-- Tipe & Meta --}}
            <div class="w-full mb-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 w-full">

                    {{-- Pilihan Tipe Soal --}}
                    <div class="lg:col-span-8 space-y-3 w-full">
                        <label class="px-2 text-[10px] font-black text-slate-400 uppercase tracking-widest">
                            Tipe Pertanyaan
                        </label>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 sm:gap-3 w-full">
                            <template x-for="t in types" :key="t.id">
                                <button @click="changeType(t.id)"
                                    class="flex justify-center items-center gap-2 px-3 py-3 sm:px-4 sm:py-3.5 rounded-xl text-xs sm:text-sm font-bold transition-all border w-full h-full"
                                    :class="form.type === t.id ? 'bg-indigo-600 text-white border-indigo-600 shadow-md' : 'bg-white text-slate-500 border-slate-200 hover:bg-indigo-50'">
                                    <i class="fas text-sm" :class="t.icon"></i>
                                    <span x-text="t.label" class="whitespace-nowrap"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Dropdown Mapel & Level --}}
                    {{-- Dropdown Seksi, Mapel & Level --}}
                    <div class="lg:col-span-4 flex flex-col gap-4 w-full pt-1 lg:pt-0">

                        {{-- Dropdown Seksi Ujian (WAJIB) --}}
                        <div class="flex-1 w-full">
                            <label
                                class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Seksi
                                Ujian <span class="text-rose-500">*</span></label>
                            <select x-model="form.exam_section_id"
                                x-init="if (!form.exam_section_id) form.exam_section_id = '{{ $defaultSectionId ?? ($sections->first()->id ?? '') }}'"
                                class="w-full bg-slate-50 border-slate-200 rounded-xl text-sm font-bold text-slate-700 py-3 px-4 focus:ring-indigo-500 cursor-pointer truncate"
                                required>
                                @foreach($sections as $sec)
                                <option value="{{ $sec->id }}">{{ $sec->section?->abbreviation }} - {{ $sec->section?->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-row gap-4 w-full">
                            {{-- Dropdown Mapel --}}
                            <div class="flex-1 w-full">
                                <label
                                    class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Mapel</label>
                                <select x-model="form.subject_id"
                                    x-init="if (!form.subject_id) form.subject_id = '{{ $exam->subject_id ?? '' }}'"
                                    class="w-full bg-slate-50 border-slate-200 rounded-xl text-sm font-bold text-slate-700 py-3 px-4 focus:ring-indigo-500 cursor-pointer truncate">
                                    <option value="">Umum</option>
                                    @foreach($subjects as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Dropdown Level --}}
                            <div class="flex-1 w-full">
                                <label
                                    class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Level</label>
                                <select x-model="form.level_id"
                                    x-init="if (!form.level_id) form.level_id = '{{ $exam->level_id ?? '' }}'"
                                    class="w-full bg-slate-50 border-slate-200 rounded-xl text-sm font-bold text-slate-700 py-3 px-4 focus:ring-indigo-500 cursor-pointer truncate">
                                    <option value="">Umum</option>
                                    @foreach($levels as $l)
                                    <option value="{{ $l->id }}">{{ $l->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Container Utama (1 Kolom Vertikal) --}}
            <div class="grid grid-cols-1 gap-6 w-full">

                {{-- Editor Narasi --}}
                <div
                    class="bg-white p-1 rounded-[1.5rem] sm:rounded-[2rem] shadow-sm border border-slate-200 flex flex-col min-h-[350px] lg:min-h-[400px] w-full overflow-hidden">
                    <div
                        class="bg-slate-50/50 px-4 sm:px-6 py-4 rounded-t-[1.5rem] sm:rounded-t-[2rem] border-b border-slate-100 flex items-center justify-between shrink-0">
                        <span class="text-xs font-black text-indigo-500 uppercase tracking-widest">
                            <i class="fas fa-pen-nib mr-2"></i> Narasi Pertanyaan
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col w-full overflow-hidden" x-ignore>
                        <div id="editorNarasi" class="flex-1 bg-white w-full" style="min-height: 300px;"></div>
                    </div>
                </div>

                {{-- Kunci Jawaban Dinamis --}}
                <div
                    class="bg-white p-4 sm:p-6 md:p-8 rounded-[1.5rem] sm:rounded-[2rem] shadow-sm border border-slate-200 min-h-[350px] flex flex-col w-full">

                    <div class="flex flex-wrap gap-4 justify-between items-center mb-6 shrink-0 w-full">
                        <h4 class="font-black text-lg text-slate-800"
                            x-text="form.type === 'essay' ? 'Acuan Jawaban Uraian' : (form.type === 'short_answer' ? 'Kemungkinan Jawaban Isian Singkat' : 'Kunci Jawaban')"></h4>
                        <button @click="addOption()"
                            class="bg-indigo-50 hover:bg-indigo-600 text-indigo-600 hover:text-white px-4 py-2.5 rounded-xl text-xs font-black transition-all flex items-center gap-2 shadow-sm active:scale-95">
                            <i class="fas fa-plus"></i>
                            <span x-text="['essay', 'short_answer'].includes(form.type) ? 'Tambah Variasi Jawaban' : 'Tambah Baris'"></span>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto pr-2 custom-scrollbar w-full">

                        {{-- PG & PG Kompleks --}}
                        <template x-if="['single_choice', 'complex_choice', 'tkp'].includes(form.type)">
                            <div class="space-y-3 w-full">
                                <template x-for="(opt, index) in form.options" :key="index">
                                    <div class="flex items-start gap-3 p-3 bg-slate-50 border rounded-xl transition-all w-full"
                                        :class="opt.is_correct ? 'border-emerald-400 bg-emerald-50/30' : 'border-slate-200'">
                                        <div class="pt-2 shrink-0" x-show="form.type !== 'tkp'">
                                            <input :type="form.type === 'single_choice' ? 'radio' : 'checkbox'"
                                                :checked="Boolean(opt.is_correct)"
                                                @click="form.type === 'single_choice' && setCorrect(index)"
                                                @change="form.type === 'complex_choice' ? toggleCorrect(index) : setCorrect(index)"
                                                name="correct_ans"
                                                class="w-5 h-5 text-emerald-500 border-slate-300 focus:ring-emerald-500 cursor-pointer">
                                        </div>
                                        <div x-show="form.type === 'tkp'" class="w-24 shrink-0">
                                            <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Bobot</label>
                                            <input type="number" min="0" step="0.01" x-model.number="opt.score_weight"
                                                class="w-full rounded-lg border-slate-200 text-sm font-bold text-indigo-600 py-2 px-2">
                                        </div>
                                        <div class="option-editor-wrap flex-1 min-w-0" :data-opt-id="'opt-' + index">
                                            <div x-ignore class="w-full">
                                                <div class="quill-option-target"></div>
                                            </div>
                                        </div>
                                        <button @click="removeOption(index)"
                                            class="text-rose-400 hover:text-rose-600 p-2 transition shrink-0">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Menjodohkan --}}
                        <template x-if="form.type === 'matching'">
                            <div class="space-y-3 w-full">
                                <template x-for="(opt, index) in form.options" :key="index">
                                    <div
                                        class="flex flex-col md:flex-row items-center md:items-start gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl transition-all hover:border-indigo-300 w-full">
                                        <div class="option-editor-wrap flex-1 w-full min-w-0"
                                            :data-opt-id="'opt-' + index + '-premise'">
                                            <div x-ignore class="w-full">
                                                <div class="quill-option-target"></div>
                                            </div>
                                        </div>

                                        <div class="py-1 md:pt-3 shrink-0">
                                            <i class="fas fa-arrow-right text-indigo-300"></i>
                                        </div>

                                        <div class="option-editor-wrap flex-1 w-full min-w-0"
                                            :data-opt-id="'opt-' + index + '-target'">
                                            <div x-ignore class="w-full">
                                                <div class="quill-option-target"></div>
                                            </div>
                                        </div>

                                        <button @click="removeOption(index)"
                                            class="text-rose-400 hover:text-rose-600 p-2 transition md:pt-3 shrink-0 self-end md:self-start">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Benar Salah --}}
                        <template x-if="form.type === 'true_false'">
                            <div class="space-y-3 w-full">
                                <template x-for="(opt, index) in form.options" :key="index">
                                    <div
                                        class="flex items-start gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl transition-all hover:border-indigo-300 w-full">
                                        <div class="option-editor-wrap flex-1 min-w-0" :data-opt-id="'opt-' + index">
                                            <div x-ignore class="w-full">
                                                <div class="quill-option-target"></div>
                                            </div>
                                        </div>
                                        <div class="flex flex-col gap-2 pt-1 shrink-0">
                                            <button @click="opt.is_correct = 1"
                                                :class="opt.is_correct == 1 ? 'bg-emerald-500 text-white border-emerald-500 shadow-md' : 'bg-white text-slate-400 border-slate-200 hover:border-emerald-300'"
                                                class="px-3 py-1.5 text-[10px] font-black tracking-widest rounded-lg border transition">BENAR</button>
                                            <button @click="opt.is_correct = 0"
                                                :class="opt.is_correct == 0 ? 'bg-rose-500 text-white border-rose-500 shadow-md' : 'bg-white text-slate-400 border-slate-200 hover:border-rose-300'"
                                                class="px-3 py-1.5 text-[10px] font-black tracking-widest rounded-lg border transition">SALAH</button>
                                        </div>
                                        <button @click="removeOption(index)"
                                            class="text-rose-400 hover:text-rose-600 p-2 transition pt-2 shrink-0">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Essay / Isian Singkat --}}
                        <template x-if="['essay', 'short_answer'].includes(form.type)">
                            <div class="space-y-4 w-full">
                                <template x-if="form.type === 'essay'">
                                    <div class="space-y-4">
                                        <label class="block max-w-xs">
                                            <span class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Nilai Maksimal</span>
                                            <input type="number" x-model.number="form.max_score" min="0.01" max="999999.99"
                                                step="0.01" required
                                                class="w-full rounded-xl border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 focus:ring-indigo-500">
                                        </label>
                                        <p class="text-xs font-semibold text-slate-500">Jawaban panjang dinilai berdasarkan pemahaman terhadap soal, secara manual oleh guru atau dengan AI.</p>
                                        <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                                            <div>
                                                <p class="text-sm font-black text-slate-700">Acuan Jawaban Uraian</p>
                                                <p class="mt-1 text-xs font-semibold text-slate-500">Tulis atau edit acuan secara manual di bawah, atau buat draf dengan AI.</p>
                                            </div>
                                            <button type="button" @click="generateEssayReference()" :disabled="isGeneratingReference"
                                                class="shrink-0 rounded-lg bg-violet-600 px-4 py-2.5 text-xs font-black text-white transition hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-60">
                                                <i class="fas fa-robot mr-1" :class="isGeneratingReference ? 'fa-spin' : ''"></i>
                                                <span x-text="isGeneratingReference ? 'Membuat acuan...' : 'Buat dengan AI'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="form.type === 'short_answer'">
                                    <div class="rounded-xl border border-sky-100 bg-sky-50 p-4">
                                        <p class="text-sm font-black text-slate-700">Kemungkinan Jawaban Isian Singkat</p>
                                        <p class="mt-1 text-xs font-semibold text-slate-600">Tambahkan semua variasi jawaban yang diterima. Sistem mencocokkan jawaban siswa dengan daftar ini.</p>
                                    </div>
                                </template>
                                <template x-for="(opt, index) in form.options" :key="index">
                                    <div
                                        class="flex items-start gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl transition-all hover:border-indigo-300 w-full">
                                        <div class="option-editor-wrap flex-1 min-w-0" :data-opt-id="'opt-' + index">
                                            <div x-ignore class="w-full">
                                                <div class="quill-option-target"></div>
                                            </div>
                                        </div>
                                        <button @click="removeOption(index)"
                                            class="text-rose-400 hover:text-rose-600 p-2 transition pt-2 shrink-0">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                    </div>
                </div>
            </div>

            {{-- Editor Penjelasan / Pembahasan (BARU) --}}
            <div
                class="bg-white p-1 rounded-[1.5rem] sm:rounded-[2rem] shadow-sm border border-slate-200 flex flex-col min-h-[300px] w-full overflow-hidden mt-6">
                <div
                    class="bg-emerald-50/50 px-4 sm:px-6 py-4 rounded-t-[1.5rem] sm:rounded-t-[2rem] border-b border-emerald-100 flex items-center justify-between shrink-0">
                    <span class="text-xs font-black text-emerald-600 uppercase tracking-widest">
                        <i class="fas fa-lightbulb mr-2"></i> Penjelasan / Pembahasan (Opsional)
                    </span>
                </div>
                <div class="flex-1 flex flex-col w-full overflow-hidden" x-ignore>
                    <div id="editorPenjelasan" class="flex-1 bg-white w-full" style="min-height: 250px;"></div>
                </div>
            </div>
            {{-- Tombol Simpan --}}
            <div class="mt-8 flex justify-end w-full">
                <button @click="saveQuestion()" :disabled="isSaving"
                    class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white px-10 py-3.5 rounded-xl font-black shadow-lg shadow-indigo-200 transition-all flex justify-center items-center gap-3 active:scale-95 disabled:opacity-70 disabled:cursor-not-allowed">
                    <span x-show="isSaving"
                        class="w-5 h-5 border-4 border-white border-t-transparent rounded-full animate-spin"></span>
                    <span x-text="isSaving ? 'Menyimpan...' : 'Simpan Pertanyaan'"></span>
                </button>
            </div>
        </div>
    </div>

    @include('soal.partials.scripts')
</x-app-layout>