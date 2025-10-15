<?php

namespace GrapesLabs\PinvideoSkud\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use GrapesLabs\PinvideoSkud\Models\SkudController;

class SkudEvent extends Model
{
    use HasFactory;

    protected $table = 'grapeslabs_skud_events';

    protected $fillable = [
        'datetime',
        'event_id',
        'controller_id',
        'type',
        'event',
    ];

    protected $casts = [
        'datetime' => 'datetime',
        'event' => 'array',
    ];

    public function controller(): BelongsTo
    {
        return $this->belongsTo(SkudController::class);
    }
}