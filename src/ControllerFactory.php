<?php

namespace GrapesLabs\PinvideoSkud;

use GrapesLabs\PinvideoSkud\Contracts\SkudControllerInterface;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use InvalidArgumentException;
use GrapesLabs\PinvideoSkud\Controllers\PinTermController;
use GrapesLabs\PinvideoSkud\Controllers\IronLogicController;

class ControllerFactory
{
    public static function create(SkudController $controllerModel): SkudControllerInterface
    {
        $controllerTypes = config('pinvideo-skud.controller_types', []);
        $type = $controllerModel->type ?: config('pinvideo-skud.default_controller_type');

        if (!isset($controllerTypes[$type])) {
            throw new InvalidArgumentException("Тип контроллера не поддерживается: {$type}");
        }

        $driverClass = $controllerTypes[$type]['driver'];

        return new $driverClass($controllerModel);
    }
}