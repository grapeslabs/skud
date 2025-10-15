<?php

namespace GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter;


class FlagDecoder
{
    public static function decodeFlags(int $eventCode, int $flag): array
    {
        $hexFlag = str_pad(dechex($flag), 4, '0', STR_PAD_LEFT);
        $byte1 = hexdec(substr($hexFlag, 0, 2));
        $byte2 = hexdec(substr($hexFlag, 2, 2));

        switch ($eventCode) {
            case 18:
            case 19:
                return [
                    'type' => 'Сработал датчик',
                    'state' => $flag,
                ];
            case 21: // питание
                return [
                    'type' => 'Управление питанием',
                    'state' => ($flag & 1) ? 'Появилось' : 'Пропало',
                ];
            case 38: // Пожарные события
                return self::decodeFireFlags($byte1, $byte2);
            case 39: // Охранные события
                return self::decodeSecurityFlags($byte1, $byte2);
            case 37: // Режимы работы
                return self::decodeModeFlags($byte1, $byte2);
            case 36: // Управление питанием
                return [
                    'type' => 'Управление питанием',
                    'state' => ($byte1 & 0x01) ? 'Включено' : 'Выключено',
                    'source' => self::getPowerSource($byte2)
                ];
            case 64:
            case 65:
                return [
                    'type' => 'Hotel',
                    'state' => $flag,
                ];
            case 85:
            case 86:
                return [
                    'type' => 'Номер ключа',
                    'state' => $flag,
                ];
            default:
                return [
                    'type' => 'Общие флаги',
                    'value' => $flag,
                    'hex' => '0x' . $hexFlag
                ];
        }
    }

    protected static function decodeFireFlags(int $byte1, int $byte2): array
    {
        return [
            'type' => 'Пожарная тревога',
            'state' => [
                'fire_mode' => ($byte1 & 0x01) ? 'Активен' : 'Не активен',
                'by_FIRE_enter' => ($byte1 & 0x02) ? 'Да' : 'Нет',
                'by_temp' => ($byte1 & 0x04) ? 'Да' : 'Нет',
                'by_command' => ($byte1 & 0x08) ? 'Да' : 'Нет'
            ],
            'source' => self::getFireCause($byte2)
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
                'net_alarm' => ($byte1 & 0x20) ? 'Да' : 'Нет'
            ],
            'source' => self::getSecurityCause($byte2)
        ];
    }

    protected static function decodeModeFlags(int $byte1, int $byte2): array
    {
        return [
            'type' => 'Режим работы',
            'state' => self::getModeName($byte1 & 0x03),
            'activation' => [
                'by_timezone' => ($byte1 & 0x04) ? 'Да' : 'Нет',
                'by_net_cmd' => ($byte1 & 0x08) ? 'Да' : 'Нет',
                'by_card' => ($byte1 & 0x10) ? 'Да' : 'Нет',
                'by_out_signal' => ($byte1 & 0x20) ? 'Да' : 'Нет'
            ],
            'source' => self::getModeChangeCause($byte2)
        ];
    }

    protected static function getFireCause(int $byte): string
    {
        return match($byte) {
            0x00 => 'Выключено по сети',
            0x01 => 'Включено по сети',
            0x02 => 'Выключено по входу FIRE',
            0x03 => 'Включено по входу FIRE',
            0x04 => 'Выключено по датчику температуры',
            0x05 => 'Включено по датчику температуры',
            default => 'Неизвестная причина'
        };
    }

    protected static function getSecurityCause(int $byte): string
    {
        return match($byte) {
            0x00 => 'Выключено по сетевой тревоге',
            0x01 => 'Включено по сетевой тревоге',
            0x02 => 'Выключено по входу ALARM',
            0x03 => 'Включено по входу ALARM',
            0x04 => 'Выключено по тамперу',
            0x05 => 'Включено по тамперу',
            0x06 => 'Выключено по датчику двери',
            0x07 => 'Включено по датчику двери',
            default => 'Неизвестная причина'
        };
    }

    protected static function getModeName(int $mode): string
    {
        return match($mode) {
            0 => 'Норма',
            1 => 'Блокировка',
            2 => 'Свободный проход',
            3 => 'Ожидание свободного прохода',
            default => 'Неизвестный режим'
        };
    }

    protected static function getModeChangeCause(int $byte): string
    {
        if ($byte >= 0x01 && $byte <= 0x04) {
            return 'Установка командой по сети (режим ' . ($byte) . ')';
        }
        if ($byte >= 0x81 && $byte <= 0x84) {
            return 'Отказано оператору по сети (режим ' . ($byte - 0x80) . ')';
        }

        return match($byte) {
            0x05 => 'Началась временная зона',
            0x06 => 'Окончилась временная зона',
            0x08 => 'Установка картой',
            0x88 => 'Отказано изменению картой',
            0x09 => 'Установка внешним сигналом',
            default => 'Неизвестная причина'
        };
    }

    protected static function getPowerSource(int $byte): string
    {
        return match($byte) {
            0x00 => 'Выключено по сети',
            0x01 => 'Включено по сети',
            0x02 => 'Выключено по входу',
            0x03 => 'Включено по входу',
            default => 'Неизвестный источник'
        };
    }
}
