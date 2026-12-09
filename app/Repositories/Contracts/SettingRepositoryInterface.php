<?php

namespace App\Repositories\Contracts;

interface SettingRepositoryInterface
{
    /**
     * @param  list<string>  $keys
     * @return array<string, ?string>
     */
    public function getMany(array $keys): array;

    /**
     * @param  array<string, ?string>  $values
     */
    public function setMany(array $values): void;
}
