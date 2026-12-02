<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\ReverseChunks;

use FiiSoft\Jackdaw\Operation\Special\ReverseChunks;
use FiiSoft\Jackdaw\ValueRef\IntValue;

abstract class VolatileReverseChunks extends ReverseChunks
{
    protected IntValue $chunkSize;
    
    protected function __construct(IntValue $chunkSize, bool $reindex)
    {
        parent::__construct($reindex);
        
        $this->chunkSize = $chunkSize;
    }
}