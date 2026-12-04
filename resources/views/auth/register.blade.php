<x-guest-layout title="Create Account">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <a href="{{ route('landing') }}" class="mb-6 flex items-center gap-3">
            <img src="{{ asset('images/questboard-logo.png') }}" alt="QuestBoard Logo"
                 class="h-11 w-11 rounded-xl object-cover ring-1 ring-blue-400/40 shadow-lg shadow-blue-500/25">
            <span class="text-xl font-bold text-white">QuestBoard</span>
        </a>

        <div class="qb-card w-full max-w-md p-6 sm:p-8">
            <h1 class="text-xl font-bold text-white">Start your journey</h1>
            <p class="mt-1 text-sm text-slate-400">Create a free personal QuestBoard account.</p>

            <div class="mt-5">
                <x-flash />
            </div>

            <form method="POST" action="{{ route('register') }}" class="space-y-4"
                  x-data="{
                      showPw: false,
                      tz: '{{ old('timezone', '') }}',
                      init() {
                          if (!this.tz) {
                              try {
                                  this.tz = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
                              } catch (e) {
                                  this.tz = 'UTC';
                              }
                          }
                      }
                  }">
                @csrf

                <div>
                    <label for="name" class="qb-label">Display Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus class="qb-input" placeholder="Alex Rivera">
                </div>

                <div>
                    <label for="username" class="qb-label">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required class="qb-input" placeholder="alex_rivera">
                    <p class="mt-1 text-xs text-slate-500">Letters, numbers, dashes, and underscores only.</p>
                </div>

                <div>
                    <label for="email" class="qb-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="qb-input" placeholder="you@example.com">
                </div>

                <div>
                    <label for="timezone" class="qb-label">Timezone</label>
                    <select id="timezone" name="timezone" x-model="tz" class="qb-input">
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}">{{ $timezone }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Used for accurate daily streaks and quest resets.</p>
                </div>

                <div>
                    <label for="password" class="qb-label">Password</label>
                    <div class="relative">
                        <input id="password" name="password" :type="showPw ? 'text' : 'password'" required autocomplete="new-password" class="qb-input pr-16" placeholder="At least 8 characters">
                        <button type="button" @click="showPw = !showPw"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-400 hover:text-slate-200"
                                x-text="showPw ? 'Hide' : 'Show'"></button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="qb-label">Confirm Password</label>
                    <input id="password_confirmation" name="password_confirmation" :type="showPw ? 'text' : 'password'" required autocomplete="new-password" class="qb-input">
                </div>

                <button type="submit" class="qb-btn-primary w-full py-2.5">Create Account</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-blue-400 hover:text-blue-300">Sign in</a>
            </p>
        </div>
    </div>
</x-guest-layout>
