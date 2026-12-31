<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\CloseCash;
use App\Exceptions\ActionNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashClosingRequest;
use App\Models\ActivityLog;
use App\Models\CashClosing;
use App\Models\Setting;
use App\Support\Recap;
use App\Support\RecapFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecapController extends Controller
{
    public function index(): View
    {
        $closings = CashClosing::query()->with('closer')->latest('tanggal')->paginate(25);

        return view('panitia.rekap', [
            'recap' => Recap::of(Setting::current()),
            'today' => CashClosing::query()->whereDate('tanggal', today())->first(),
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
        $page = redirect()->route('panitia.rekap.index');

        try {
            $closing = $action->handle(
                $request->user(),
                $request->integer('kas_dihitung'),
                $request->integer('tanda_terima_dihitung'),
                $request->validated('catatan'),
            );
        } catch (ActionNotAllowed $exception) {
            return $page->withInput()->with('error', $exception->getMessage());
        }

        return $page->with('success', "Kas hari ini ditutup. {$closing->differenceText()}.");
    }

    public function export(): BinaryFileResponse
    {
        $response = response()->download(RecapFile::create(), 'rekap-reimburse-'.today()->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
        // Bawaannya "public". File ini memuat nomor rekening, jadi tidak boleh disimpan perantara.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
