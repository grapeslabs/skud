<?php

namespace GrapesLabs\PinvideoSkud\Keys;

class CarPlateKey
{
    public function __construct(
        public string $plate,     // Номер автомобиля
        public string $type = 'car_plate'
    ) {}

    public function toArray(): array
    {
        return [
            'plate' => $this->plate,
            'type' => $this->type,
            'key_type' => 'car_plate',
        ];
    }
}