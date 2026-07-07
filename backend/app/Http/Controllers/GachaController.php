<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\GachaEvent;
use App\Models\GachaItem;
use App\Models\GachaLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GachaController extends Controller
{
    const GACHA_COST = 10;

    public function activeEvents()
    {
        $events = GachaEvent::where('is_active', true)
            ->with('items:id,gacha_event_id,name,rarity,drop_rate')
            ->get();

        return response()->json($events);
    }

    public function pull(Request $request, $eventId)
    {
        $userId = $request->user()->id;

        try {
            $result = DB::transaction(function () use ($userId, $eventId) {
                // Lock user row supaya request bersamaan tidak balapan
                $user = User::where('id', $userId)->lockForUpdate()->first();

                if ($user->coins < self::GACHA_COST) {
                    throw new \Exception('INSUFFICIENT_COINS');
                }

                $event = GachaEvent::where('id', $eventId)
                    ->where('is_active', true)
                    ->with('items')
                    ->lockForUpdate()
                    ->first();

                if (!$event || $event->items->isEmpty()) {
                    throw new \Exception('EVENT_NOT_FOUND');
                }

                // Validasi total drop rate = 100 (safety check)
                $totalRate = $event->items->sum('drop_rate');
                if (abs($totalRate - 100) > 0.01) {
                    throw new \Exception('INVALID_DROP_RATE_CONFIG');
                }

                // Weighted random selection
                $selectedItem = $this->weightedRandomPick($event->items);

                // Kurangi koin
                $user->decrement('coins', self::GACHA_COST);

                // Catat log
                $log = GachaLog::create([
                    'user_id' => $userId,
                    'gacha_event_id' => $event->id,
                    'gacha_item_id' => $selectedItem->id,
                ]);

                return [
                    'item' => $selectedItem,
                    'remaining_coins' => $user->coins,
                    'log_id' => $log->id,
                ];
            });

            return response()->json([
                'message' => 'Gacha pull success',
                'data' => $result,
            ]);

        } catch (\Exception $e) {
            $message = match ($e->getMessage()) {
                'INSUFFICIENT_COINS' => 'Koin tidak cukup untuk melakukan gacha.',
                'EVENT_NOT_FOUND' => 'Event tidak ditemukan atau tidak aktif.',
                'INVALID_DROP_RATE_CONFIG' => 'Konfigurasi drop rate event tidak valid.',
                default => 'Terjadi kesalahan saat memproses gacha.',
            };
            return response()->json(['message' => $message], 422);
        }
    }

    /**
     * Weighted random sampling berdasarkan cumulative drop rate.
     */
    private function weightedRandomPick($items)
    {
        // random float 0-100, presisi 2 desimal
        $random = mt_rand(0, 10000) / 100;

        $cumulative = 0;
        foreach ($items as $item) {
            $cumulative += $item->drop_rate;
            if ($random <= $cumulative) {
                return $item;
            }
        }

        // fallback safety (floating point edge case)
        return $items->last();
    }

    public function history(Request $request)
    {
        $logs = GachaLog::where('user_id', $request->user()->id)
            ->with(['item', 'event'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return response()->json($logs);
    }
}
