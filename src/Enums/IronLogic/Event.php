<?php

namespace GrapesLabs\PinvideoSkud\Enums\IronLogic;

enum Event: int
{
    case BUTTON_OPEN_INSIDE = 0;
    case KEY_NOT_FOUND = 2;
    case KEY_FOUND_DOOR_OPEN = 4;
    case KEY_FOUND_ACCESS_DENIED = 6;
    case OPENED_BY_OPERATOR = 8;
    case DOOR_LOCKED = 10;
    case DOOR_BREAK_IN = 12;
    case DOOR_LEFT_OPEN = 14;
    case PASSAGE = 16;
    case SENSOR_1 = 18;
    case SENSOR_2 = 19;
    case CONTROLLER_REBOOT = 20;
    case POWER_EVENT = 21;
    case BUTTON_BLOCKED = 22;
    case ANTIPASSBACK_VIOLATION = 26;
    case LOCK_ON_TRIGGER = 28;
    case LOCK_OFF_TRIGGER = 30;
    case DOOR_OPENED = 32;
    case DOOR_CLOSED = 34;
    case POWER_MANAGEMENT = 36;
    case MODE_CHANGE = 37;
    case FIRE_ALARM = 38;
    case SECURITY_ALARM = 39;
    case PASSAGE_TIMEOUT = 40;
    case AIRLOCK_ENTRY = 48;
    case AIRLOCK_ENTRY_BLOCKED = 50;
    case AIRLOCK_ENTRY_ALLOWED = 52;
    case PASSAGE_BLOCKED_ANTIPASSBACK = 54;
    case HOTEL_MODE_CHANGE = 64;
    case HOTEL_CARD = 65;
    case KEY_IDENTIFICATION = 85;
    case KEY_IDENTIFICATION_7BYTE = 86;

    // Коды без направления (вход/выход)
    private const NO_DIRECTION = [18, 19, 20, 21, 36, 37, 38, 39, 64, 65, 85, 86];

    public static function fromCode(int $code): ?self
    {
        $base = in_array($code, self::NO_DIRECTION) ? $code : ($code - $code % 2);
        return self::tryFrom($base);
    }

    public function hasDirection(): bool
    {
        return !in_array($this->value, self::NO_DIRECTION);
    }

    public function label(): string
    {
        return match ($this) {
            self::BUTTON_OPEN_INSIDE => 'Открытие кнопкой изнутри',
            self::KEY_NOT_FOUND => 'Ключ не найден в банке ключей',
            self::KEY_FOUND_DOOR_OPEN => 'Ключ найден, дверь открыта',
            self::KEY_FOUND_ACCESS_DENIED => 'Ключ найден, доступ не разрешен',
            self::OPENED_BY_OPERATOR => 'Открыто оператором по сети',
            self::DOOR_LOCKED => 'Дверь заблокирована',
            self::DOOR_BREAK_IN => 'Взлом двери',
            self::DOOR_LEFT_OPEN => 'Дверь оставлена открытой',
            self::PASSAGE => 'Проход состоялся',
            self::SENSOR_1 => 'Срабатывание датчика 1',
            self::SENSOR_2 => 'Срабатывание датчика 2',
            self::CONTROLLER_REBOOT => 'Перезагрузка контроллера',
            self::POWER_EVENT => 'Событие питания',
            self::BUTTON_BLOCKED => 'Заблокирована кнопка открывания',
            self::ANTIPASSBACK_VIOLATION => 'Нарушение антипассбэка',
            self::LOCK_ON_TRIGGER => 'Замок включен (режим Триггер)',
            self::LOCK_OFF_TRIGGER => 'Замок выключен (режим Триггер)',
            self::DOOR_OPENED => 'Дверь открыта',
            self::DOOR_CLOSED => 'Дверь закрыта',
            self::POWER_MANAGEMENT => 'Управление питанием',
            self::MODE_CHANGE => 'Смена режима работы',
            self::FIRE_ALARM => 'Пожарная тревога',
            self::SECURITY_ALARM => 'Охранная тревога',
            self::PASSAGE_TIMEOUT => 'Таймаут прохода',
            self::AIRLOCK_ENTRY => 'Совершен вход в шлюз',
            self::AIRLOCK_ENTRY_BLOCKED => 'Заблокирован вход в шлюз (занят)',
            self::AIRLOCK_ENTRY_ALLOWED => 'Разрешен вход в шлюз',
            self::PASSAGE_BLOCKED_ANTIPASSBACK => 'Заблокирован проход (Антипассбек)',
            self::HOTEL_MODE_CHANGE => 'Hotel (Изменение режима работы)',
            self::HOTEL_CARD => 'Hotel (Отработка карт)',
            self::KEY_IDENTIFICATION => 'Идентификация ключа',
            self::KEY_IDENTIFICATION_7BYTE => 'Идентификация 7-байтного ключа',
        };
    }
}
