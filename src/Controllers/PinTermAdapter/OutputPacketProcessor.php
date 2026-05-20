<?php

namespace GrapesLabs\PinvideoSkud\Controllers\PinTermAdapter;

use GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter\EventDecoder;
use GrapesLabs\PinvideoSkud\Enums\PinTerm\Mode;
use GrapesLabs\PinvideoSkud\Models\SkudCommand;
use GrapesLabs\PinvideoSkud\Models\SkudController;
use GrapesLabs\PinvideoSkud\Models\SkudEvent;
use GrapesLabs\PinvideoSkud\Keys\PersonModel;
use GrapesLabs\PinvideoSkud\Keys\ImageModel;
use Carbon\Carbon;

class OutputPacketProcessor
{
    /**
     * получение заголовка
     */
    public static function get_header(array $messages): array
    {
        if (empty($messages)) {
            $messages = [];
        }
        $date = now()->toIso8601String();

        if (count($messages) === 1 && is_array($messages[0])) {
            $messages = $messages[0];
        }

        return [
            "date" => $date,
            "messages" => $messages,
        ];
    }

    /**
     * подготовка модели команд для терминала
     * @param id - идентификатор в табилце SkudController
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
     * @param $term_id - id терминала в SkudController
     * @param int $active - 1 - активация терминала, 0 – дезактивация.
     */
    public static function set_active($term_id, $active = 1)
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
     * @param string $term_id id терминала в SkudController
     * @return array
     */
    public static function send_command(string $controller_id)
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
     * Устанавливает режим работы терминала (Норма, Свободный проход, Блокировка,Ожидание Свободного прохода).
     * @param $term_id - id терминала в SkudController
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
            "mode" => $mode->value,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Чтение событий и записи в БД
     * @param string $term_id - id терминала в SkudController
     * @param $id - идентификатор входящего сообщения
     * @param array $events - массив событий
     * @return array
     */
    public static function read_events(string $term_id, $id, array $events): array
    {
        foreach ($events as $event) {
            $card = $event["person"]; // uid person
            $code_event = $event["event"]; // код события
            $event_discription = EventDecoder::getEventType($code_event);
            $sn = SkudController::where('id', $term_id)->value('serial_number');
            if ($sn == null) {
                $sn = '0';
            }
            $data_s = [
                "time" => $event["time"],
                "sn" => $sn,
                "controller" => $term_id,
                "card_number" => $card,
                "event" => $event_discription,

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
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "events",
            "events_success" => count($events),
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Добавляет person в память терминала. Если в памяти терминала уже имеется персона
     * с таким-же guid, для этой персоны обновляется фотография.
     * @param $term_id - id терминала в SkudController
     * @param $persons = массив person = [["person"=>"uid", "images"=>[["id"=>"6F9619FF","content"=>"..."]]]]
     * @return array
     */
    public static function add_persons($term_id, $persons)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data_persons = [];
        foreach ($persons as $person) {
            $imgs = [];
            foreach ($person["images"] as $image) {
                $imgs[] = [
                    'id' => $image["id"],
                    'content' => base64_encode($image["content"]),
                ];
            }

            $data_persons[] = [
                "person" => $person["person"],
                "person_name" => $person["name"],
                "images" => $imgs
            ];
        }

        $data = [
            "id" => $id,
            "operation" => "add_persons",
            "persons" => $data_persons,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Удаляет персон из памяти терминала.
     *
     * @param $term_id - id терминала в SkudController
     * @param $persons - массив uid для удаления, = массив person
     * @return array
     */
    public static function del_persons($term_id, $persons)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data_persons = [];
        foreach ($persons as $person) {
            $data_persons[] = $person;
        }
        $data = [
            "id" => $id,
            "operation" => "del_persons",
            "persons" => $data_persons,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    public static function clear_persons($term_id)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "clear_persons",
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    public static function read_persons($term_id)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $data = [
            "id" => $id,
            "operation" => "read_persons",
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }

    /**
     * Добавляет фотографии в память терминала.
     * @param $term_id - id терминала из SkudController
     * @param $images - массив ["person"=>"uid", "id"=>"photo_id", "content": "..."]
     * @return array
     */
    public static function add_photos($term_id, $images)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $imgs = [];
        foreach ($images as $image) {
            $imgs[] = [
                'person'=>$image["person"],
                'id'=>$image["id"],
                'content' => base64_encode($image["content"]),
            ];
        }

        $data = [
            "id" => $id,
            "operation" => "add_photos",
            "images" => $imgs,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }


    /**
     * Удаляет фотографии из терминала.
     * @param $term_id - id терминала из SkudController
     * @param $images - массив ["person"=>"uid", "id"=>"photo_id"]
     * @return array
     */
    public static function del_photos($term_id, $images)
    {
        $skudCmd = self::getCommandModel($term_id);
        $id = $skudCmd->id;
        $imgs = [];
        foreach ($images as $image) {
            $imgs[] = [
                'person'=>$image["person"],
                'id'=>$image["id"],
            ];
        }

        $data = [
            "id" => $id,
            "operation" => "del_photos",
            "images" => $imgs,
        ];
        $skudCmd->message = json_encode($data);
        $skudCmd->save();
        return $data;
    }


}