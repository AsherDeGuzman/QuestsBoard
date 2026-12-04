<x-guest-layout title="Reset Password">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <div class="qb-card w-full max-w-md p-6 sm:p-8">
            <h1 class="text-xl font-bold text-white">Forgot your password?</h1>
            <p class="mt-1 text-sm text-slate-400">Enter your email address and we will send you a password reset link.</p>

            <div class="mt-5">
                <x-flash />
            </div>

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="qb-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="qb-input">
                </div>
                <button type="submit" class="qb-btn-primary w-full py-2.5">Send Reset Link</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">
                <a href="{{ route('login') }}" class="font-medium text-blue-400 hover:text-blue-300">Back to sign in</a>
            </p>
        </div>
    </div>
</x-guest-layout>
