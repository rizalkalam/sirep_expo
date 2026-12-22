<?php

namespace App\Support;

use App\Enums\PaymentMethod;

/** Isian formulir konfirmasi bayar. Nominal sengaja tidak ada karena diambil dari server. */
final readonly class PaymentDetails
{
    public function __construct(
        public PaymentMethod $metode,
        public string $buktiPath,
        public bool $notaAsliDiterima,
        public ?string $pengambilNama = null,
        public ?string $pengambilNim = null,
        public bool $isPengganti = false,
        public ?string $izinPath = null,
        public ?string $alasanTelat = null,
    ) {}
}
