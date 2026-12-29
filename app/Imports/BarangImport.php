<?php

namespace App\Imports;

use App\Models\Barang;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BarangImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    public function __construct(private readonly int $year)
    {
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $values = $row->mapWithKeys(fn ($value, $key) => [
                $this->normalizeKey((string) $key) => $value,
            ]);

            $arkasId = trim((string) ($values['id_barang'] ?? $values['kode_barang'] ?? $values['kode'] ?? $values['id'] ?? ''));
            $name = trim((string) ($values['nama_barang'] ?? $values['nama'] ?? $values['uraian_barang'] ?? $values['uraian'] ?? ''));

            if ($arkasId === '' || $name === '') {
                continue;
            }

            Barang::updateOrCreate(
                ['year' => $this->year, 'arkas_id' => $arkasId],
                ['name' => $name]
            );
            $this->imported++;
        }
    }

    private function normalizeKey(string $key): string
    {
        return preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($key))) ?? strtolower(trim($key));
    }
}
