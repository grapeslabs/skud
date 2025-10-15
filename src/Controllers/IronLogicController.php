<?php

namespace GrapesLabs\PinvideoSkud\Controllers;

use GrapesLabs\PinvideoSkud\Contracts\SkudControllerInterface;
use GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter\OutputPacketProcessor;
use GrapesLabs\PinvideoSkud\Keys\FaceIdKey;
use GrapesLabs\PinvideoSkud\Keys\RfidKey;
use GrapesLabs\PinvideoSkud\Models\SkudController;

class IronLogicController implements SkudControllerInterface
{
    public function __construct(
        private SkudController $controllerModel
    ) {}

    public function writeKeys(array $keys): bool
    {
        $keyData = [];

        foreach ($keys as $key) {
            if ($key instanceof RfidKey) {
                $keyData[] = [
                    'card' => $key->code,
                    'flags' => 0,
                    'tz' => 255,
                ];
            } elseif ($key instanceof FaceIdKey) {
                // Для FaceId предполагается, что код ключей уже преобразован
                $keyData[] = [
                    'card' => $key->uid,
                    'flags' => 0,
                    'tz' => 255,
                ];
            }
        }

        if (empty($keyData)) {
            return false;
        }


        $result = OutputPacketProcessor::add_card(
            $this->controllerModel->id,
            $keyData[0]['card'],
            $keyData[0]['flags'],
            $keyData[0]['tz']
        );

        return !empty($result);
    }

    public function clearKeys(array $keys): bool
    {
        foreach ($keys as $key) {
            if ($key instanceof RfidKey) {
                OutputPacketProcessor::del_card(
                    $this->controllerModel->id,
                    $key->code
                );
            } elseif ($key instanceof FaceIdKey) {
                OutputPacketProcessor::del_card(
                    $this->controllerModel->id,
                    bin2hex($key->uid)
                );
            }
        }
        return true;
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
     * функция проверки возможности прохода по карте для контроллеров Ironlogic в режиме ONLINE
     * необходимо переопределитть в случае появления таблицы с ключами
     */
    public function checkAccess($key): bool
    {
        return true;
    }
}