<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Support\GroupImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupImportController extends Controller
{
    /** Pratinjau tampil setelah formulir dikirim dengan tombol Pratinjau. */
    public function create(Request $request): View
    {
        return view('panitia.kelompok.impor', [
            'preview' => $request->session()->has('pratinjau') ? GroupImport::preview($request->old('daftar')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'daftar' => ['required', 'string', 'max:100000'],
            'aksi' => ['required', 'in:pratinjau,ubah,buat'],
        ]);

        if ($data['aksi'] !== 'buat') {
            $response = redirect()->route('panitia.kelompok.impor.create')->withInput();

            return $data['aksi'] === 'pratinjau' ? $response->with('pratinjau', true) : $response;
        }

        $count = GroupImport::run($data['daftar']);

        return redirect()->route('panitia.kelompok.index')->with('success', "{$count} kelompok dibuat.");
    }
}
