<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\CloseCash;
use App\Exceptions\ActionNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashClosingRequest;
use App\Models\ActivityLog;
use App\Models\Semester;
use App\Support\Recap;
use App\Support\RecapFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecapController extends Controller
{
    public function index(Request $request): View
    {
        $semester = Semester::viewed($request);
        $closings = $semester->cashClosings()->with('closer')->latest('tanggal')->paginate(25)->withQueryString();

        return view('panitia.rekap', [
            'semester' => $semester,
            'recap' => Recap::of($semester),
            'today' => $semester->cashClosings()->whereDate('tanggal', today())->first(),
            'closings' => $closings,
            // Hitungan yang sudah diganti di hari yang sama. Yang terakhir sama dengan isi cash_closings.
            'earlierCounts' => ActivityLog::query()->with('user')->where('aksi', 'close_cash')
                ->whereIn('data->cash_closing_id', $closings->pluck('id'))
                ->latest('id')->get()
                ->groupBy(fn (ActivityLog $log): int => $log->data['cash_closing_id'])
                ->map->skip(1),
        ]);
    }

    public function store(CashClosingRequest $request, CloseCash $action): RedirectResponse
    {
        // Formulir selalu menyebut semesternya, supaya hitungan tidak masuk ke semester yang baru dimulai.
        $semester = Semester::viewed($request);
        $page = redirect()->route('panitia.rekap.index', $semester->urlQuery());

        try {
            $closing = $action->handle(
                $request->user(),
                $request->integer('kas_dihitung'),
                $request->integer('tanda_terima_dihitung'),
                $request->validated('catatan'),
                $semester,
            );
        } catch (ActionNotAllowed $exception) {
            return $page->withInput()->with('error', $exception->getMessage());
        }

        return $page->with('success', "Kas hari ini ditutup. {$closing->differenceText()}.");
    }

    public function export(Request $request): BinaryFileResponse
    {
        $semester = Semester::viewed($request);
        $name = implode('-', ['rekap-reimburse', ...$semester->urlQuery(), today()->format('Y-m-d')]);
        $response = response()->download(RecapFile::create($semester), "{$name}.xlsx")->deleteFileAfterSend();
        // Bawaannya "public". File ini memuat nomor rekening, jadi tidak boleh disimpan perantara.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
