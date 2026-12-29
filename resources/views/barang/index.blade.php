<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-800">Cari Barang ARKAS</h2>
    </x-slot>

    @if (session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (auth()->user()->hasRole('admin'))
        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="mb-1 text-lg font-bold text-slate-800">Upload Data Barang</h3>
            <p class="mb-4 text-sm text-slate-500">
                Gunakan file XLSX, XLS, atau CSV dengan kolom <strong>id_barang</strong> dan <strong>nama_barang</strong>.
                <a href="{{ route('barang.template') }}" class="font-bold text-blue-600 hover:underline">
                    Unduh contoh template Excel
                </a>
            </p>

            <form method="POST" action="{{ route('barang.store') }}" enctype="multipart/form-data"
                class="grid gap-4 md:grid-cols-[180px_1fr_auto] md:items-end">
                @csrf
                <div>
                    <label for="year" class="mb-1 block text-sm font-semibold text-slate-700">Tahun Anggaran</label>
                    <input id="year" name="year" type="number" min="2000" max="2100"
                        value="{{ old('year', $selectedYear) }}" required
                        class="w-full rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label for="file" class="mb-1 block text-sm font-semibold text-slate-700">File Barang</label>
                    <input id="file" name="file" type="file" accept=".xlsx,.xls,.csv" required
                        class="block w-full rounded-xl border border-slate-300 p-2 text-sm">
                </div>
                <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 font-bold text-white hover:bg-blue-700">
                    Upload
                </button>
            </form>
        </section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <form method="GET" action="{{ route('barang.index') }}"
                class="grid gap-3 md:grid-cols-[180px_1fr_auto] md:items-end">
                <div>
                    <label for="search_year" class="mb-1 block text-sm font-semibold text-slate-700">Tahun</label>
                    <select id="search_year" name="year"
                        class="w-full rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected((int) $year === $selectedYear)>{{ $year }}</option>
                        @endforeach
                        @if ($years->isEmpty())
                            <option value="{{ now()->year }}">{{ now()->year }}</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label for="search" class="mb-1 block text-sm font-semibold text-slate-700">Cari ID atau Nama Barang</label>
                    <input id="search" name="search" type="search" value="{{ $search }}"
                        placeholder="Masukkan ID barang atau nama..."
                        class="w-full rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-500">
                </div>
                <button type="submit"
                    class="rounded-xl bg-slate-800 px-5 py-2.5 font-bold text-white hover:bg-slate-900">
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">ID Barang ARKAS</th>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Nama Barang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 font-mono font-bold text-slate-800">{{ $item->arkas_id }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $item->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-5 py-10 text-center text-slate-500">
                                Tidak ada data barang untuk tahun {{ $selectedYear }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $items->links() }}</div>
        @endif
    </section>

    @if (auth()->user()->hasRole('admin') && $years->isNotEmpty())
        <section class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-5">
            <h3 class="mb-1 font-bold text-rose-800">Hapus Data Barang Berdasarkan Tahun</h3>
            <p class="mb-4 text-sm text-rose-700">Tindakan ini menghapus semua data barang pada tahun yang dipilih.</p>
            <form method="POST" action="{{ route('barang.destroy-year') }}"
                onsubmit="return confirm('Hapus semua data barang tahun yang dipilih?')">
                @csrf
                @method('DELETE')
                <div class="flex max-w-md gap-3">
                    <select name="year" required
                        class="flex-1 rounded-xl border-rose-300 bg-white focus:border-rose-500 focus:ring-rose-500">
                        @foreach ($years as $year)
                            <option value="{{ $year }}">{{ $year }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-xl bg-rose-600 px-5 py-2.5 font-bold text-white hover:bg-rose-700">
                        Hapus Tahun
                    </button>
                </div>
            </form>
        </section>
    @endif
</x-app-layout>
