<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['code','name','capacity','status'];

    public static function choices(?int $existing = null): array
    {
        return static::where('status','available')->orWhere('id',$existing)->orderBy('code')->get()
            ->mapWithKeys(fn ($room) => [$room->id => "$room->code · $room->name"])->all();
    }
}
