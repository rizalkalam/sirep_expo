<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Http\Requests\GroupRequest;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('cari')->value());
        $angkatan = $request->integer('angkatan') ?: null;

        return view('panitia.kelompok.index', [
            'groups' => Group::query()
                ->with('submission')
                ->when($angkatan, fn (Builder $query) => $query->where('angkatan', $angkatan))
                ->when($search !== '', fn (Builder $query) => $query->whereAny(
                    ['nama', 'perwakilan_nama', 'perwakilan_nim'], 'like', '%'.addcslashes($search, '%_\\').'%',
                ))
                // Panjang nama lebih dulu supaya Kelompok 10 tampil setelah Kelompok 9.
                ->orderBy('angkatan')->orderByRaw('CHAR_LENGTH(nama)')->orderBy('nama')
                ->paginate(25)
                ->withQueryString(),
            'angkatanOptions' => Group::query()->whereNotNull('angkatan')->distinct()->orderBy('angkatan')->pluck('angkatan'),
            'search' => $search,
            'angkatan' => $angkatan,
        ]);
    }

    public function create(): View
    {
        return view('panitia.kelompok.form', ['group' => new Group]);
    }

    public function store(GroupRequest $request): RedirectResponse
    {
        $group = Group::create($request->validated());

        return redirect()->route('panitia.kelompok.index')->with('success', "{$group->nama} ditambahkan.");
    }

    public function edit(Group $group): View
    {
        return view('panitia.kelompok.form', ['group' => $group]);
    }

    public function update(GroupRequest $request, Group $group): RedirectResponse
    {
        $group->update($request->validated());

        return redirect()->route('panitia.kelompok.index')->with('success', "{$group->nama} disimpan.");
    }

    public function destroy(Group $group): RedirectResponse
    {
        $group->delete();

        return redirect()->route('panitia.kelompok.index')->with('success', "{$group->nama} dihapus.");
    }
}
