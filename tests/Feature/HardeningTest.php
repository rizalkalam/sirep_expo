<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use PDOException;
use Tests\TestCase;

/** Penjagaan sebelum dipasang di server. */
class HardeningTest extends TestCase
{
    public function test_log_query_gagal_tidak_memuat_token_atau_isian(): void
    {
        Log::spy();
        $cause = new PDOException("Duplicate entry 'token-rahasia' for key 'groups_token_unique'");

        app(ExceptionHandler::class)->report(
            new QueryException('mysql', 'select * from `groups` where `token` = ?', ['token-rahasia'], $cause),
        );

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context): bool => ! str_contains($message.print_r($context, true), 'token-rahasia')
                && $context['sql'] === 'select * from `groups` where `token` = ?',
        );
    }

    public function test_berkas_privat_tidak_punya_alamat_langsung(): void
    {
        $this->get('/storage/bukti/contoh.jpg')->assertNotFound();
    }
}
