<?php

namespace GrapesLabs\PinvideoSkud\Controllers;

use GrapesLabs\PinvideoSkud\Contracts\SkudControllerInterface;
use GrapesLabs\PinvideoSkud\Controllers\PinGateController\PingateOutputPacketProcessor;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Keys\RfidKey;
use GrapesLabs\PinvideoSkud\Keys\FaceIdKey;
use GrapesLabs\PinvideoSkud\Keys\CarPlateKey;

class PinGateController implements SkudControllerInterface
{

    public function __construct(
        private SkudController $controllerModel
    ) {}


    public function writeKeys(array $keys): bool
    {
        $cars = [];

        foreach ($keys as $key) {
            if ($key instanceof CarPlateKey) {
                // обработка автомобильных номеров
                $cars[] = [
                    'car' => $key,
                    ];
            }
        }

        if (empty($cars)) {
            return false;
        }

        // Получаем ID терминала
        $term_id = $this->controllerModel->id;

        $result = PingateOutputPacketProcessor::add_cars($term_id, $cars);
        return !empty($result);
    }


    public function clearKeys(array $keys): bool
    {
        $cars = [];

        foreach ($keys as $key) {
            if ($key instanceof CarPlateKey) {
                $cars[] = ['car' => $key];
            }
            else {
                $cars[] = ['car' => $key];
            }
        }

        if (empty($cars)) {
            return false;
        }

        $term_id = $this->controllerModel->id;
        $result = PingateOutputPacketProcessor::del_cars($term_id, $cars);
        return !empty($result);
    }


    public function getSerialNumber(): string
    {
        return $this->controllerModel->serial_number;
    }

    public function getType(): string
    {
        return $this->controllerModel->type;
    }

    /*
     * заглушка, так как решение о доступе принимается на терминале
     */
    public function checkAccess($key): bool
    {
        return true;
    }


    /**
     * Получение base64 изображения
     */
    private function getImageBase64(string $photoPath): string
    {
        if (file_exists($photoPath)) {
            $imageData = file_get_contents($photoPath);
            return base64_encode($imageData);
        }
        // если файл не найден, пустая строка
        return '';
    }

    /**
     * Удаление всех авто
     */
    public function clearAllCars(): bool
    {
        $term_id = $this->controllerModel->id;
        $result = PingateOutputPacketProcessor::clear_cars($term_id);
        return !empty($result);
    }

}