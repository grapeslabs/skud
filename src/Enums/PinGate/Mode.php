<?php

namespace GrapesLabs\PinvideoSkud\Enums\PinGate;

enum Mode: int
{
    case CONTROL = 0;
    case FORBIDDEN = 1;
    case ALLOWED = 2;
    case OPENED = 3;

    public function label(): string
    {
        return match ($this) {
            self::CONTROL => 'Контроль',
            self::FORBIDDEN => 'Запрещён',
            self::ALLOWED => 'Разрешён',
            self::OPENED => 'Открыт',
        };
    }
}
