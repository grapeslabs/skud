<?php

namespace GrapesLabs\PinvideoSkud\Enums\IronLogic;

enum Mode: int
{
    case NORMAL = 0;
    case BLOCK = 1;
    case FREE_PASSAGE = 2;
    case WAITING = 3;

    public function label(): string
    {
        return match ($this) {
            self::NORMAL => 'Норма',
            self::BLOCK => 'Блокировка',
            self::FREE_PASSAGE => 'Свободный проход',
            self::WAITING => 'Ожидание свободного прохода',
        };
    }
}
