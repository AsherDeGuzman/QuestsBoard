<x-guest-layout title="Sign In">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <a href="{{ route('landing') }}" class="mb-6 flex items-center gap-3">
            <img src="{{ asset('images/questboard-logo.png') }}?v=2" alt="QuestBoard Logo"
                 class="h-11 w-11 rounded-xl object-cover ring-1 ring-amber-400/35 shadow-lg shadow-blue-500/25">
            <span class="text-xl font-bold text-white">QuestBoard</span>
        </a>

        <div class="qb-card w-full max-w-md p-6 sm:p-8">
            <h1 class="text-xl font-bold text-white">Welcome back</h1>
            <p class="mt-1 text-sm text-slate-400">Sign in to continue tracking your tasks and progression.</p>

            <div class="mt-5">
                <x-flash />
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ showPw: false }">
                @csrf

                <div>
                    <label for="email" class="qb-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="qb-input" placeholder="alex@questboard.test">
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="qb-label">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-blue-400 hover:text-blue-300">Forgot password?</a>
                    </div>
                    <div class="relative">
                        <input id="password" name="password" :type="showPw ? 'text' : 'password'" required autocomplete="current-password" class="qb-input pr-16" placeholder="••••••••">
                        <button type="button" @click="showPw = !showPw"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-400 hover:text-slate-200"
                                x-text="showPw ? 'Hide' : 'Show'"></button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-blue-600 focus:ring-blue-500">
                    <span>Keep me signed in</span>
                </label>

                <button type="submit" class="qb-btn-primary w-full py-2.5">Sign In</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">
                New to QuestBoard?
                <a href="{{ route('register') }}" class="font-semibold text-blue-400 hover:text-blue-300">Create an account</a>
            </p>
        </div>
    </div>
</x-guest-layout>
