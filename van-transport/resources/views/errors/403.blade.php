@extends('layouts.app')

@section('title', 'Access Denied - PUP Lopez Van Transport')

@section('content')
<div class="max-w-md mx-auto my-12 text-center">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs">
        <div class="w-16 h-16 bg-slate-100 text-slate-700 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4 font-black">
            403
        </div>
        <h1 class="text-xl font-bold text-slate-900 mb-1">Access Restricted</h1>
        <p class="text-xs text-slate-500 mb-6 leading-relaxed">
            You do not have permission to access this resource or administrative area.
        </p>

        <a
            href="{{ route('home') }}"
            class="inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition shadow-xs"
        >
            Return to Homepage
        </a>
    </div>
</div>
@endsection
