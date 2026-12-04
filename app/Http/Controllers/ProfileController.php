<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\XpTransaction;
use App\Services\LevelService;
use App\Services\StreakService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly LevelService $levelService,
        private readonly StreakService $streakService,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $timezones = DateTimeZone::listIdentifiers();
        $levelProgress = $this->levelService->progressForXp((int) $user->total_xp);
        $streak = $this->streakService->summaryForUser($user);
        $xpHistory = XpTransaction::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->paginate(10);

        return view('profile.edit', compact('user', 'timezones', 'levelProgress', 'streak', 'xpHistory'));
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($request->boolean('remove_avatar') && $user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->avatar_path = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }

        $user->fill([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => strtolower($data['email']),
            'timezone' => $data['timezone'],
            'leaderboard_opt_out' => $request->boolean('leaderboard_opt_out'),
        ]);
        $user->save();

        return redirect()->route('profile.edit')->with('status', 'Profile settings updated.');
    }

    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()->route('profile.edit')->with('status', 'Password updated successfully.');
    }
}
