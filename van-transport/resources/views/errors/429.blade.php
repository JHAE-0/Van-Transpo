@extends('layouts.app')

@section('title', 'Too Many Requests - PUP Lopez Van Transport')

@section('content')
<div class="max-w-md mx-auto my-12 text-center">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs">
        <div class="w-16 h-16 bg-amber-100 text-amber-700 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4 font-black">
            429
        </div>
        <h1 class="text-xl font-bold text-slate-900 mb-1">Too Many Requests</h1>
        <p class="text-xs text-slate-500 mb-6 leading-relaxed">
            To prevent spam and protect reservation availability, requests are rate-limited to 5 per minute. Please wait a moment before trying again.
        </p>

        <a
            href="{{ route('home') }}"
            class="inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-xs hover:bg-amber-600 transition shadow-xs"
        >
            Return to Homepage
        </a>
    </div>
</div>
@endsection
