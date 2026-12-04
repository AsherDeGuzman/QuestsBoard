<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        $timezones = DateTimeZone::listIdentifiers();

        return view('auth.register', compact('timezones'));
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'timezone' => $data['timezone'] ?: 'UTC',
            'leaderboard_opt_out' => false,
        ]);

        // Public registration ALWAYS enforces normal user role & clean starting balance.
        $user->role = UserRole::User;
        $user->is_active = true;
        $user->total_xp = 0;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', 'Welcome to QuestBoard! Create your first task to start earning XP.');
    }
}
