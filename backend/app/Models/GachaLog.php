<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GachaLog extends Model
{
    protected $fillable = ['user_id', 'gacha_event_id', 'gacha_item_id'];

    public function item()
    {
        // return $this->belongsTo(GachaItem::class);
        return $this->belongsTo(GachaItem::class, 'gacha_item_id');    
    }

    public function event()
    {
        return $this->belongsTo(GachaEvent::class, 'gacha_event_id');
    }
}