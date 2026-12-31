<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\UpdateSettings;
use App\Enums\PaymentMethodOption;
use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('panitia.pengaturan', [
            'setting' => Setting::current(),
            'hasApprovals' => UpdateSettings::hasApprovals(),
            'changes' => ActivityLog::query()->with('user')->where('aksi', 'update_settings')->latest('id')->limit(5)->get(),
            'methods' => PaymentMethodOption::cases(),
        ]);
    }

    public function update(SettingRequest $request, UpdateSettings $action): RedirectResponse
    {
        $action->handle($request->user(), $request->safe()->except('alasan_plafon'), $request->validated('alasan_plafon'));

        return redirect()->route('panitia.pengaturan.edit')->with('success', 'Pengaturan disimpan.');
    }
}
