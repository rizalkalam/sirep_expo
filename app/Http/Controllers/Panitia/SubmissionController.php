<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\ApproveClaim;
use App\Actions\CancelApproval;
use App\Actions\RejectClaim;
use App\Actions\ReopenRejectedClaim;
use App\Actions\RequestRevision;
use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmissionReviewRequest;
use App\Models\Semester;
use App\Models\Submission;
use App\Support\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $semester = Semester::viewed($request);
        $search = trim($request->string('cari')->value());
        $status = $request->string('status')->value();
        $validStatus = collect(SubmissionStatus::cases())->first(fn (SubmissionStatus $item): bool => $item->value === $status);

        // "dibayar" mencakup dua status: tunai sudah diambil dan transfer sudah dikirim.
        $paid = [SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer];
        $counts = Submission::query()->inSemester($semester)->toBase()->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        return view('panitia.pengajuan.index', [
            'semester' => $semester,
            'counts' => $counts,
            'paidCount' => collect($paid)->sum(fn (SubmissionStatus $item): int => (int) $counts->get($item->value, 0)),
            'groupCount' => $semester->groups()->count(),
            'submissions' => Submission::query()->inSemester($semester)
                ->with('group.semester')
                ->when($validStatus, fn (Builder $query) => $query->where('status', $validStatus))
                ->when($status === 'dibayar', fn (Builder $query) => $query->whereIn('status', $paid))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereAny(['no_bukti', 'judul_poster', 'perwakilan_nama', 'perwakilan_nim', 'nomor_nota'], 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhereHas('group', fn (Builder $group) => $group->whereAny(
                        ['nama', 'mata_kuliah', 'kelas', 'perwakilan_nama', 'perwakilan_nim'],
                        'like',
                        '%'.addcslashes($search, '%_\\').'%',
                    ))))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'search' => $search,
            'status' => $status === 'dibayar' ? $status : $validStatus?->value,
        ]);
    }

    public function show(Submission $submission): View
    {
        $submission->load([
            'group.semester',
            'approver',
            'processor',
            'payment',
            'disputes.responder',
            'activityLogs' => fn ($query) => $query->with('user')->latest('id'),
        ]);

        $semester = $submission->group->semester;

        return view('panitia.pengajuan.show', [
            'submission' => $submission,
            'duplicates' => $submission->suspectedDuplicates()->with('group')->get(),
            'semester' => $semester,
            'messages' => Message::forSubmission($submission, $semester),
        ]);
    }

    public function file(Submission $submission, string $jenis): StreamedResponse
    {
        $path = match ($jenis) {
            'nota' => $submission->nota_path,
            'poster' => $submission->poster_path,
            'bukti' => $submission->payment?->bukti_path,
            'izin' => $submission->payment?->izin_path,
        };

        abort_unless($path !== null && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, "{$submission->no_bukti}-{$jenis}.".pathinfo($path, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(SubmissionReviewRequest $request, Submission $submission, ApproveClaim $action): RedirectResponse
    {
        return $this->review($request, $submission, fn () => $action->handle(
            $submission,
            $request->user(),
            $request->nonClaimCost(),
            $request->seenLimit(),
        ));
    }

    public function revise(SubmissionReviewRequest $request, Submission $submission, RequestRevision $action): RedirectResponse
    {
        return $this->review($request, $submission, fn () => $action->handle(
            $submission,
            $request->user(),
            $request->reason(),
        ));
    }

    public function reject(SubmissionReviewRequest $request, Submission $submission, RejectClaim $action): RedirectResponse
    {
        return $this->review($request, $submission, fn () => $action->handle(
            $submission,
            $request->user(),
            $request->reason(),
        ));
    }

    public function cancelApproval(SubmissionReviewRequest $request, Submission $submission, CancelApproval $action): RedirectResponse
    {
        return $this->review($request, $submission, fn () => $action->handle(
            $submission,
            $request->user(),
            $request->reason(),
        ));
    }

    public function reopen(SubmissionReviewRequest $request, Submission $submission, ReopenRejectedClaim $action): RedirectResponse
    {
        return $this->review($request, $submission, fn () => $action->handle(
            $submission,
            $request->user(),
            $request->reason(),
        ));
    }

    private function review(SubmissionReviewRequest $request, Submission $submission, callable $action): RedirectResponse
    {
        try {
            $action();
        } catch (ActionNotAllowed $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('panitia.pengajuan.show', $submission)->with('success', 'Keputusan pengajuan disimpan.');
    }
}
