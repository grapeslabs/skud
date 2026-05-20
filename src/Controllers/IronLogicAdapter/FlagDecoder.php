<?php

namespace GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter;

use GrapesLabs\PinvideoSkud\Enums\IronLogic\Event;
use GrapesLabs\PinvideoSkud\Enums\IronLogic\Mode;

class FlagDecoder
{
    public static function decodeFlags(int $eventCode, int $flag): array
    {
        $hexFlag = str_pad(dechex($flag), 4, '0', STR_PAD_LEFT);
        $byte1 = hexdec(substr($hexFlag, 0, 2));
        $byte2 = hexdec(substr($hexFlag, 2, 2));

        return match ($eventCode) {
            Event::SENSOR_1->value,
            Event::SENSOR_2->value => [
                'type' => 'Сработал датчик',
                'state' => $flag,
            ],
            Event::POWER_EVENT->value => [
                'type' => 'Управление питанием',
                'state' => ($flag & 1) ? 'Появилось' : 'Пропало',
            ],
            Event::FIRE_ALARM->value => self::decodeFireFlags($byte1, $byte2),
            Event::SECURITY_ALARM->value => self::decodeSecurityFlags($byte1, $byte2),
            Event::MODE_CHANGE->value => self::decodeModeFlags($byte1, $byte2),
            Event::POWER_MANAGEMENT->value => [
                'type' => 'Управление питанием',
                'state' => ($byte1 & 0x01) ? 'Включено' : 'Выключено',
                'source' => self::getPowerSource($byte2),
            ],
            Event::HOTEL_MODE_CHANGE->value,
            Event::HOTEL_CARD->value => [
                'type' => 'Hotel',
                'state' => $flag,
            ],
            Event::KEY_IDENTIFICATION->value,
            Event::KEY_IDENTIFICATION_7BYTE->value => [
                'type' => 'Номер ключа',
                'state' => $flag,
            ],
            default => [
                'type' => 'Общие флаги',
                'value' => $flag,
                'hex' => '0x' . $hexFlag,
            ],
        };
    }

    protected static function decodeFireFlags(int $byte1, int $byte2): array
    {
        return [
            'type' => 'Пожарная тревога',
            'state' => [
                'fire_mode' => ($byte1 & 0x01) ? 'Активен' : 'Не активен',
                'by_FIRE_enter' => ($byte1 & 0x02) ? 'Да' : 'Нет',
                'by_temp' => ($byte1 & 0x04) ? 'Да' : 'Нет',
                'by_command' => ($byte1 & 0x08) ? 'Да' : 'Нет',
            ],
            'source' => self::getFireCause($byte2),
        ];
    }

    protected static function decodeSecurityFlags(int $byte1, int $byte2): array
    {
        return [
            'type' => 'Охранная тревога',
            'state' => [
                'sec_mode' => ($byte1 & 0x01) ? 'Активен' : 'Не активен',
                'alarm' => ($byte1 & 0x02) ? 'Активна' : 'Не активна',
                'by_ALARM_enter' => ($byte1 & 0x04) ? 'Да' : 'Нет',
                'by_tamper' => ($byte1 & 0x08) ? 'Да' : 'Нет',
                'by_door_check' => ($byte1 & 0x10) ? 'Да' : 'Нет',
                'net_alarm' => ($byte1 & 0x20) ? 'Да' : 'Нет',
            ],
            'source' => self::getSecurityCause($byte2),
        ];
    }

    protected static function decodeModeFlags(int $byte1, int $byte2): array
    {
        $mode = Mode::tryFrom($byte1 & 0x03);
        return [
            'type' => 'Режим работы',
            'state' => $mode ? $mode->label() : 'Неизвестный режим',
            'activation' => [
                'by_timezone' => ($byte1 & 0x04) ? 'Да' : 'Нет',
                'by_net_cmd' => ($byte1 & 0x08) ? 'Да' : 'Нет',
                'by_card' => ($byte1 & 0x10) ? 'Да' : 'Нет',
                'by_out_signal' => ($byte1 & 0x20) ? 'Да' : 'Нет',
            ],
            'source' => self::getModeChangeCause($byte2),
        ];
    }

    protected static function getFireCause(int $byte): string
    {
        return match ($byte) {
            0x00 => 'Выключено по сети',
            0x01 => 'Включено по сети',
            0x02 => 'Выключено по входу FIRE',
            0x03 => 'Включено по входу FIRE',
            0x04 => 'Выключено по датчику температуры',
            0x05 => 'Включено по датчику температуры',
            default => 'Неизвестная причина',
        };
    }

    protected static function getSecurityCause(int $byte): string
    {
        return match ($byte) {
            0x00 => 'Выключено по сетевой тревоге',
            0x01 => 'Включено по сетевой тревоге',
            0x02 => 'Выключено по входу ALARM',
            0x03 => 'Включено по входу ALARM',
            0x04 => 'Выключено по тамперу',
            0x05 => 'Включено по тамперу',
            0x06 => 'Выключено по датчику двери',
            0x07 => 'Включено по датчику двери',
            default => 'Неизвестная причина',
        };
    }

    protected static function getModeChangeCause(int $byte): string
    {
        if ($byte >= 0x01 && $byte <= 0x04) {
            return 'Установка командой по сети (режим ' . $byte . ')';
        }
        if ($byte >= 0x81 && $byte <= 0x84) {
            return 'Отказано оператору по сети (режим ' . ($byte - 0x80) . ')';
        }

        return match ($byte) {
            0x05 => 'Началась временная зона',
            0x06 => 'Окончилась временная зона',
            0x08 => 'Установка картой',
            0x88 => 'Отказано изменению картой',
            0x09 => 'Установка внешним сигналом',
            default => 'Неизвестная причина',
        };
    }

    protected static function getPowerSource(int $byte): string
    {
        return match ($byte) {
            0x00 => 'Выключено по сети',
            0x01 => 'Включено по сети',
            0x02 => 'Выключено по входу',
            0x03 => 'Включено по входу',
            default => 'Неизвестный источник',
        };
    }
}
