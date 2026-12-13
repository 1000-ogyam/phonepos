<x-guest-layout>
    <h1 class="text-[24px] font-bold leading-tight tracking-tight text-slate-900 sm:text-[28px]">Sign in to your account</h1>
    <p class="mt-1 text-sm text-slate-500">Welcome back. Enter your details to continue.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login.store') }}" class="mt-5 space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-800">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com" class="h-11 w-full rounded-lg border border-[#E4E7EC] bg-white px-3 text-base text-slate-900 shadow-none placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-800">Password</label>
            <div class="relative" x-data="{ show: false }">
                <input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password" placeholder="Enter your password" class="h-11 w-full rounded-lg border border-[#E4E7EC] bg-white px-3 pr-12 text-base text-slate-900 shadow-none placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500">
                <button type="button" class="absolute right-0 top-0 flex h-11 w-11 items-center justify-center text-slate-400 hover:text-emerald-600" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'">
                    <svg x-show="!show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="show" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 3l18 18M10.5 10.7A3 3 0 0 0 14 14.2M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-4.1 4.8M6.1 6.1C3.5 7.8 2 12 2 12a18.4 18.4 0 0 0 6.2 6.4"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between text-sm">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2 text-slate-600">
                <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" checked>
                <span>Keep me signed in</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Forgot password?</a>
            @endif
        </div>

        <button type="submit" class="h-[46px] w-full rounded-lg bg-emerald-600 text-base font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
            Sign in
        </button>
    </form>

    <p class="mt-4 text-xs leading-5 text-slate-500">Demo owner: owner@zentopos.test / password</p>
</x-guest-layout>
