@php
    $currentUser = auth()->user();
    $firstName = $currentUser->firstName();
@endphp

<div class="relative" data-user-menu>
    <button
        type="button"
        data-user-menu-toggle
        aria-expanded="false"
        aria-haspopup="true"
        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-800 text-xs font-semibold transition cursor-pointer"
    >
        <span class="w-5 h-5 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0" aria-hidden="true">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
        </span>
        <span class="max-w-[7.5rem] truncate">{{ $firstName }}</span>
        <svg class="w-3.5 h-3.5 text-slate-500 transition-transform" data-user-menu-chevron fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div
        data-user-menu-panel
        role="menu"
        class="hidden absolute right-0 mt-2 w-48 rounded-xl bg-white border border-slate-200 shadow-lg py-1.5 z-50"
    >
        @if ($currentUser->isStudent())
            <a
                href="{{ route('profile.edit') }}"
                role="menuitem"
                class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-700 transition"
            >
                <span>Edit Profile</span>
            </a>
            <div class="my-1 border-t border-slate-100"></div>
        @endif

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button
                type="submit"
                role="menuitem"
                class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer"
            >
                <span>Log Out</span>
            </button>
        </form>
    </div>
</div>
