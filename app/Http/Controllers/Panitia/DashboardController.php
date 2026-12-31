<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Setting;
use App\Support\Recap;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('panitia.dasbor', [
            'recap' => Recap::of(Setting::current()),
            'openDisputes' => Dispute::query()->whereNull('dijawab_pada')->count(),
        ]);
    }
}
