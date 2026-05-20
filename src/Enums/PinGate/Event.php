<?php

namespace GrapesLabs\PinvideoSkud\Enums\PinGate;

enum Event: int
{
    case ACCESS_GRANTED = 1;
    case ACCESS_DENIED = 2;
    case VEHICLE_ENTRY = 4;
    case VEHICLE_EXIT = 8;
    case FREE_PASSAGE = 10;
    case SYSTEM_ERROR = 32;

    public function label(): string
    {
        return match ($this) {
            self::ACCESS_GRANTED => 'Доступ разрешен',
            self::ACCESS_DENIED => 'Доступ запрещен',
            self::VEHICLE_ENTRY => 'Въезд автомобиля',
            self::VEHICLE_EXIT => 'Выезд автомобиля',
            self::FREE_PASSAGE => 'Свободный проезд',
            self::SYSTEM_ERROR => 'Системная ошибка',
        };
    }
}