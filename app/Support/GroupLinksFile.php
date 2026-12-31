<?php

namespace App\Support;

use App\Models\Semester;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class GroupLinksFile
{
    /** Menulis daftar tautan ke file sementara dan mengembalikan lokasinya. */
    public static function create(?Semester $semester = null): string
    {
        $semester ??= Semester::current();
        $path = tempnam(sys_get_temp_dir(), 'tautan');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(self::row('Mata kuliah', 'Kelas', 'Angkatan', 'Kelompok', 'Perwakilan', 'NIM', 'Tautan'));

        foreach ($semester->groups()->orderBy('mata_kuliah')->orderBy('kelas')->orderBy('id')->lazy() as $group) {
            $writer->addRow(self::row((string) $group->mata_kuliah, (string) $group->kelas, (string) $group->angkatan, $group->nama, (string) $group->perwakilan_nama, (string) $group->perwakilan_nim, $group->link()));
        }

        $writer->close();

        return $path;
    }

    /** Selalu sel teks, supaya nama yang diawali "=" tidak menjadi rumus. */
    private static function row(string ...$values): Row
    {
        return new Row(array_map(fn (string $value): StringCell => new StringCell($value, null), $values));
    }
}
