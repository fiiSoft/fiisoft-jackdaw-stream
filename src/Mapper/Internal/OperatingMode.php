<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Internal;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Exception\JackdawException;
use FiiSoft\Jackdaw\Mapper\MapperMode;

final class OperatingMode
{
    public static function get(int $mapperMode): int
    {
        if ($mapperMode === MapperMode::VALUE_TO_VALUE
            || $mapperMode === MapperMode::VALUE_TO_KEY
            || $mapperMode === MapperMode::KEY_TO_KEY
            || $mapperMode === MapperMode::KEY_TO_VALUE
        ) {
            return $mapperMode;
        }
        
        throw self::invalidMapperModeException($mapperMode);
    }
    
    public static function invalidMapperModeException(?int $mapperMode): JackdawException
    {
        return InvalidParamException::describe('mapperMode', $mapperMode);
    }
}