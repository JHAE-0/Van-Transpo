<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Stop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TerminalController extends Controller
{
    public function setup(Request $request): View|RedirectResponse
    {
        if ($request->user()->terminal_id !== null) {
            return redirect()->route('operator.dashboard');
        }

        return view('operator.terminal.setup', [
            'terminals' => Stop::orderBy('name')->get(),
        ]);
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        $operator = $request->user();

        if ($operator->terminal_id !== null) {
            return redirect()->route('operator.dashboard');
        }

        $validated = $request->validate([
            'terminal_mode' => ['required', 'in:existing,new'],
            'terminal_id' => ['nullable', 'required_if:terminal_mode,existing', 'integer', 'exists:stops,id'],
            'terminal_name' => ['nullable', 'required_if:terminal_mode,new', 'string', 'max:255', 'unique:stops,name'],
            'terminal_description' => ['nullable', 'string', 'max:1000'],
            'terminal_latitude' => ['nullable', 'required_if:terminal_mode,new', 'numeric', 'between:-90,90'],
            'terminal_longitude' => ['nullable', 'required_if:terminal_mode,new', 'numeric', 'between:-180,180'],
        ]);

        $terminal = DB::transaction(function () use ($operator, $validated) {
            if ($validated['terminal_mode'] === 'new') {
                $terminal = Stop::create([
                    'name' => trim($validated['terminal_name']),
                    'description' => $validated['terminal_description'] ?? null,
                    'latitude' => $validated['terminal_latitude'],
                    'longitude' => $validated['terminal_longitude'],
                ]);
            } else {
                $terminal = Stop::findOrFail($validated['terminal_id']);
            }

            $operator->assignTerminal($terminal->id);

            return $terminal;
        });

        return redirect()->route('operator.dashboard')
            ->with('success', "You are now handling terminal '{$terminal->name}'.");
    }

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
