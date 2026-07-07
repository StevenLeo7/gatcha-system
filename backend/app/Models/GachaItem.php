<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GachaItem extends Model
{
    protected $fillable = ['gacha_event_id', 'name', 'rarity', 'drop_rate'];

    public function event()
    {
        return $this->belongsTo(GachaEvent::class, 'gacha_event_id');
    }
}