<?php

namespace GrapesLabs\PinvideoSkud\Keys;

class RfidKey
{
    public function __construct(
        public string $code,
        public string $type
    ) {}

    public function toArray(): array
    {
        return [
            'type' => 'rfid',
            'code' => $this->code,
            'key_type' => $this->type,
        ];
    }
}