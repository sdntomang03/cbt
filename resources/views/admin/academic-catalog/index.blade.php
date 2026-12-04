<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4">
            <div>
                <h2 class="font-black text-2xl text-slate-800 tracking-tight">{{ $title }}</h2>
                <p class="text-sm text-slate-500 font-bold">
                    @if($school)
                    {{ $school->name }} &middot; Kelola data {{ strtolower($title) }} sekolah.
                    @else
                    Pilih sekolah untuk mengelola data {{ strtolower($title) }}.
                    @endif
                </p>
            </div>
            @if($school)
            <button type="button" onclick="openCatalogModal()"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white rounded-xl font-bold hover:bg-indigo-700">
                <i class="fas fa-plus"></i> {{ $itemLabel }} Baru
            </button>
            @endif
        </div>
    </x-slot>

    <div class="py-8 px-4 sm:px-6 lg:px-8">
        @if(auth()->user()->hasRole('admin'))
        <form method="GET" action="{{ route('admin.'.$routePrefix.'.index') }}"
            class="mb-6 bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <label for="school_id" class="block text-xs font-black text-slate-500 uppercase tracking-widest mb-3">
                <i class="fas fa-building text-indigo-500 mr-1"></i> Pilih Sekolah
            </label>
            <select id="school_id" name="school_id" onchange="this.form.submit()"
                class="block w-full rounded-xl border-slate-200 shadow-sm focus:border-indigo-500 font-bold text-slate-800 py-3 px-4 bg-slate-50">
                <option value="">-- Pilih Sekolah --</option>
                @foreach($schools as $schoolOption)
                <option value="{{ $schoolOption->id }}" {{ $selectedSchoolId == $schoolOption->id ? 'selected' : '' }}>
                    {{ $schoolOption->name }}
                </option>
                @endforeach
            </select>
        </form>
        @endif

        @if(session('success'))
        <div class="mb-6 rounded-xl border-l-4 border-emerald-500 bg-emerald-50 p-4 text-emerald-700 font-bold">
            {{ session('success') }}
        </div>
        @endif
        @if(session('error'))
        <div class="mb-6 rounded-xl border-l-4 border-rose-500 bg-rose-50 p-4 text-rose-700 font-bold">
            {{ session('error') }}
        </div>
        @endif
        @if($errors->any())
        <div class="mb-6 rounded-xl border-l-4 border-rose-500 bg-rose-50 p-4 text-rose-700">
            <p class="font-black mb-1">Data belum dapat disimpan:</p>
            <ul class="list-disc list-inside text-sm font-bold">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
        @endif

        @if($school)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-[10px] uppercase tracking-widest text-slate-400 font-black">
                        <tr>
                            <th class="p-4">Nama {{ $itemLabel }}</th>
                            <th class="p-4">Digunakan Pada</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm font-bold text-slate-700">
                        @forelse($items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="p-4 text-slate-800">{{ $item->name }}</td>
                            <td class="p-4">
                                @if($routePrefix === 'subjects')
                                {{ $item->exams_count }} ujian
                                @else
                                {{ $item->exams_count }} ujian &middot; {{ $item->classrooms_count }} kelas
                                @endif
                            </td>
                            <td class="p-4 text-right whitespace-nowrap">
                                <button type="button" data-id="{{ $item->id }}" data-name="{{ $item->name }}"
                                    onclick="editCatalogItem(this)"
                                    class="px-3 py-2 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white"
                                    aria-label="Edit {{ $item->name }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('admin.'.$routePrefix.'.destroy', $item) }}" method="POST"
                                    class="inline" onsubmit="return confirm('Hapus {{ $itemLabel }} {{ $item->name }}?')">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                                    <button class="px-3 py-2 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white"
                                        aria-label="Hapus {{ $item->name }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="p-10 text-center text-slate-400">Belum ada data {{ strtolower($title) }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
            <i class="fas fa-building text-4xl mb-4 text-slate-300 block"></i>
            <p class="font-bold text-slate-600">Pilih sekolah terlebih dahulu.</p>
            <p class="text-sm text-slate-500 mt-1">Data akan ditampilkan sesuai sekolah yang dipilih.</p>
        </div>
        @endif
    </div>

    @if($school)
    <div id="catalog-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl">
            <div class="flex justify-between items-center p-6 border-b">
                <h3 id="catalog-modal-title" class="font-black text-xl text-slate-800">{{ $itemLabel }} Baru</h3>
                <button type="button" onclick="closeCatalogModal()" class="text-slate-400 hover:text-rose-500 text-xl"
                    aria-label="Tutup"><i class="fas fa-times"></i></button>
            </div>
            <form id="catalog-form" method="POST" action="{{ route('admin.'.$routePrefix.'.store') }}" class="p-6 space-y-4">
                @csrf
                <input id="catalog-method" type="hidden" name="_method" value="POST">
                <input id="catalog-item-id" type="hidden" name="item_id" value="{{ old('item_id') }}">
                <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                <label class="block">
                    <span class="label">Nama {{ $itemLabel }}</span>
                    <input id="catalog-name" name="name" value="{{ old('name') }}" required maxlength="255"
                        class="input" placeholder="Masukkan nama {{ strtolower($itemLabel) }}">
                </label>
                <div class="pt-2 flex justify-end gap-3">
                    <button type="button" onclick="closeCatalogModal()"
                        class="px-5 py-2.5 rounded-xl font-bold bg-slate-100 text-slate-600">Batal</button>
                    <button class="px-5 py-2.5 rounded-xl font-bold bg-indigo-600 text-white hover:bg-indigo-700">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .label { display:block; margin-bottom:.5rem; font-size:.7rem; font-weight:900; text-transform:uppercase; letter-spacing:.08em; color:#94a3b8 }
        .input { width:100%; border:1px solid #e2e8f0; border-radius:.75rem; padding:.65rem .8rem; font-weight:700 }
    </style>
    <script>
        const catalogModal = document.getElementById('catalog-modal');
        const catalogForm = document.getElementById('catalog-form');
        const catalogStoreUrl = @json(route('admin.'.$routePrefix.'.store'));
        const catalogBaseUrl = @json(url('/admin/'.$routePrefix));

        function openCatalogModal() {
            catalogForm.reset();
            catalogForm.action = catalogStoreUrl;
            document.getElementById('catalog-method').value = 'POST';
            document.getElementById('catalog-item-id').value = '';
            document.getElementById('catalog-modal-title').textContent = @json($itemLabel.' Baru');
            catalogModal.classList.remove('hidden');
            catalogModal.classList.add('flex');
        }

        function editCatalogItem(button) {
            catalogForm.action = `${catalogBaseUrl}/${button.dataset.id}`;
            document.getElementById('catalog-method').value = 'PUT';
            document.getElementById('catalog-item-id').value = button.dataset.id;
            document.getElementById('catalog-modal-title').textContent = @json('Edit '.$itemLabel);
            document.getElementById('catalog-name').value = button.dataset.name;
            catalogModal.classList.remove('hidden');
            catalogModal.classList.add('flex');
        }

        function closeCatalogModal() {
            catalogModal.classList.add('hidden');
            catalogModal.classList.remove('flex');
        }

        @if($errors->any())
            @if(old('item_id'))
                catalogForm.action = `${catalogBaseUrl}/${@json(old('item_id'))}`;
                document.getElementById('catalog-method').value = 'PUT';
                document.getElementById('catalog-modal-title').textContent = @json('Edit '.$itemLabel);
            @endif
            catalogModal.classList.remove('hidden');
            catalogModal.classList.add('flex');
        @endif
    </script>
    @endif
</x-app-layout>
