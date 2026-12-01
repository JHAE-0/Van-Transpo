@extends('layouts.app')

@section('title', 'Page Not Found - PUP Lopez Van Transport')

@section('content')
<div class="max-w-md mx-auto my-12 text-center">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs">
        <div class="w-16 h-16 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4 font-black">
            404
        </div>
        <h1 class="text-xl font-bold text-slate-900 mb-1">Route or Stop Not Found</h1>
        <p class="text-xs text-slate-500 mb-6 leading-relaxed">
            The stop, departure schedule, or page you are trying to visit does not exist or may have been updated.
        </p>

        <div class="space-y-2">
            <a
                href="{{ route('home') }}"
                class="w-full inline-flex justify-center items-center px-4 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-xs hover:bg-amber-600 transition shadow-xs"
            >
                Return to Lopez Van Map
            </a>
            @auth
                @if (! auth()->user()->isAdmin())
                    <a
                        href="{{ route('reservations.my') }}"
                        class="w-full inline-flex justify-center items-center px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-xs hover:bg-slate-50 transition"
                    >
                        My Reservations
                    </a>
                @endif
            @endauth
        </div>
    </div>
</div>
@endsection
