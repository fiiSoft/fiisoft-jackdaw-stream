<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special;

use FiiSoft\Jackdaw\Operation\Internal\BaseOperation;
use FiiSoft\Jackdaw\Operation\Special\ReverseChunks\ConstantReverseChunksKeepKeys;
use FiiSoft\Jackdaw\Operation\Special\ReverseChunks\ConstantReverseChunksReindexKeys;
use FiiSoft\Jackdaw\Operation\Special\ReverseChunks\VolatileReverseChunksKeepKeys;
use FiiSoft\Jackdaw\Operation\Special\ReverseChunks\VolatileReverseChunksReindexKeys;
use FiiSoft\Jackdaw\ValueRef\IntValue;

abstract class ReverseChunks extends BaseOperation
{
    protected bool $reindex = false;
    
    protected function __construct(bool $reindex)
    {
        $this->reindex = $reindex;
    }
    
    final public static function create(IntValue $chunkSize, bool $reindexChunks = false): ReverseChunks
    {
        if ($chunkSize->isConstant()) {
            return $reindexChunks
                ? new ConstantReverseChunksReindexKeys($chunkSize->int())
                : new ConstantReverseChunksKeepKeys($chunkSize->int());
        }
        
        return $reindexChunks
            ? new VolatileReverseChunksReindexKeys($chunkSize)
            : new VolatileReverseChunksKeepKeys($chunkSize);
    }
}