<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\UpdateSettings;
use App\Enums\PaymentMethodOption;
use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('panitia.pengaturan', [
            'setting' => Setting::current(),
            'hasApprovals' => UpdateSettings::hasApprovals(),
            'hasCashActivity' => UpdateSettings::hasCashActivity(),
            'changes' => [
                'Perubahan maksimal diganti' => $this->changes('update_settings'),
                'Perubahan kas awal' => $this->changes('update_opening_cash'),
            ],
            'methods' => PaymentMethodOption::cases(),
        ]);
    }

    public function update(SettingRequest $request, UpdateSettings $action): RedirectResponse
    {
        $action->handle(
            $request->user(),
            $request->safe()->except(['alasan_plafon', 'alasan_kas_awal']),
            $request->validated('alasan_plafon'),
            $request->validated('alasan_kas_awal'),
        );

        return redirect()->route('panitia.pengaturan.edit')->with('success', 'Pengaturan disimpan.');
    }

    /** @return Collection<int, ActivityLog> */
    private function changes(string $action): Collection
    {
        return ActivityLog::query()->with('user')->where('aksi', $action)->latest('id')->limit(5)->get();
    }
}
