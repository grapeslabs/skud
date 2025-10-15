<?php

namespace GrapesLabs\PinvideoSkud\Keys;

class FaceIdKey
{
    public function __construct(
        public string $uid,
        public array $images,
        public string $name
    ) {}

    public function toArray(): array
    {
        return [
            'type' => 'face_id',
            'uid' => $this->uid,
            'images' => $this->images,
            'name' => $this->name,
        ];
    }
}