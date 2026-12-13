<x-guest-layout>
    <h1 class="text-[24px] font-bold leading-tight tracking-tight text-slate-900 sm:text-[28px]">Reset your password</h1>
    <p class="mt-1 text-sm text-slate-500">Enter your email and we will send a link to choose a new password.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-800">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="h-11 w-full rounded-lg border border-[#E4E7EC] bg-white px-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <button type="submit" class="h-[46px] w-full rounded-lg bg-emerald-600 text-base font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
            Email reset link
        </button>
    </form>

    <p class="mt-4 text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Back to sign in</a>
    </p>
</x-guest-layout>
