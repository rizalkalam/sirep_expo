<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\UpdateSettings;
use App\Enums\PaymentMethodOption;
use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\ActivityLog;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $semester = Semester::current();

        return view('panitia.pengaturan', [
            'semester' => $semester,
            'hasApprovals' => UpdateSettings::hasApprovals($semester),
            'hasCashActivity' => UpdateSettings::hasCashActivity($semester),
            'changes' => [
                'Perubahan maksimal diganti' => $this->changes($semester, 'update_settings'),
                'Perubahan kas awal' => $this->changes($semester, 'update_opening_cash'),
            ],
            'methods' => PaymentMethodOption::cases(),
        ]);
    }

    public function update(SettingRequest $request, UpdateSettings $action): RedirectResponse
    {
        $action->handle(
            $request->user(),
            $request->safe()->except(['semester', 'alasan_plafon', 'alasan_kas_awal']),
            $request->validated('alasan_plafon'),
            $request->validated('alasan_kas_awal'),
            $request->filled('semester') ? $request->integer('semester') : null,
        );

        return redirect()->route('panitia.pengaturan.edit')->with('success', 'Pengaturan disimpan.');
    }

    /** @return Collection<int, ActivityLog> */
    private function changes(Semester $semester, string $action): Collection
    {
        // Pengaturan hanya bisa diubah selama semesternya aktif, jadi waktunya cukup sebagai penanda.
        return ActivityLog::query()->with('user')->where('aksi', $action)->where('created_at', '>=', $semester->created_at)->latest('id')->limit(5)->get();
    }
}
