<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\StartSemester;
use App\Http\Controllers\Controller;
use App\Http\Requests\SemesterRequest;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function create(): View
    {
        $semester = Semester::current();

        return view('panitia.semester', [
            'semester' => $semester,
            'pending' => $semester->pending(),
            'choices' => StartSemester::choices($semester),
        ]);
    }

    public function store(SemesterRequest $request, StartSemester $action): RedirectResponse
    {
        $semester = $action->handle($request->user(), $request->integer('kode'));

        return redirect()->route('panitia.pengaturan.edit')
            ->with('success', "Semester {$semester->label()} dimulai. Periksa kas awal dan tanggal di bawah, lalu simpan.");
    }
}
