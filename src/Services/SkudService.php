<?php

namespace GrapesLabs\PinvideoSkud\Services;

use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Models\SkudEvent;
use GrapesLabs\PinvideoSkud\ControllerFactory;
use GrapesLabs\PinvideoSkud\Keys\RfidKey;
use GrapesLabs\PinvideoSkud\Keys\FaceIdKey;

class SkudService
{
    /*
     * Поиск или запись нового контроллера
     */
    public function findOrCreateController(string $serialNumber, string $type, ?string $ip = null): SkudController
    {
        return SkudController::firstOrCreate(
            ['serial_number' => $serialNumber],
            ['type' => strtolower($type), 'ip' => $ip]
        );
    }

    /*
     * Запись ключа в контроллер
     */
    public function writeKeyToController(SkudController $controller, $key): bool
    {
        $skudController = ControllerFactory::create($controller);
        return $skudController->writeKeys([$key]);
    }

    /*
     * Удаление ключа из контроллера
     */
    public function clearKeyFromController(SkudController $controller, $key): bool
    {
        $skudController = ControllerFactory::create($controller);

        return $skudController->clearKeys([$key]);
    }

    /*
     * Сохранение события
     */
    public function storeEvent(array $eventData): SkudEvent
    {
        return SkudEvent::create($eventData);
    }

    /*
     * Получение событий контроллера
     */
    public function getControllerEvents(SkudController $controller, array $filters = [])
    {
        $query = $controller->events();

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['start_date'])) {
            $query->where('datetime', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('datetime', '<=', $filters['end_date']);
        }

        return $query->orderBy('datetime', 'desc')->get();
    }

    
}