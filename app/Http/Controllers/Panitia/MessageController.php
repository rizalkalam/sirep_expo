<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Submission;
use App\Support\Message;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function __invoke(): View
    {
        return view('panitia.pesan', [
            'announcement' => Message::announcement(Setting::current()),
            'approvedCount' => Submission::query()->where('status', SubmissionStatus::Disetujui)->count(),
            'paidCount' => Submission::query()->whereIn('status', [SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer])->count(),
        ]);
    }
}
