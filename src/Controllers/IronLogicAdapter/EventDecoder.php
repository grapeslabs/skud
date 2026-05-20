<?php

namespace GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter;

use GrapesLabs\PinvideoSkud\Enums\IronLogic\Direction;
use GrapesLabs\PinvideoSkud\Enums\IronLogic\Event;

class EventDecoder
{
    /**
     * Определяет направление (вход/выход)
     */
    public static function getDirection(int $code): ?string
    {
        $event = Event::fromCode($code);
        if (!$event || !$event->hasDirection()) {
            return null;
        }
        return $code % 2 === 0 ? Direction::ENTRY->label() : Direction::EXIT->label();
    }

    /**
     * Возвращает описание события по коду
     */
    public static function getEventType(int $code): string
    {
        $event = Event::fromCode($code);
        return $event ? $event->label() : 'Неизвестное событие';
    }
}
