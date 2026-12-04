@props(['q'])

<div class="relative">
    <template x-if="q.manual_grading">
        <textarea rows="8" x-model="answers[q.id]"
            @input.debounce.1000ms="saveAnswer(q.id, $event.target.value)"
            @blur="saveAnswer(q.id, $event.target.value)"
            class="w-full p-6 bg-white border-2 border-slate-100 rounded-[2rem] text-slate-700 shadow-sm text-base focus:ring-4 focus:ring-indigo-100 focus:border-indigo-300 transition-all outline-none resize-y"
            placeholder="Tuliskan jawaban uraian Anda di sini..."></textarea>
    </template>
    <template x-if="!q.manual_grading">
        <input type="text" x-model="answers[q.id]" @input.debounce.1000ms="saveAnswer(q.id, $event.target.value)"
            @blur="saveAnswer(q.id, $event.target.value)"
            class="w-full p-6 pr-32 bg-white border-2 border-slate-100 rounded-[2rem] text-slate-700 shadow-sm text-lg focus:ring-4 focus:ring-indigo-100 focus:border-indigo-300 transition-all outline-none"
            placeholder="Ketik jawaban singkat Anda di sini...">
    </template>

    <div
        x-show="!q.manual_grading"
        class="absolute right-6 top-1/2 -translate-y-1/2 text-xs text-slate-400 bg-slate-100 px-3 py-1 rounded-full pointer-events-none">
        <span x-text="answers[q.id] ? answers[q.id].length : 0"></span> Karakter
    </div>
    <p x-show="q.manual_grading" class="mt-2 text-right text-xs font-bold text-slate-400">
        <span x-text="answers[q.id] ? answers[q.id].length : 0"></span> karakter
    </p>
</div>
