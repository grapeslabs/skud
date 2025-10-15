Модуль для взаимодействия с контроллерами СКУД (систем контроля и управления доступом) в Laravel приложениях. 
Поддерживает различные типы контроллеров, включая IronLogic (Z5RWEB) и ПАКС (PinTerm) по протоколу Web-JSON.
## Установка
1. Установка пакета
   composer require grapeslabs/pinvideo-skud
2. Публикация конфигурации и миграций
### Публикация конфигурации
php artisan vendor:publish --tag=skud-config

### Публикация миграций
php artisan vendor:publish --tag=skud-migrations

### Запуск миграций
php artisan migrate
### Структура базы данных
Пакет создает следующие таблицы:
 - grapeslabs_skud_controllers - информация о контроллерах
 -	grapeslabs_skud_events - события от контроллеров
 -	grapeslabs_skud_commands - команды для контроллеров

## Использование
Контроллер автоматически добавляется в БД при первом обращении на сервер.
### API Endpoints
Пример роутов:

*Route::prefix('api/skud')->group(function () {
Route::post('/controller/message', [SkudApiController::class, 'handleControllerMessage']); - основной роут для контроллера – сюда приходят сообщения от контроллера для сервера
Route::post('/keys/write', [SkudApiController::class, 'writeKey']); - роут для добавления ключа в память контроллера
Route::post('/keys/clear', [SkudApiController::class, 'clearKey']); - роут для удаления ключа из памяти контроллера*

### Типы ключей
#### RFID ключ

use GrapesLabs\PinvideoSkud\Services\Keys\RfidKey;

$key = new RfidKey(
code: '12345678',     // Номер карты
type: 'card'          // Тип ключа
);

#### FaceID ключ

use GrapesLabs\PinvideoSkud\Services\Keys\FaceIdKey;

$key = new FaceIdKey(
uid: 'user_123',           // Уникальный идентификатор
images:  [image]',         // Массив image [id, content]
name: 'John Doe'           // Имя пользователя
);

## Дополнительные сведения:

Работа с контроллером доступна через команды. В классе:

*GrapesLabs\PinvideoSkud\Controllers\IronLogicAdapter\OutputPacketProcessor*

Реализованы основные функции, поддерживаемые котроллером. К каждой функции есть комментарий.

### Проверка работы:

Проверено через curl на запросах:

#### Появление контроллера в сети (команда Power On)
curl -X POST http://localhost/api/skud/controller/message   -H "Content-Type: application/json" -d '{"type": "Z5RWEB",
"sn": "IRONLOGIC-001","messages": [{"id": 1,"operation": "power_on",      "time": "2025-10-24 10:00:00"}]}'

curl -X POST http://localhost/api/skud/controller/message   -H "Content-Type: application/json" -d '{"type": "PINTERM",
"sn": "PINTERM-002","messages": [{"id": 1,"operation": "power_on",      "time": "2025-10-24 10:00:00"}]}'

#### Получение событий от контроллера

curl -X POST http://localhost/api/skud/controller/message -H "Content-Type: application/json" -d '{"type": "PINTERM",
"sn": "PINTERM-001","messages": [{"id": 123456789,  
"operation": "events",  "events": [{"event": 4, "person": "6F9619FF-8B86-D011-B42D-00CF4FC964FF", "time": "2025-10-24 16:36:01" }, {"event": 16, "person": "6F9619FF-8B86-D011-B42D-00CF4FC964F1", "time": "2025-10-24 16:36:02" }]}]}'

#### Отработка PING от контроллера (отправка команд)

curl -X POST http://localhost/api/skud/controller/message -H "Content-Type: application/json" -d '{"type": "ironlogic", "sn": "IRONLOGIC-001","messages": [{"id": 3,"operation": "ping"}]}'


curl -X POST http://localhost/api/skud/controller/message -H "Content-Type: application/json" -d '{"type": "PINTERM", "sn": "PINTERM-001","messages": [{"id": 3,"operation": "ping"}]}'

#### Запись ключей 

curl -X POST http://localhost/api/skud/keys/write -H "Content-Type: application/json" -d '{"controller_id": 2, "key_type": "face_id","key_data": {"uid": "1234", "images": [], "name":"Петрушка" } }'

curl -X POST http://localhost/api/skud/keys/write -H "Content-Type: application/json" -d '{"controller_id": 2, "key_type": "face_id","key_data": {"uid": "1234", "images": [ {"id": "123","content": "sfsdgserbgtbsfgbsrtbrsbadvtn"}], "name":"Петрушка" } }'

curl -X POST http://localhost/api/skud/keys/write -H "Content-Type: application/json"  -d '{"controller_id": 1, "key_type": "rfid", "key_data": {"code": "TEST123", "type": "access"}}'

### Удаление ключей

curl -X POST http://localhost/api/skud/keys/clear -H "Content-Type: application/json"  -d '{"controller_id": 1, "key_type": "rfid", "key_data": {"code": "TEST123", "type": "access"}}'

curl -X POST http://localhost/api/skud/keys/clear -H "Content-Type: application/json" -d '{"controller_id": 2, "key_type": "face_id","key_data": {"uid": "1234", "images": [ {"id": "123","content": "sfsdgserbgtbsfgbsrtbrsbadvtn"}], "name":"Петрушка" } }'
