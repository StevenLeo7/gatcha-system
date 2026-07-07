<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GachaEvent;
use App\Models\GachaLog;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function index()
    {
        return response()->json(GachaEvent::with('items')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string',
            'items.*.rarity' => 'required|in:legendary,rare,common',
            'items.*.drop_rate' => 'required|numeric|min:0|max:100',
        ]);

        $totalRate = collect($request->items)->sum('drop_rate');
        if (abs($totalRate - 100) > 0.01) {
            return response()->json(['message' => 'Total drop rate harus 100%'], 422);
        }

        $event = GachaEvent::create($request->only('name', 'is_active', 'start_date', 'end_date'));

        foreach ($request->items as $item) {
            $event->items()->create($item);
        }

        return response()->json($event->load('items'), 201);
    }

    public function show(GachaEvent $event)
    {
        return response()->json($event->load('items'));
    }

    public function update(Request $request, GachaEvent $event)
    {
        $event->update($request->only('name', 'is_active', 'start_date', 'end_date'));
        return response()->json($event->load('items'));
    }

    public function destroy(GachaEvent $event)
    {
        $event->delete();
        return response()->json(['message' => 'Event deleted']);
    }

    public function addItem(Request $request, GachaEvent $event)
    {
        $request->validate([
            'name' => 'required|string',
            'rarity' => 'required|in:legendary,rare,common',
            'drop_rate' => 'required|numeric|min:0|max:100',
        ]);

        $newTotal = $event->items->sum('drop_rate') + $request->drop_rate;
        if ($newTotal > 100.01) {
            return response()->json(['message' => 'Total drop rate akan melebihi 100%'], 422);
        }

        $item = $event->items()->create($request->all());
        return response()->json($item, 201);
    }

    public function allLogs(Request $request)
    {
        $logs = GachaLog::with(['user:id,name,email', 'item', 'event'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($logs);
    }
}
