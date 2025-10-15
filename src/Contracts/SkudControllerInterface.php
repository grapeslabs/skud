<?php

namespace GrapesLabs\PinvideoSkud\Contracts;

interface SkudControllerInterface
{
    public function writeKeys(array $keys): bool;
    public function clearKeys(array $keys): bool;
    public function getSerialNumber(): string;
    public function getType(): string;

    public function checkAccess($key): bool;
}