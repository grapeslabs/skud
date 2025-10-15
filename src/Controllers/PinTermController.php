<?php

namespace GrapesLabs\PinvideoSkud\Controllers;

use GrapesLabs\PinvideoSkud\Contracts\SkudControllerInterface;
use GrapesLabs\PinvideoSkud\Controllers\PinTermAdapter\OutputPacketProcessor;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Keys\RfidKey;
use GrapesLabs\PinvideoSkud\Keys\FaceIdKey;

class PinTermController implements SkudControllerInterface
{

    public function __construct(
        private SkudController $controllerModel
    ) {}


    public function writeKeys(array $keys): bool
    {
        $persons = [];

        foreach ($keys as $key) {
            if ($key instanceof RfidKey) {
                // Для RFID генерируем GUID через код карты, без фото
                $persons[] = [
                    'person' => $this->generateGuidFromCode($key->code),
                    'images' => []
                ];
            } elseif ($key instanceof FaceIdKey) {
                $images = [];

                // Обрабатываем массив images
                foreach ($key->images as $image) {
                    $images[] = [
                        'id' => $image['id'],
                        'content' => $image['content'] ?? '',
                    ];
                }

                $persons[] = [
                    'person' => $key->uid,
                    'name' => $key->name,
                    'images' => $images
                ];
            }
        }

        if (empty($persons)) {
            return false;
        }

        // Получаем ID терминала
        $term_id = $this->controllerModel->id;

        $result = OutputPacketProcessor::add_persons($term_id, $persons);
        return !empty($result);
    }


    public function clearKeys(array $keys): bool
    {
        $persons = [];

        foreach ($keys as $key) {
            if ($key instanceof RfidKey) {
                $persons[] = ['person' => $this->generateGuidFromCode($key->code)];
            } elseif ($key instanceof FaceIdKey) {
                $persons[] = ['person' => $key->uid];
            }
        }

        if (empty($persons)) {
            return false;
        }

        $term_id = $this->controllerModel->id;
        $result = OutputPacketProcessor::del_persons($term_id, $persons);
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
     * Генерация GUID из кода RFID карты
     */
    private function generateGuidFromCode(string $code): string
    {
        $hash = md5('RFID_' . $code);
        return sprintf(
            '%8s-%4s-%4s-%4s-%12s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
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
     * Удаление всех ключей
     */
    public function clearAllPersons(): bool
    {
        $term_id = $this->controllerModel->id;
        $result = OutputPacketProcessor::clear_persons($term_id);
        return !empty($result);
    }

}
