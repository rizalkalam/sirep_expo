<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Support\GroupLinksFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GroupLinkController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        return response()->download(GroupLinksFile::create(), 'tautan-kelompok.xlsx')->deleteFileAfterSend();
    }
}
