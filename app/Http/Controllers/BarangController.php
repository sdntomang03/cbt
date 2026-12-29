<?php

namespace App\Http\Controllers;

use App\Exports\BarangTemplateExport;
use App\Imports\BarangImport;
use App\Models\Barang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class BarangController extends Controller
{
    public function template()
    {
        return Excel::download(new BarangTemplateExport, 'template_barang.xlsx');
    }

    public function index(Request $request): View
    {
        $years = Barang::query()
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');
        $selectedYear = (int) $request->input('year', $years->first() ?: now()->year);
        $search = trim((string) $request->input('search'));

        $items = Barang::query()
            ->where('year', $selectedYear)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('arkas_id', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('arkas_id')
            ->paginate(50)
            ->withQueryString();

        return view('barang.index', compact('items', 'years', 'selectedYear', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $import = new BarangImport((int) $request->input('year'));
        Excel::import($import, $request->file('file'));

        return redirect()->route('barang.index', ['year' => $request->input('year')])
            ->with('success', $import->imported.' data barang berhasil diupload.');
    }

    public function destroyYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100', Rule::exists('barangs', 'year')],
        ]);

        $deleted = Barang::where('year', $validated['year'])->delete();

        return redirect()->route('barang.index')
            ->with('success', "Data barang tahun {$validated['year']} berhasil dihapus ({$deleted} data).");
    }
}
