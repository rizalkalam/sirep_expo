<?php

namespace App\Support;

use App\Models\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Impor kelompok dari teks. Setiap baris berisi angkatan, nama kelompok, nama perwakilan,
 * dan NIM, dipisah titik koma atau tab (hasil salin empat kolom dari Excel).
 */
class GroupImport
{
    /**
     * @return array{
     *     new: list<array{angkatan: int, nama: string, perwakilan_nama: string, perwakilan_nim: string}>,
     *     skipped: list<string>,
     *     invalid: list<string>,
     * }
     */
    public static function preview(?string $text): array
    {
        $seen = [];
        foreach (Group::query()->get(['angkatan', 'nama']) as $group) {
            $seen[self::key($group->angkatan, $group->nama)] = true;
        }

        $result = ['new' => [], 'skipped' => [], 'invalid' => []];

        foreach (preg_split('/\R/u', (string) $text) as $line) {
            if (Str::squish($line) === '') {
                continue;
            }

            $columns = array_map(Str::squish(...), preg_split('/[;\t]/', $line));
            $angkatan = Group::parseAngkatan($columns[0]);

            if (count($columns) !== 4 || $angkatan === null || in_array('', $columns, true)
                || mb_strlen($columns[1]) > 255 || mb_strlen($columns[2]) > 255 || mb_strlen($columns[3]) > 30) {
                $result['invalid'][] = Str::squish($line);

                continue;
            }

            $row = ['angkatan' => $angkatan, 'nama' => $columns[1], 'perwakilan_nama' => $columns[2], 'perwakilan_nim' => $columns[3]];
            $key = self::key($row['angkatan'], $row['nama']);

            if (isset($seen[$key])) {
                $result['skipped'][] = "{$row['nama']} ({$row['angkatan']})";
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
        return DB::transaction(fn (): int => collect(self::preview($text)['new'])
            ->map(fn (array $row): Group => Group::query()->firstOrCreate(['angkatan' => $row['angkatan'], 'nama' => $row['nama']], $row))
            ->filter(fn (Group $group): bool => $group->wasRecentlyCreated)
            ->count());
    }

    /** Database tidak membedakan huruf besar dan kecil pada nama, jadi perbandingan di sini juga tidak. */
    private static function key(?int $angkatan, string $nama): string
    {
        return $angkatan.'|'.mb_strtolower($nama);
    }
}
