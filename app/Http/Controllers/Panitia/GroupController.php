<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Http\Requests\GroupRequest;
use App\Models\Group;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(Request $request): View
    {
        $semester = Semester::viewed($request);
        $search = trim($request->string('cari')->value());
        $angkatan = $request->integer('angkatan') ?: null;
        $mataKuliah = $request->string('mata_kuliah')->value();
        $pengajuan = $request->string('pengajuan')->value();

        return view('panitia.kelompok.index', [
            'semester' => $semester,
            'pengajuan' => $pengajuan,
            'groups' => $semester->groups()
                ->with('submission')
                ->when($pengajuan === 'belum', fn (Builder $query) => $query->doesntHave('submission'))
                ->when($pengajuan === 'sudah', fn (Builder $query) => $query->has('submission'))
                ->when($mataKuliah !== '', fn (Builder $query) => $query->where('mata_kuliah', $mataKuliah))
                ->when($angkatan, fn (Builder $query) => $query->where('angkatan', $angkatan))
                ->when($search !== '', fn (Builder $query) => $query->whereAny(
                    ['nama', 'kelas', 'perwakilan_nama', 'perwakilan_nim'], 'like', '%'.addcslashes($search, '%_\\').'%',
                ))
                // Panjang nama lebih dulu supaya Kelompok 10 tampil setelah Kelompok 9.
                ->orderBy('mata_kuliah')->orderBy('kelas')->orderByRaw('CHAR_LENGTH(nama)')->orderBy('nama')
                ->paginate(25)
                ->withQueryString(),
            'courseOptions' => $semester->groups()->whereNotNull('mata_kuliah')->distinct()->orderBy('mata_kuliah')->pluck('mata_kuliah'),
            'mataKuliah' => $mataKuliah,
            'angkatanOptions' => $semester->groups()->whereNotNull('angkatan')->distinct()->orderBy('angkatan')->pluck('angkatan'),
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

        return redirect()->route('panitia.kelompok.index')->with('success', "{$group->fullName()} ditambahkan.");
    }

    public function edit(Group $group): View
    {
        return view('panitia.kelompok.form', ['group' => $group]);
    }

    public function update(GroupRequest $request, Group $group): RedirectResponse
    {
        $group->update($request->validated());

        return redirect()->route('panitia.kelompok.index', $group->semester->urlQuery())->with('success', "{$group->fullName()} disimpan.");
    }

    public function destroy(Group $group): RedirectResponse
    {
        $group->delete();

        return redirect()->route('panitia.kelompok.index', $group->semester->urlQuery())->with('success', "{$group->fullName()} dihapus.");
    }
}
