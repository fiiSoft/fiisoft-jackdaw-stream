<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Producer\Generator\Chopper;

use FiiSoft\Jackdaw\Producer\Generator\Chopper;
use FiiSoft\Jackdaw\ValueRef\IntValue;

final class VolatileSizeChopper extends Chopper
{
    private IntValue $length;
    
    protected function __construct(string $source, IntValue $length)
    {
        parent::__construct($source);
        
        $this->length = $length;
    }
    
    public function getIterator(): \Generator
    {
        $length = \strlen($this->source);
        $start = 0;
        
        while ($start < $length) {
            $size = $this->length->int();
            
            yield ++$this->index => \substr($this->source, $start, $size);
            
            $start += $size;
        }
    }
}