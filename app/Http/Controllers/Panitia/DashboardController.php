<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Semester;
use App\Support\Recap;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $semester = Semester::viewed($request);

        return view('panitia.dasbor', [
            'semester' => $semester,
            'recap' => Recap::of($semester),
            // Pekerjaan yang tertinggal di semester yang baru saja diganti.
            'leftovers' => ! $semester->isActive() ? collect() : Semester::query()
                ->where('berakhir_pada', '>=', today()->subDays(Semester::READABLE_DAYS))->latest('kode')->get()
                ->map(fn (Semester $old): array => ['semester' => $old, ...$old->pending()])
                ->filter(fn (array $row): bool => $row['unreviewed'] + $row['unpaid'] > 0),
            // Sanggahan tidak dipisah per semester, supaya yang lama tetap dijawab.
            'openDisputes' => Dispute::query()->whereNull('dijawab_pada')->count(),
        ]);
    }
}
