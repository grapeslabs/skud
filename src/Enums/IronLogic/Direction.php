<?php

namespace GrapesLabs\PinvideoSkud\Enums\IronLogic;

enum Direction: int
{
    case ENTRY = 0;
    case EXIT = 1;

    public function label(): string
    {
        return match($this) {
            self::ENTRY => 'Вход',
            self::EXIT  => 'Выход',
        };
    }
}
