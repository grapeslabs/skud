<?php

namespace GrapesLabs\PinvideoSkud\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkudController extends Model
{
    use HasFactory;

    protected $table = 'grapeslabs_skud_controllers';

    protected $fillable = [
        'serial_number',
        'type',
        'ip',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function findIdBySerialNumber(string $serialNumber): ?int
    {
        return static::where('serial_number', $serialNumber)->value('id');
    }

    public static function getBySerialNumber(string $serialNumber): ?SkudController
    {
        return static::where('serial_number', $serialNumber)->first();
    }

    public static function getSerialById(int $id): ?string
    {
        return static::where('id', $id)->value('serial_number');
    }
}