<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GachaEvent extends Model
{
    protected $fillable = ['name', 'is_active', 'start_date', 'end_date'];

    public function items()
    {
        return $this->hasMany(GachaItem::class);
    }
}
