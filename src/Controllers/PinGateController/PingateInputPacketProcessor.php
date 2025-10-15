<?php

namespace GrapesLabs\PinvideoSkud\Controllers\PinGateController;

use GrapesLabs\PinvideoSkud\Models\Event;
use GrapesLabs\PinvideoSkud\Models\SkudCommand;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Services\SkudService;
use GrapesLabs\PinvideoSkud\Controllers\PinGateController\PingateOutputPacketProcessor;

class PingateInputPacketProcessor
{

    /**
     * Обрабатывает входящее сообщение от PinGate терминала
     */
    public static function processPacket(SkudController $controller, array $packet): array
    {
        $responseMessages = [];

        foreach ($packet["messages"] as $message) {
            $response = self::processMessage($controller, $message);
            if ($response) {
                $responseMessages[] = $response;
            }
        }

        return PingateOutputPacketProcessor::get_header($responseMessages);
    }

    protected static function processMessage(SkudController $controller, array $message): ?array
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
        return PingateOutputPacketProcessor::set_active($controller_id, 1);
    }

    protected static function handlePingMessage(int $controller_id): array
    {
        return PingateOutputPacketProcessor::send_command($controller_id);
    }

    protected static function handleEventsMessage(int $controller_id, array $message): array
    {
        return PingateOutputPacketProcessor::read_events($controller_id, $message["id"], $message["events"]);
    }
}