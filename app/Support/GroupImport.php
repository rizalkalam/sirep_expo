<?php

namespace App\Support;

use App\Models\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Impor kelompok dari teks. Setiap baris berisi nama kelompok, nama perwakilan, dan NIM,
 * dipisah titik koma atau tab (hasil salin tiga kolom dari Excel).
 */
class GroupImport
{
    /**
     * @return array{
     *     new: list<array{nama: string, perwakilan_nama: string, perwakilan_nim: string}>,
     *     skipped: list<string>,
     *     invalid: list<string>,
     * }
     */
    public static function preview(?string $text): array
    {
        // Database tidak membedakan huruf besar dan kecil pada nama, jadi perbandingan di sini juga tidak.
        $seen = Group::query()->pluck('nama')->mapWithKeys(fn (string $nama): array => [mb_strtolower($nama) => true])->all();
        $result = ['new' => [], 'skipped' => [], 'invalid' => []];

        foreach (preg_split('/\R/u', (string) $text) as $line) {
            if (Str::squish($line) === '') {
                continue;
            }

            $columns = array_map(Str::squish(...), preg_split('/[;\t]/', $line));

            if (count($columns) !== 3 || in_array('', $columns, true)
                || mb_strlen($columns[0]) > 255 || mb_strlen($columns[1]) > 255 || mb_strlen($columns[2]) > 30) {
                $result['invalid'][] = Str::squish($line);

                continue;
            }

            $key = mb_strtolower($columns[0]);

            if (isset($seen[$key])) {
                $result['skipped'][] = $columns[0];
            } else {
                $result['new'][] = array_combine(['nama', 'perwakilan_nama', 'perwakilan_nim'], $columns);
            }

            $seen[$key] = true;
        }

        return $result;
    }

    /** @return int jumlah kelompok yang dibuat */
    public static function run(?string $text): int
    {
        return DB::transaction(fn (): int => collect(self::preview($text)['new'])
            ->map(fn (array $row): Group => Group::query()->firstOrCreate(['nama' => $row['nama']], $row))
            ->filter(fn (Group $group): bool => $group->wasRecentlyCreated)
            ->count());
    }
}
