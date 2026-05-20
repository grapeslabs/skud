<?php

namespace GrapesLabs\PinvideoSkud\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use GrapesLabs\PinvideoSkud\Models\SkudEvent;

class SkudController extends Model
{
    use HasFactory;

    protected $table = 'grapeslabs_skud_controllers';

    protected $fillable = [
        'serial_number',
        'type',
        'ip',
        'data',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'data' => 'json'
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

    public function events(): HasMany
    {
        return $this->hasMany(SkudEvent::class, 'controller_id');
    }

    public function checkAccess(string $card): bool
    {
        Log::info('SkudController::checkAccess', [
            'controller_id' => $this->id,
            'card' => $card,
        ]);
        return true;
    }
}