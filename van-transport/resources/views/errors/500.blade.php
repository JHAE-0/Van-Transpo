@extends('layouts.app')

@section('title', 'System Error - PUP Lopez Van Transport')

@section('content')
<div class="max-w-md mx-auto my-12 text-center">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs">
        <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4 font-black">
            500
        </div>
        <h1 class="text-xl font-bold text-slate-900 mb-1">Temporary System Error</h1>
        <p class="text-xs text-slate-500 mb-6 leading-relaxed">
            We encountered an unexpected error processing your request. Please try refreshing or return to the map.
        </p>

        <a
            href="{{ route('home') }}"
            class="inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-xs hover:bg-amber-600 transition shadow-xs"
        >
            Return to Lopez Van Map
        </a>
    </div>
</div>
@endsection
