<?php

namespace GrapesLabs\PinvideoSkud\Controllers\PinGateController;

use Carbon\Carbon;
use GrapesLabs\PinvideoSkud\Enums\PinGate\Event;
use GrapesLabs\PinvideoSkud\Enums\PinGate\Mode;
use GrapesLabs\PinvideoSkud\Models\SkudCommand;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Models\SkudEvent;

class PingateOutputPacketProcessor
{
    /**
     * получение заголовка для PINGATE
     */
    public static function get_header(array $messages): array
    {
        if (empty($messages)) {
            $messages = [];
        }
        $date = now()->toIso8601String();

        // Если сообщения уже в правильном формате
        if (count($messages) === 1 && is_array($messages[0])) {
            $messages = $messages[0];
        }

        return [
            "date" => $date,
            "messages" => $messages,
        ];
    }

    /**
     * подготовка модели команд для терминала PINGATE
     * @param string $term_id - id терминала в SkudController
     */
    protected static function getCommandModel(string $controller_id): SkudCommand
    {
        return SkudCommand::create([
            "controller_id" => $controller_id,
            "message" => "{}",
        ]);
    }

    /**
     * Активирует / деактивирует работу терминала с сервером.
     * @param string $term_id - id терминала в SkudController
     * @param int $active - 1 - активация терминала, 0 – дезактивация.
     */
    public static function set_active($term_id, $active = 1): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "set_active",
            "active" => $active,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Выбор неотправленных комманд из БД без ограничения размера пакета
     * @param string $term_id - id терминала в SkudController
     * @return array
     */
    public static function send_command(string $controller_id): array
    {
        $skudCmds = SkudCommand::where("controller_id", $controller_id)
        ->where(function ($query) {
            $query->where('execute_at', '<=', Carbon::now())
                ->orWhereNull('execute_at');
        })
            ->get();

        $data = [];
        foreach ($skudCmds as $skudCmd) {
            $data[] = json_decode($skudCmd->message, true);
        }
        return $data;
    }

    /**
     * Устанавливает режим работы въезда/выезда (Контроль, Запрещён, Разрешён, Открыт).
     * @param string $term_id - id терминала в SkudController
     * @param Mode $entry_mode - 0 - Контроль, 1 - Запрещён, 2 - Разрешён, 3 - Открыт
     * @param Mode $exit_mode - 0 - Контроль, 1 - Запрещён, 2 - Разрешён, 3 - Открыт
     * @return array
     */
    public static function set_mode(string $term_id, Mode $entry_mode = Mode::CONTROL, Mode $exit_mode = Mode::CONTROL): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "set_mode",
            "modes" => [
                'entry_mode' => $entry_mode->value,
                'exit_mode' => $exit_mode->value
            ],
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Чтение событий и записи в БД
     * @param string $term_id - id терминала в SkudController
     * @param string $id - идентификатор входящего сообщения
     * @param array $events - массив событий
     * @return array
     */
    public static function read_events(string $term_id, $id, array $events): array
    {
        foreach ($events as $event) {
            $car = $event["car"] ?? '';
            $code_event = $event["event"] ?? 0;
            $time = $event["time"] ?? now()->format('Y-m-d H:i:s');
            $image_plate = $event["image_plate"] ?? null;
            $image_car = $event["image_car"] ?? null;

            $event_discription = self::getEventType($code_event);

            $sn = SkudController::where('id', $term_id)->value('serial_number');
            if ($sn == null) {
                $sn = '0';
            }

            $controller = SkudController::find($term_id);
            $controller_name = $controller ? $controller->name : 'Unknown';

            $data_s = [
                "time" => $time,
                "sn" => $sn,
                "controller" => $controller_name,
                "car_plate" => $car,
                "event" => $event_discription,
                "image_plate" => $image_plate,    // Отдельное поле для изображения номера
                "image_car" => $image_car,        // Отдельное поле для изображения автомобиля
            ];

            $data = [
                'datetime' => $event["time"],
                'event_id'=> $id,
                'controller_id' => $term_id,
                'type' => $code_event,
                'event' => json_encode($data_s),
            ];

            $skud_event = SkudEvent::create($data);
        }

        $skudCmd = self::getCommandModel($term_id);
        $cmd_id = $skudCmd->id;
        $data = [
            "id" => $cmd_id,
            "operation" => "events",
            "events_success" => count($events),
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }


    /**
     * Добавляет автомобили в память терминала
     * @param string $term_id - id терминала в SkudController
     * @param array $cars - массив автомобилей для добавления
     * @return array
     */
    public static function add_cars(string $term_id, array $cars): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;

        $data_cars = [];
        foreach ($cars as $car) {
            $data_cars[] = ["car" => $car];
        }

        $data = [
            "id" => $id,
            "operation" => "add_cars",
            "cars" => $data_cars,
        ];

        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }


    /**
     * Удаляет автомобили из памяти терминала.
     * @param string $term_id - id терминала в SkudController
     * @param array $cars - массив номеров для удаления
     * @return array
     */
    public static function del_cars(string $term_id, array $cars): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;

        $data_cars = [];
        foreach ($cars as $car) {
            $data_cars[] = ["car" => $car];
        }

        $data = [
            "id" => $id,
            "operation" => "del_cars",
            "cars" => $data_cars,
        ];

        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Удаляет все автомобили из памяти терминала.
     * @param string $term_id - id терминала в SkudController
     * @return array
     */
    public static function clear_cars(string $term_id): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;

        $data = [
            "id" => $id,
            "operation" => "clear_cars",
        ];

        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Чтение списка автомобилей из терминала
     * @param string $term_id - id терминала в SkudController
     * @return array
     */
    public static function read_cars(string $term_id): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;

        $data = [
            "id" => $id,
            "operation" => "read_cars",
        ];

        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Получение типа события по коду
     * @param int $eventCode - код события
     * @return string
     */
    public static function getEventType(int $eventCode): string
    {
        $event = Event::tryFrom($eventCode);
        return $event ? $event->label() : "Неизвестное событие (код: $eventCode)";
    }

    /**
     * Обработка успешного выполнения команды
     * @param string $term_id - id терминала в SkudController
     * @param string $message_id - id команды в сообщении
     */
    public static function handleCommandSuccess(string $term_id, string $message_id): void
    {
        // Ищем команду по ID в сообщении
        $command = SkudCommand::where('terminal_id', $term_id)
            ->whereJsonContains('message->id', $message_id)
            ->first();

        if ($command) {
            $command->update(['status' => 'executed']);
        }
    }

    /**
     * Получение всех команд (для отправки контроллеру)
     * @param string $term_id - id терминала в SkudController
     * @return array
     */
    public static function get_commands(string $term_id): array
    {
        return self::send_command($term_id);
    }

    /**
     * Форматирование ответа (синоним для get_header)
     * @param array $messages - массив сообщений
     * @return array
     */
    public static function formatResponse(array $messages): array
    {
        return self::get_header($messages);
    }

    /**
     * Ответ на события
     * @param string $message_id - id входящего сообщения
     * @param int $events_count - количество обработанных событий
     * @return array
     */
    public static function events_response(string $message_id, int $events_count): array
    {
        return [
            "id" => $message_id,
            "operation" => "events",
            "events_success" => $events_count,
        ];
    }
}