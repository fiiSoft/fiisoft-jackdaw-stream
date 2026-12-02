<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Chop;

final class VolatileChopReindexKeys extends VolatileChop
{
    use ChopReindexCommon;
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            $length = \strlen($value);
            $start = 0;
            
            do {
                if ($this->remnant === null) {
                    $this->size = $this->length->int();
                    
                    if ($start + $this->size <= $length) {
                        yield ++$this->index => \substr($value, $start, $this->size);
                        
                        $start += $this->size;
                    } else {
                        $this->remnant = \substr($value, $start);
                        $this->remainder = $length - $start;
                        continue 2;
                    }
                } else {
                    if ($this->remainder + $length < $this->size) {
                        $this->remnant .= $value;
                        $this->remainder += $length;
                        continue 2;
                    }
                    
                    $start = $this->size - $this->remainder;
                    
                    yield ++$this->index => $this->remnant.\substr($value, 0, $start);
                    
                    $this->remnant = null;
                }
            } while ($start < $length);
        }
        
        if ($this->remnant !== null) {
            yield ++$this->index => $this->remnant;
        }
    }
    
    public function getIterator(): \Iterator
    {
        $start = 0;
        $length = \strlen($this->source);
        
        do {
            if ($this->remnant === null) {
                $this->size = $this->length->int();
                
                if ($start + $this->size <= $length) {
                    yield ++$this->index => \substr($this->source, $start, $this->size);
                    
                    $start += $this->size;
                } else {
                    $this->remnant = \substr($this->source, $start);
                    $this->remainder = $length - $start;
                    break;
                }
            } else {
                if ($this->remainder + $length < $this->size) {
                    $this->remnant .= $this->source;
                    $this->remainder += $length;
                    break;
                }
                
                $start = $this->size - $this->remainder;
                
                yield ++$this->index => $this->remnant.\substr($this->source, 0, $start);
                
                $this->remnant = null;
            }
        } while ($start < $length);
    }
}