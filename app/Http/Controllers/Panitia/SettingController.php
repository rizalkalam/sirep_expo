<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\UpdateSettings;
use App\Enums\PaymentMethodOption;
use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('panitia.pengaturan', [
            'setting' => Setting::current(),
            'isPlafonLocked' => UpdateSettings::isPlafonLocked(),
            'methods' => PaymentMethodOption::cases(),
        ]);
    }

    public function update(SettingRequest $request, UpdateSettings $action): RedirectResponse
    {
        $action->handle($request->user(), $request->validated());

        return redirect()->route('panitia.pengaturan.edit')->with('success', 'Pengaturan disimpan.');
    }
}
