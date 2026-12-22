<button type="button" class="absolute right-0 top-0 flex h-full w-11 items-center justify-center text-slate-400 hover:text-navy-800" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'">
    <svg x-show="!show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
    <svg x-show="show" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 3l18 18M10.5 10.7A3 3 0 0 0 14 14.2M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-4.1 4.8M6.1 6.1C3.5 7.8 2 12 2 12a18.4 18.4 0 0 0 6.2 6.4"/></svg>
</button>
