<?php

namespace GrapesLabs\PinvideoSkud\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkudCommand extends Model
{
    use HasFactory;

    protected $table = 'grapeslabs_skud_commands';

    protected $fillable = [
        'controller_id',
        'message',
        'execute_at',
    ];

    protected $casts = [
        'execute_at' => 'datetime',
    ];
}