<?php

namespace GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter;

use GrapesLabs\PinvideoSkud\Models\SkudCommand;
use GrapesLabs\PinvideoSkud\Models\SkudController;


class InputPacketProcessor
{
    /**
     * Возвращает значение поля sn из входящего запроса
     * @param array $packet
     * @return string
     */
    public static function getSN(array $packet): string
    {
        return $packet["sn"];
    }

    /**
     * Проверка структуры входящего сообщения
     */
    public static function validatePacketStructure(array $packet): bool
    {
        $requiredKeys = ["type", "sn", "messages"];
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $packet)) {
                return false;
            }
        }
        if (!is_array($packet["messages"])) {
            return false;
        }
        return true;
    }

    /**
     * Обрабатывает входящее сообщение от контроллера
     *
     * @param array $packet Входное сообщение данных
     * @return array Результат обработки в формате ['sn' => [answers]]
     * где [anwers] = ['id' => [json-ответ для отправки контроллеру]]
     */
     public static function processPacket(SkudController $controller, array $packet): array
    {
        $answer = [];
        foreach ($packet["messages"] as $message) {
            $tmp = self::processMessage($controller, $message);
            if (!empty($tmp)) {
                $answer += $tmp;
            }
        }
        return OutputPacketProcessor::get_header($answer);
    }

    protected static function processMessage(SkudController $controller, array $message)
    {
        if (isset($message["success"])) {
            if ($message["success"] == 1) {
                SkudCommand::destroy($message["id"]);
            }
            return [];
        }

        $controller_id = $controller->id;

        switch ($message["operation"]) {
            case "power_on":
                return self::handlePowerOnMessage($controller_id);
            case "check_access":
                return self::handleCheckAccessMessage($controller_id, $message);
            case "ping":
                return self::handlePingMessage($controller_id);
            case "events":
                return self::handleEventsMessage($controller_id, $message);
            default:
                return [];
        }
    }

    protected static function handlePowerOnMessage(int $controller_id): array
    {
        return OutputPacketProcessor::set_active($controller_id, 1, 0);
    }

    protected static function handlePingMessage(int $controller_id)
    {
        return OutputPacketProcessor::send_command($controller_id);
    }

    protected static function handleCheckAccessMessage(int $controller_id, array $message): array
    {
        return OutputPacketProcessor::check_access($controller_id, $message);
    }

    protected static function handleEventsMessage(int $controller_id, array $message): array
    {
        return OutputPacketProcessor::read_events($controller_id, $message["id"], $message["events"]);
    }
}
