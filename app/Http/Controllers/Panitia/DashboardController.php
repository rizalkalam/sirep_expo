<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Group;
use App\Models\Submission;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('panitia.dasbor', [
            'statuses' => SubmissionStatus::cases(),
            'counts' => Submission::query()->toBase()->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status'),
            'openDisputes' => Dispute::query()->whereNull('dijawab_pada')->count(),
            'notSubmitted' => Group::query()->doesntHave('submission')->count(),
        ]);
    }
}
