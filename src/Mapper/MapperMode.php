<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

interface MapperMode
{
    public const VALUE_TO_VALUE = 1;
    public const VALUE_TO_KEY = 2;
    public const KEY_TO_VALUE = 3;
    public const KEY_TO_KEY = 4;
}