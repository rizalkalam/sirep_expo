<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\ClaimAction;
use App\Actions\RecordPayment;
use App\Actions\ReleasePayment;
use App\Actions\StartPayment;
use App\Actions\VoidPayment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentMethodOption;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Exceptions\ActionNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Models\Setting;
use App\Models\Submission;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function show(Request $request, Submission $submission): View
    {
        $submission->load(['group', 'approver', 'processor', 'payment.payer']);
        $setting = Setting::current();
        $hasAccount = filled($submission->no_rekening);

        $methods = array_values(array_filter(
            PaymentMethod::cases(),
            fn (PaymentMethod $method): bool => ($setting->metode_bayar === PaymentMethodOption::Keduanya || $setting->metode_bayar->value === $method->value)
                && ($method === PaymentMethod::Tunai || $hasAccount),
        ));

        // Setelah validasi gagal, metode yang tadi dipakai tetap terpilih.
        $method = PaymentMethod::tryFrom((string) old('metode', $request->query('metode')));

        if (! in_array($method, $methods, true)) {
            $method = $hasAccount && in_array(PaymentMethod::Transfer, $methods, true) ? PaymentMethod::Transfer : ($methods[0] ?? null);
        }

        $lockedUntil = $submission->processing_at?->copy()->addMinutes(ClaimAction::PROCESSING_MINUTES);

        return view('panitia.pengajuan.bayar', [
            'submission' => $submission,
            'setting' => $setting,
            'methods' => $methods,
            'method' => $method,
            'lockedUntil' => $lockedUntil,
            'isLocked' => $submission->processing_by !== null && $lockedUntil?->isFuture(),
            'isMine' => $submission->processing_by === $request->user()->id,
            'isApprover' => $submission->approved_by === $request->user()->id,
            'isBlocked' => $submission->approved_by === $request->user()->id && $request->user()->role !== UserRole::Admin,
            'isLate' => $setting->isPast('batas_pengambilan'),
            'isNameDifferent' => $hasAccount && Str::lower(Str::squish((string) $submission->pemilik_rekening)) !== Str::lower(Str::squish($submission->perwakilan_nama)),
        ]);
    }

    public function start(Request $request, Submission $submission, StartPayment $action): RedirectResponse
    {
        return $this->run($submission, fn () => $action->handle($submission, $request->user()));
    }

    public function release(Request $request, Submission $submission, ReleasePayment $action): RedirectResponse
    {
        return $this->run($submission, fn () => $action->handle($submission, $request->user()), 'Proses bayar dibatalkan.');
    }

    public function store(PaymentRequest $request, Submission $submission, RecordPayment $action): RedirectResponse
    {
        $bukti = $request->file('bukti')->store('bukti', 'local');
        $izin = $request->boolean('is_pengganti') ? $request->file('izin')?->store('izin', 'local') : null;
        $saved = false;

        try {
            // store() mengembalikan false jika disk gagal menulis.
            if ($bukti === false || $izin === false) {
                return $this->back($submission)->withInput()->with('error', 'File gagal disimpan. Silakan kirim lagi.');
            }

            return $this->run($submission, function () use ($action, $request, $submission, $bukti, $izin, &$saved): void {
                $action->handle($submission, $request->user(), $request->details($bukti, $izin));
                $saved = true;
            }, 'Pembayaran dicatat.');
        } finally {
            if (! $saved) {
                Storage::disk('local')->delete(array_values(array_filter([$bukti, $izin])));
            }
        }
    }

    public function void(Request $request, Submission $submission, VoidPayment $action): RedirectResponse
    {
        $reason = $request->validate(['alasan' => ['required', 'string', 'max:2000']])['alasan'];

        return $this->run($submission, fn () => $action->handle($submission, $request->user(), $reason), 'Pencatatan pembayaran dibatalkan.');
    }

    /** Dua rangkap untuk dicetak dan ditandatangani, hanya selama pengajuan berstatus disetujui. */
    public function receipt(Request $request, Submission $submission): View
    {
        abort_unless($submission->status === SubmissionStatus::Disetujui, 404);

        return view('panitia.pengajuan.tanda-terima', [
            'submission' => $submission->load('group'),
            'panitia' => $request->user()->name,
            // Pengganti menulis nama dan NIM-nya sendiri.
            'isSubstitute' => $request->boolean('pengganti'),
        ]);
    }

    private function run(Submission $submission, Closure $action, ?string $success = null): RedirectResponse
    {
        try {
            $action();
        } catch (ActionNotAllowed $exception) {
            return $this->back($submission)->withInput()->with('error', $exception->getMessage());
        }

        return $success === null ? $this->back($submission) : $this->back($submission)->with('success', $success);
    }

    private function back(Submission $submission): RedirectResponse
    {
        return redirect()->route('panitia.pengajuan.bayar', $submission);
    }
}
