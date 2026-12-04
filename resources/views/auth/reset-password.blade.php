<x-guest-layout title="Set New Password">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <div class="qb-card w-full max-w-md p-6 sm:p-8">
            <h1 class="text-xl font-bold text-white">Choose a new password</h1>

            <div class="mt-5">
                <x-flash />
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="qb-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="qb-input">
                </div>

                <div>
                    <label for="password" class="qb-label">New Password</label>
                    <input id="password" name="password" type="password" required class="qb-input">
                </div>

                <div>
                    <label for="password_confirmation" class="qb-label">Confirm Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="qb-input">
                </div>

                <button type="submit" class="qb-btn-primary w-full py-2.5">Update Password</button>
            </form>
        </div>
    </div>
</x-guest-layout>
