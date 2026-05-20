<?php

namespace GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter;

use GrapesLabs\PinvideoSkud\Enums\IronLogic\Direction;
use GrapesLabs\PinvideoSkud\Enums\IronLogic\Mode;
use GrapesLabs\PinvideoSkud\Models\SkudCommand;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Models\SkudEvent;
use Carbon\Carbon;

class OutputPacketProcessor
{

    /**
     * подготовка заголовка для ответа
     * @param int $interval- период между соединениями, установленный сервером.
     * @param array $messages - сообщения для ответа
     * @return array
     */
    public static function get_header(array $messages, $interval = 10): array
    {
        if (!empty($messages)) {
            $messages = [$messages];
        }
        $date = now()->toIso8601String();
        return [
            "date" => $date,
            "interval" => $interval,
            "messages" => $messages,
        ];
    }

    /**
     * Посылается контроллером в режиме ONLINE проверки доступа при поднесении карты к считывателю.
     * @param array $message - входящее сообщегние
     * @param $term_id - id контролллера (для возможного расширения с доступом по котроллерам)
     * @return array json
     */
    public static function check_access(string $term_id, array $message): array
    {
        $controller = SkudController::where('id', $term_id)->first();
        if ($controller instanceof SkudController) {
            $flag = $controller->checkAccess($message["card"]);
        } else {
            $flag = false;
        }
        if (!$flag) {
            $granted = 0;
        } else {
            $granted = 1;
        }
        $result = [
            "id" => $message["id"],
            "operation" => $message["operation"],
            "granted" => $granted,
        ];
        return $result;
    }

    protected static function getCommandModel(string $controller_id): SkudCommand
    {
        return SkudCommand::create([
            "controller_id" => $controller_id,
            "message" => "{}",
        ]);
    }

    /**
     * @param $term_id - id контроллера
     * @param $active - 1 - активация контроллера, 0 – дезактивация.
     * @param $online - 1 - сервер поддерживает режим ONLINE, 0 - не поддерживает
     * @return array
     */
    public static function set_active($term_id, $active = 1, $online = 1)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "set_active",
            "active" => $active,
            "online" => $online,
            "open" => null,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Выбор неотправленных комманд из БД с ограничением размера пакета 2 кБ
     * @param string $term_id id контроллера
     * @return array
     */
    public static function send_command(string $controller_id)
    {
        $skudCmds = SkudCommand::where("controller_id", $controller_id)
        ->where(function ($query) {
            $query->where('execute_at', '<=', Carbon::now())
                ->orWhereNull('execute_at');
        })
            ->orderBy('id', 'asc')
            ->get();

        $data = [];
        $headeLen = strlen(json_encode(self::get_header([])));
        foreach ($skudCmds as $skudCmd) {
            if ((strlen(json_encode($data)) + $headeLen) / 1024 < 2) {
                $data += json_decode($skudCmd->message, true);
            } else {
                break;
            }
        }
        return $data;
    }


    /**
     * @param $term_id - id контроллера
     * @param Direction $direction - Direction::ENTRY - вход, Direction::EXIT – выход.
     * @return array
     */
    public static function open_door(string $term_id, Direction $direction = Direction::EXIT): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "open_door",
            "direction" => $direction->value,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Устанавливает режим работы контроллера (Норма, Свободный проход, Блокировка,Ожидание Свободного прохода).
     * @param $term_id - серийный номер контроллера сообщения
     * @param Mode $mode - Mode::NORMAL, Mode::BLOCK, Mode::FREE_PASSAGE, Mode::WAITING
     * @return array
     */
    public static function set_mode(string $term_id, Mode $mode = Mode::NORMAL): array
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "set_mode",
            "direction" => $mode->value,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Устанавливает режим работы контроллера (Норма, Свободный проход, Блокировка,Ожидание Свободного прохода).
     * @param $term_id - id контроллера
     * @param $bank - номер банка памяти при использование двойных временных зон (0-1) (необязательныq,
     * параметр, при его отсутствии, запись произойдёт в оба банка).
     * @param $zone - номер временной зоны (0 - 8) (зоны 7 и 8 - зоны переключения режимов)
     * @param $begin - время начала действия зоны
     * @param $end - время окончания действия зоны
     * @param $days - маска дней недели для зоны (0 - зона выключена, 1 -включена), понедельник - 1-й
     * @param $mode - режим для переключения режимов (зоны 7 и 8, для остальных зон не используется) 0 -
     * Норма, 1 - Блокировка, 2 - Свободный, 3 - Ожидание
     * @return array
     */
    public static function set_timezone(
        $term_id,
        $bank = 0,
        $zone = 0,
        $begin = "00:00",
        $end = "23:59",
        $days = "11111111",
        Mode $mode = Mode::NORMAL,
    ) {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "set_timezone",
            "bank" => $bank,
            "zone" => $zone,
            "begin" => $begin,
            "end" => $end,
            "days" => $days,
            "mode" => $mode->value,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Устанавливает параметры открывания и контроля состояния двери.
     * @param $term_id -id контроллера
     * @param $open - время подачи сигнала открывания замка (в 1/10 секунды).
     * @param $open_control - время контроля открытия двери (в 1/10 секунды).
     * @param $close_control - время контроля закрытия двери (в 1/10 секунды).
     * @return array
     */
    public static function set_door_params($term_id, $open = 30, $open_control = 50, $close_control = 50)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "set_door_params",
            "open" => $open,
            "open_control" => $open_control,
            "close_control" => $close_control,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Добавляет карту в память контроллера. Если в памяти контроллера уже имеется карта с
     * таким-же номером, для этой карты обновляются флаги и временные зоны.
     * @param $term_id - id контроллера
     * $cards - массив карт для добавления.
     * @param $card - номер карты в шестнадцатеричном виде
     * @param $flags - флаги для карты (8 - блокирующая карта, 32 - короткий код карты (три байта)).
     * @param $tz - временные зоны для карты.
     * @return array
     */
    public static function add_card($term_id, $card, $flags, $tz = 255)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $card = ["card" => $card, "flags" => $flags, "tz" => $tz];
        $data = [
            "id" => $id,
            "operation" => "add_cards",
            "cards" => [$card],
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Удаляет КАРТУ из памяти контроллера.
     * @param $term_id - id контроллера
     * $cards - массив карт для удаления, содержит номера карты в шестнадцатеричном виде
     * @param $card - номер карты в шестнадцатеричном виде
     * @return array
     */
    public static function del_card($term_id, $card)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $card = ["card" => $card];
        $data = [
            "id" => $id,
            "operation" => "del_cards",
            "cards" => [$card],
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Удаляет все карты из памяти контроллера.
     * @param $term_id-id контроллера
     * @return array
     */
    public static function clear_cards($term_id)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "clear_cards",
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Получение списка карт из памяти контроллера
     * @param $term_id- id контроллера
     * @return array
     */
    public static function read_cards($term_id)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "read_cards",
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Чтение событий и записи в БД
     * @param $term_id - id контроллера
     * @param $id - идентификатор входящего сообщения
     * @param array $events - массив событий
     * @return array
     */
    public static function read_events(string $term_id, $id, array $events): array
    {
        foreach ($events as $event) {
            $card = $event["card"]; // получаем номер карты
            $code_event = $event["event"]; // код события
            $flag = $event["flag"];
            $event_discription = EventDecoder::getEventType($code_event);
            $direction = EventDecoder::getDirection($code_event);
            $flag_description = FlagDecoder::decodeFlags($code_event, $flag);
            $controller_id = $term_id;
            if ($controller_id == null) {
                $controller_id = 0;
            }

            $data_s = [
                "time" => $event["time"],
                "sn" => SkudController::getSerialById($term_id),
                "controller" => $controller_id,
                "direction" => $direction,
                "event" => $event_discription,
                "flags" => json_encode($flag_description),
                "card_number" => $card,
            ];
            $data = [
                'datetime' => $event["time"],
                'event_id'=> $id,
                'controller_id' => $controller_id,
                'type' => $code_event,
                'event' => json_encode($data_s),
            ];

            $skud_event = SkudEvent::create($data);
        }
        return [
            "id" => $id,
            "operation" => "events",
            "events_success" => count($events),
        ];
    }

}