<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Submission;
use App\Support\Message;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function __invoke(): View
    {
        $semester = Semester::current();

        return view('panitia.pesan', [
            'announcement' => Message::announcement($semester),
            'approvedCount' => Submission::query()->inSemester($semester)->where('status', SubmissionStatus::Disetujui)->count(),
            'paidCount' => Submission::query()->inSemester($semester)->whereIn('status', [SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer])->count(),
        ]);
    }
}
