<?php

namespace App\Support;

use App\Models\Group;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class GroupLinksFile
{
    /** Menulis daftar tautan ke file sementara dan mengembalikan lokasinya. */
    public static function create(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'tautan');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(self::row('Angkatan', 'Kelompok', 'Perwakilan', 'NIM', 'Tautan'));

        foreach (Group::query()->orderBy('angkatan')->orderBy('id')->lazy() as $group) {
            $writer->addRow(self::row((string) $group->angkatan, $group->nama, (string) $group->perwakilan_nama, (string) $group->perwakilan_nim, $group->link()));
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
