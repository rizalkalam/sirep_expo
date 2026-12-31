<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\AnswerDispute;
use App\Exceptions\ActionNotAllowed;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DisputeController extends Controller
{
    public function index(Request $request): View
    {
        $isAnswered = $request->string('status')->value() === 'dijawab';

        return view('panitia.sanggahan', [
            'isAnswered' => $isAnswered,
            'openCount' => Dispute::query()->whereNull('dijawab_pada')->count(),
            'answeredCount' => Dispute::query()->whereNotNull('dijawab_pada')->count(),
            // Yang paling lama menunggu tampil lebih dulu.
            'disputes' => Dispute::query()
                ->with('submission.group')
                ->when($isAnswered, fn ($query) => $query->whereNotNull('dijawab_pada')->latest('dijawab_pada'), fn ($query) => $query->whereNull('dijawab_pada')->oldest('id'))
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function answer(Request $request, Submission $submission, Dispute $dispute, AnswerDispute $action): RedirectResponse
    {
        $page = redirect()->route('panitia.pengajuan.show', $submission);
        $reply = $request->validate(['balasan' => ['required', 'string', 'max:2000']])['balasan'];

        try {
            $action->handle($dispute, $request->user(), $reply);
        } catch (ActionNotAllowed $exception) {
            return $page->withInput()->with('error', $exception->getMessage());
        }

        return $page->with('success', 'Balasan terkirim. Kelompok melihatnya di tautan mereka.');
    }
}
