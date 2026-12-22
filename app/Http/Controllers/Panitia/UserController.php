<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Akun tidak bisa dihapus, hanya dinonaktifkan, supaya riwayat tetap utuh. */
class UserController extends Controller
{
    public function index(): View
    {
        return view('panitia.akun.index', ['users' => User::query()->orderBy('name')->paginate(25)]);
    }

    public function create(): View
    {
        return view('panitia.akun.form', ['user' => new User, 'roles' => UserRole::cases()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->attributesToSave());

        return redirect()->route('panitia.akun.index')->with('success', "Akun {$user->name} dibuat.");
    }

    public function edit(User $user): View
    {
        return view('panitia.akun.form', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->attributesToSave());

        // Tanpa ini, mengganti kata sandi sendiri membuat sesi yang sedang dipakai ikut keluar.
        if ($user->is($request->user())) {
            Auth::setUser($user);
        }

        return redirect()->route('panitia.akun.index')->with('success', "Akun {$user->name} disimpan.");
    }
}
