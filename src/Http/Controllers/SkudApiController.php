<?php

namespace GrapesLabs\PinvideoSkud\Http\Controllers;

use GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter\InputPacketProcessor;
use GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter\OutputPacketProcessor as IronLogicOutputPacketProcessor;
use GrapesLabs\PinvideoSkud\Controllers\PinTermAdapter\InputPacketProcessor as PinTermInputPacketProcessor;
use GrapesLabs\PinvideoSkud\Controllers\PinGateController\PingateInputPacketProcessor;
use GrapesLabs\PinvideoSkud\Controllers\PinGateController\PingateOutputPacketProcessor;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Services\SkudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SkudApiController
{
    public function __construct(
        private SkudService $skudService
    ) {}

    /**
     * Обработка входящих сообщений от контроллеров
     */
    public function handleControllerMessage(Request $request): JsonResponse
    {
        $data = $request->json()->all();

        if (!isset($data['sn']) || !isset($data['type'])) {
            return response()->json(['error' => 'Invalid message format'], 400);
        }

        $controller = $this->skudService->findOrCreateController(
            $data['sn'],
            $data['type'],
            $request->ip()
        );

        $response = $this->processControllerMessageByType($controller, $data);
        $response['controller_id'] = $controller->id;
        return response()->json($response);
    }

    /**
     * Обработка сообщений в зависимости от типа контроллера
     */
    private function processControllerMessageByType(SkudController $controller, $data): array
    {
        $normalizedType = strtolower($controller->type);

        return match($normalizedType) {
            'ironlogic', 'z5rweb' => $this->processIronLogicMessage($controller, $data),
            'pinterm' => $this->processPintermMessage($controller, $data),
            'pingate' => $this->processPingateMessage($controller, $data),
            default => ['error' => 'WebController: Unsupported controller type: ' . $data['type']]
        };
    }

    private function processIronLogicMessage($controller, array $data): array
    {
        return InputPacketProcessor::processPacket($controller, $data);
    }

    private function processPintermMessage($controller, array $data): array
    {
        return PinTermInputPacketProcessor::processPacket($controller, $data);
    }

    private function processPingateMessage($controller, array $data): array
    {
        return PingateInputPacketProcessor::processPacket($controller, $data);
    }

    /**
     * Записать ключ в контроллер
     */
    public function writeKey(Request $request): JsonResponse
    {
        // Поддерживаем оба типа запросов: JSON и FormData
        if ($request->isJson()) {
            return $this->writeKeyJson($request);
        } else {
            return $this->writeKeyFormData($request);
        }
    }

    /**
     * Обработка JSON запроса
     */
    private function writeKeyJson(Request $request): JsonResponse
    {
        $request->validate([
            'controller_id' => 'required|exists:grapeslabs_skud_controllers,id',
        ]);

        $controller = SkudController::find($request->controller_id);
        $data = $request->all();

        \Log::info('Writing key to controller (JSON)', [
            'controller_id' => $controller->id,
            'controller_type' => $controller->type,
            'data' => $data
        ]);

        // В зависимости от типа контроллера обрабатываем данные
        $result = $this->processKeyWriteByControllerType($controller, $data);

        return response()->json([
            'success' => !empty($result),
            'result' => $result,
        ]);
    }

    /**
     * Обработка ключа в зависимости от типа контроллера
     */
    private function processKeyWriteByControllerType(SkudController $controller, array $data): array
    {
        $controllerType = strtolower($controller->type);

        return match($controllerType) {
            'pingate' => $this->processPingateKeyWrite($controller, $data),
            'pinterm' => $this->processPintermKeyWrite($controller, $data),
            'ironlogic', 'z5rweb' => $this->processIronLogicKeyWrite($controller, $data),
            default => ['error' => 'Unsupported controller type: ' . $controller->type]
        };
    }

    /**
     * Обработка записи ключа для Pingate
     */
    private function processPingateKeyWrite(SkudController $controller, array $data): array
    {
        // Для Pingate ключи - это автомобильные номера
        if (!isset($data['cars']) || !is_array($data['cars'])) {
            return ['error' => 'For Pingate controller, "cars" array is required'];
        }

        // Используем существующий метод add_cars
        return PingateOutputPacketProcessor::add_cars($controller->id, $data['cars']);
    }

    /**
     * Обработка записи ключа для PinTerm
     */
    private function processPintermKeyWrite(SkudController $controller, array $data): array
    {
        // Для PinTerm ключи могут быть RFID или лица
        if (isset($data['rfid_cards']) && is_array($data['rfid_cards'])) {
            return $this->processPintermRfidWrite($controller, $data['rfid_cards']);
        } elseif (isset($data['faces']) && is_array($data['faces'])) {
            return $this->processPintermFaceWrite($controller, $data['faces']);
        } else {
            return ['error' => 'For PinTerm controller, "rfid_cards" or "faces" array is required'];
        }
    }

    /**
     * Обработка записи ключа для IronLogic
     */
    private function processIronLogicKeyWrite(SkudController $controller, array $data): array
    {
        // Для IronLogic ключи могут быть разными
        if (isset($data['access_cards']) && is_array($data['access_cards'])) {
            return $this->processIronLogicAccessCards($controller, $data['access_cards']);
        } elseif (isset($data['keys']) && is_array($data['keys'])) {
            return $this->processIronLogicKeys($controller, $data['keys']);
        } else {
            return ['error' => 'For IronLogic controller, "access_cards" or "keys" array is required'];
        }
    }

    /**
     * Стереть ключ из контроллера
     */
    public function clearKey(Request $request): JsonResponse
    {
        $request->validate([
            'controller_id' => 'required|exists:grapeslabs_skud_controllers,id',
        ]);

        $controller = SkudController::find($request->controller_id);
        $data = $request->all();

        \Log::info('Clearing key from controller', [
            'controller_id' => $controller->id,
            'controller_type' => $controller->type,
            'data' => $data
        ]);

        // В зависимости от типа контроллера обрабатываем данные
        $result = $this->processKeyClearByControllerType($controller, $data);

        return response()->json([
            'success' => !empty($result),
            'result' => $result,
        ]);
    }

    /**
     * Обработка удаления ключа в зависимости от типа контроллера
     */
    private function processKeyClearByControllerType(SkudController $controller, array $data): array
    {
        $controllerType = strtolower($controller->type);

        return match($controllerType) {
            'pingate' => $this->processPingateKeyClear($controller, $data),
            'pinterm' => $this->processPintermKeyClear($controller, $data),
            'ironlogic', 'z5rweb' => $this->processIronLogicKeyClear($controller, $data),
            default => ['error' => 'Unsupported controller type: ' . $controller->type]
        };
    }

    /**
     * Обработка удаления ключа для Pingate
     */
    private function processPingateKeyClear(SkudController $controller, array $data): array
    {
        // Если передан массив cars - удаляем конкретные номера
        if (isset($data['cars']) && is_array($data['cars'])) {
            return PingateOutputPacketProcessor::del_cars($controller->id, $data['cars']);
        }
        // Если не переданы конкретные cars - очищаем все
        else {
            return PingateOutputPacketProcessor::clear_cars($controller->id);
        }
    }

    /**
     * Обработка удаления ключа для PinTerm
     */
    private function processPintermKeyClear(SkudController $controller, array $data): array
    {
        if (isset($data['rfid_cards']) && is_array($data['rfid_cards'])) {
            return $this->processPintermRfidClear($controller, $data['rfid_cards']);
        } elseif (isset($data['faces']) && is_array($data['faces'])) {
            return $this->processPintermFaceClear($controller, $data['faces']);
        } else {
            // Если не указано что удалять - возвращаем ошибку
            return ['error' => 'For PinTerm controller, specify "rfid_cards" or "faces" to clear'];
        }
    }

    /**
     * Обработка удаления ключа для IronLogic
     */
    private function processIronLogicKeyClear(SkudController $controller, array $data): array
    {
        if (isset($data['access_cards']) && is_array($data['access_cards'])) {
            return $this->processIronLogicAccessCardsClear($controller, $data['access_cards']);
        } elseif (isset($data['keys']) && is_array($data['keys'])) {
            return $this->processIronLogicKeysClear($controller, $data['keys']);
        } else {
            return ['error' => 'For IronLogic controller, specify "access_cards" or "keys" to clear'];
        }
    }

    private function writeKeyFormData(Request $request): JsonResponse
    {
        $request->validate([
            'controller_id' => 'required|exists:grapeslabs_skud_controllers,id',
        ]);

        $controller = SkudController::find($request->controller_id);
        $data = $request->all();

        \Log::info('Writing key to controller (FormData)', [
            'controller_id' => $controller->id,
            'controller_type' => $controller->type,
            'data' => $data,
        ]);

        $result = $this->processKeyWriteByControllerType($controller, $data);

        return response()->json([
            'success' => !empty($result),
            'result' => $result,
        ]);
    }

    private function processIronLogicAccessCards(SkudController $controller, array $cards): array
    {
        $results = [];
        foreach ($cards as $card) {
            $results[] = IronLogicOutputPacketProcessor::add_card(
                $controller->id,
                $card['card'],
                $card['flags'] ?? 0,
                $card['tz'] ?? 255,
            );
        }
        return $results;
    }

    private function processIronLogicKeys(SkudController $controller, array $keys): array
    {
        $results = [];
        foreach ($keys as $key) {
            $card = is_array($key) ? $key['card'] : $key;
            $flags = is_array($key) ? ($key['flags'] ?? 0) : 0;
            $tz = is_array($key) ? ($key['tz'] ?? 255) : 255;
            $results[] = IronLogicOutputPacketProcessor::add_card($controller->id, $card, $flags, $tz);
        }
        return $results;
    }

    private function processIronLogicAccessCardsClear(SkudController $controller, array $cards): array
    {
        $results = [];
        foreach ($cards as $card) {
            $cardNumber = is_array($card) ? $card['card'] : $card;
            $results[] = IronLogicOutputPacketProcessor::del_card($controller->id, $cardNumber);
        }
        return $results;
    }

    private function processIronLogicKeysClear(SkudController $controller, array $keys): array
    {
        $results = [];
        foreach ($keys as $key) {
            $cardNumber = is_array($key) ? $key['card'] : $key;
            $results[] = IronLogicOutputPacketProcessor::del_card($controller->id, $cardNumber);
        }
        return $results;
    }

    public function getControllers(Request $request): JsonResponse
    {
        $query = SkudController::query();

        if ($sn = $request->query('sn')) {
            $query->where('serial_number', $sn);
        }

        return response()->json($query->get(['id', 'serial_number', 'type', 'ip']));
    }

    public function getControllerEvents(Request $request, string $controllerId): JsonResponse
    {
        $controller = SkudController::find($controllerId);

        if (!$controller) {
            return response()->json(['error' => 'Controller not found'], 404);
        }

        $filters = $request->only(['type', 'start_date', 'end_date']);
        $events = $this->skudService->getControllerEvents($controller, $filters);

        return response()->json($events);
    }

    private function processPintermRfidWrite(SkudController $controller, array $rfidCards): array
    {
        // Реализация записи RFID для PinTerm
        \Log::info('Writing RFID cards to PinTerm', [
            'controller_id' => $controller->id,
            'rfid_count' => count($rfidCards)
        ]);

        return [
            'operation' => 'write_rfid',
            'count' => count($rfidCards),
            'cards' => $rfidCards
        ];
    }

    private function processPintermFaceWrite(SkudController $controller, array $faces): array
    {
        // Реализация записи лиц для PinTerm
        \Log::info('Writing faces to PinTerm', [
            'controller_id' => $controller->id,
            'faces_count' => count($faces)
        ]);

        return [
            'operation' => 'write_faces',
            'count' => count($faces),
            'faces' => $faces
        ];
    }

    private function processPintermRfidClear(SkudController $controller, array $rfidCards): array
    {
        \Log::info('Clearing RFID cards from PinTerm', [
            'controller_id' => $controller->id,
            'rfid_count' => count($rfidCards)
        ]);

        return [
            'operation' => 'clear_rfid',
            'count' => count($rfidCards)
        ];
    }

    private function processPintermFaceClear(SkudController $controller, array $faces): array
    {
        \Log::info('Clearing faces from PinTerm', [
            'controller_id' => $controller->id,
            'faces_count' => count($faces)
        ]);

        return [
            'operation' => 'clear_faces',
            'count' => count($faces)
        ];
    }
}