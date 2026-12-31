<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Support\GroupLinksFile;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GroupLinkController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        return response()->download(GroupLinksFile::create(Semester::viewed($request)), 'tautan-kelompok.xlsx')->deleteFileAfterSend();
    }
}
