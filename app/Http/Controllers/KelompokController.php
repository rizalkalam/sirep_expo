<?php

namespace App\Http\Controllers;

use App\Actions\ResubmitClaim;
use App\Actions\SubmitClaim;
use App\Actions\SubmitDispute;
use App\Exceptions\ActionNotAllowed;
use App\Http\Requests\ClaimRequest;
use App\Http\Requests\DisputeRequest;
use App\Models\Group;
use App\Models\Setting;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman kelompok di /k/{token}. Tanpa login: token pada tautan adalah kuncinya. */
class KelompokController extends Controller
{
    public function show(Group $group): View
    {
        $submission = $group->submission()->with(['payment', 'disputes'])->first();
        $setting = Setting::current();

        return view('kelompok.show', [
            'group' => $group,
            'submission' => $submission,
            'setting' => $setting,
            'sanggahanDitutup' => $submission ? SubmitDispute::closedReason($submission, $setting) : null,
        ]);
    }

    public function store(ClaimRequest $request, Group $group, SubmitClaim $action): RedirectResponse
    {
        return $this->send($request, $group, 'Pengajuan terkirim. Simpan tautan ini untuk memantau statusnya.',
            fn (array $data, ?string $nota, ?string $poster) => $action->handle($group, $data, $nota, $poster));
    }

    public function update(ClaimRequest $request, Group $group, ResubmitClaim $action): RedirectResponse
    {
        $submission = $group->submission()->firstOrFail();

        return $this->send($request, $group, 'Perbaikan terkirim.',
            fn (array $data, ?string $nota, ?string $poster) => $action->handle($submission, $data, $nota, $poster));
    }

    public function dispute(DisputeRequest $request, Group $group, SubmitDispute $action): RedirectResponse
    {
        $page = redirect()->route('kelompok.show', $group->token);

        try {
            $action->handle($group->submission()->firstOrFail(), $request->validated('sanggahan'));
        } catch (ActionNotAllowed $e) {
            return $page->withInput()->with('error', $e->getMessage());
        }

        return $page->with('success', 'Sanggahan terkirim. Balasan panitia akan tampil di halaman ini.');
    }

    /** File hanya dicari lewat pengajuan milik kelompok ini, tidak pernah lewat path atau ID dari browser. */
    public function file(Group $group, string $jenis): StreamedResponse
    {
        $submission = $group->submission()->with('payment')->firstOrFail();

        $path = match ($jenis) {
            'nota' => $submission->nota_path,
            'poster' => $submission->poster_path,
            'bukti' => $submission->payment?->bukti_path,
        };

        abort_unless($path !== null && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, "{$submission->no_bukti}-{$jenis}.".pathinfo($path, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Menyimpan unggahan, menjalankan aksi, lalu membuang file itu lagi jika aksinya gagal.
     *
     * @param  Closure(array<string, mixed>, ?string, ?string): mixed  $action
     */
    private function send(ClaimRequest $request, Group $group, string $success, Closure $action): RedirectResponse
    {
        $page = redirect()->route('kelompok.show', $group->token);
        $nota = $request->file('nota')?->store('nota', 'local');
        $poster = $request->file('poster')?->store('poster', 'local');
        $saved = false;

        try {
            // store() mengembalikan false jika disk gagal menulis.
            if ($nota === false || $poster === false) {
                return $page->withInput()->with('error', 'Foto gagal disimpan. Silakan kirim lagi.');
            }

            $action($request->claimData(), $nota, $poster);
            $saved = true;
        } catch (ActionNotAllowed $e) {
            return $page->withInput()->with('error', $e->getMessage());
        } finally {
            if (! $saved) {
                Storage::disk('local')->delete(array_values(array_filter([$nota, $poster])));
            }
        }

        return $page->with('success', $success);
    }
}
