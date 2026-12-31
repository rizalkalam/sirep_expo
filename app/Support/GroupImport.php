<?php

namespace App\Support;

use App\Models\Group;
use App\Models\Semester;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Impor kelompok dari teks. Setiap baris berisi mata kuliah, kelas, angkatan, nama kelompok,
 * nama perwakilan, dan NIM, dipisah titik koma atau tab (hasil salin enam kolom dari Excel).
 */
class GroupImport
{
    /**
     * @return array{
     *     new: list<array{mata_kuliah: string, kelas: string, angkatan: int, nama: string, perwakilan_nama: string, perwakilan_nim: string}>,
     *     skipped: list<string>,
     *     invalid: list<string>,
     * }
     */
    public static function preview(?string $text): array
    {
        $seen = [];
        foreach (Semester::current()->groups()->get(['mata_kuliah', 'kelas', 'nama']) as $group) {
            $seen[self::key($group->mata_kuliah, $group->kelas, $group->nama)] = true;
        }

        $result = ['new' => [], 'skipped' => [], 'invalid' => []];

        foreach (preg_split('/\R/u', (string) $text) as $line) {
            if (Str::squish($line) === '') {
                continue;
            }

            $columns = array_map(Str::squish(...), preg_split('/[;\t]/', $line));
            $angkatan = Group::parseAngkatan($columns[2] ?? null);

            if (count($columns) !== 6 || $angkatan === null || in_array('', $columns, true)
                || mb_strlen($columns[0]) > 100 || mb_strlen($columns[1]) > 20
                || mb_strlen($columns[3]) > 255 || mb_strlen($columns[4]) > 255 || mb_strlen($columns[5]) > 30) {
                $result['invalid'][] = Str::squish($line);

                continue;
            }

            [$mataKuliah, $kelas, , $nama, $perwakilanNama, $perwakilanNim] = $columns;
            $row = [
                'mata_kuliah' => $mataKuliah, 'kelas' => $kelas, 'angkatan' => $angkatan, 'nama' => $nama,
                'perwakilan_nama' => $perwakilanNama, 'perwakilan_nim' => $perwakilanNim,
            ];
            $key = self::key($mataKuliah, $kelas, $nama);

            if (isset($seen[$key])) {
                $result['skipped'][] = "{$nama}, {$mataKuliah} kelas {$kelas}";
            } else {
                $result['new'][] = $row;
            }

            $seen[$key] = true;
        }

        return $result;
    }

    /** @return int jumlah kelompok yang dibuat */
    public static function run(?string $text): int
    {
        $semester = Semester::current();

        return DB::transaction(fn (): int => collect(self::preview($text)['new'])
            ->map(fn (array $row): Group => $semester->groups()->firstOrCreate(Arr::only($row, ['mata_kuliah', 'kelas', 'nama']), $row))
            ->filter(fn (Group $group): bool => $group->wasRecentlyCreated)
            ->count());
    }

    /** Database tidak membedakan huruf besar dan kecil pada nama, jadi perbandingan di sini juga tidak. */
    private static function key(?string $mataKuliah, ?string $kelas, string $nama): string
    {
        return mb_strtolower("{$mataKuliah}|{$kelas}|{$nama}");
    }
}
