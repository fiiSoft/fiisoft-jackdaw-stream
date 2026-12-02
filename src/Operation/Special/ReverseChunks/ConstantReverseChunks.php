<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Special\ReverseChunks;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Operation\Special\ReverseChunks;

abstract class ConstantReverseChunks extends ReverseChunks
{
    protected int $chunkSize;
    
    protected function __construct(int $chunkSize, bool $reindex)
    {
        parent::__construct($reindex);
        
        if ($chunkSize < 1) {
            throw InvalidParamException::describe('chunkSize', $chunkSize);
        }
        
        $this->chunkSize = $chunkSize;
    }
}