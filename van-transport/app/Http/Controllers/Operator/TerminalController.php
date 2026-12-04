<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TerminalController extends Controller
{
    public function edit(Request $request): View
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        return view('operator.terminal.edit', [
            'terminal' => $terminal,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:stops,name,'.$terminal->id],
            'description' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $terminal->update($validated);

        return redirect()->route('operator.terminal.edit')
            ->with('success', "Terminal '{$terminal->name}' updated successfully.");
    }
}
