<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Published;

use FiiSoft\Jackdaw\Mapper\MapperReady;

interface MapperApi extends MapperReady
{
    /**
     * @param mixed $value what exactly is passed as an argument depends on the caller
     * @return mixed
     */
    public function map($value);
}