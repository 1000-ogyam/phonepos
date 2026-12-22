<x-guest-layout>
    <h1 class="text-[24px] font-bold leading-tight tracking-tight text-slate-900 sm:text-[28px]">Sign in to your account</h1>
    <p class="mt-1 text-sm text-slate-500">Welcome back. Enter your details to continue.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login.store') }}" class="mt-5 space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-800">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com" class="h-11 w-full rounded-lg border border-[#E4E7EC] bg-white px-3 text-base text-slate-900 shadow-none placeholder:text-slate-400 focus:border-navy-700 focus:ring-navy-700">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-800">Password</label>
            <div class="relative" x-data="{ show: false }">
                <input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password" placeholder="Enter your password" class="h-11 w-full rounded-lg border border-[#E4E7EC] bg-white px-3 pr-12 text-base text-slate-900 shadow-none placeholder:text-slate-400 focus:border-navy-700 focus:ring-navy-700">
                <x-password-eye />
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between text-sm">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2 text-slate-600">
                <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-navy-800 focus:ring-navy-700" checked>
                <span>Keep me signed in</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="font-semibold text-navy-800 hover:text-navy-800">Forgot password?</a>
            @endif
        </div>

        <button type="submit" class="h-[46px] w-full rounded-lg bg-navy-800 text-base font-semibold text-white hover:bg-navy-900 focus:outline-none focus:ring-2 focus:ring-navy-700 focus:ring-offset-2">
            Sign in
        </button>
    </form>

    <p class="mt-4 text-xs leading-5 text-slate-500">Demo owner: owner@zentopos.test / password</p>
</x-guest-layout>
