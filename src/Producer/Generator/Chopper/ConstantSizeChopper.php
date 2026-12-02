<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Producer\Generator\Chopper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Producer\Generator\Chopper;

final class ConstantSizeChopper extends Chopper
{
    private int $length;
    
    protected function __construct(string $source, int $length)
    {
        parent::__construct($source);
        
        if ($length < 1) {
            throw InvalidParamException::describe('length', $length);
        }
        
        $this->length = $length;
    }

    public function getIterator(): \Generator
    {
        for ($start = 0, $length = \strlen($this->source); $start < $length; $start += $this->length) {
            yield ++$this->index => \substr($this->source, $start, $this->length);
        }
    }
}