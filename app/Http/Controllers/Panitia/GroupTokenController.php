<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;

class GroupTokenController extends Controller
{
    /** Tautan lama langsung tidak berlaku. */
    public function update(Group $group): RedirectResponse
    {
        $group->update(['token' => Group::newToken()]);

        return back()->with('success', "Tautan {$group->fullName()} diganti. Kirim tautan barunya ke kelompok.");
    }
}
