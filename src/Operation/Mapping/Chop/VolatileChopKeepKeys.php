<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Chop;

final class VolatileChopKeepKeys extends VolatileChop
{
    use ChopKeepCommon;
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $length = \strlen($value);
            $start = 0;
            
            do {
                if ($this->remnant === null) {
                    $this->size = $this->length->int();
                    
                    if ($start + $this->size <= $length) {
                        yield $key => \substr($value, $start, $this->size);
                        
                        $start += $this->size;
                    } else {
                        $this->remnant = \substr($value, $start);
                        $this->remainder = $length - $start;
                        $this->oldKey = $key;
                        
                        continue 2;
                    }
                } else {
                    if ($this->remainder + $length < $this->size) {
                        $this->remnant .= $value;
                        $this->remainder += $length;
                        
                        continue 2;
                    }
                    
                    $start = $this->size - $this->remainder;
                    
                    yield $this->oldKey => $this->remnant.\substr($value, 0, $start);
                    
                    $this->remnant = null;
                }
            } while ($start < $length);
        }
        
        if ($this->remnant !== null) {
            yield $this->oldKey => $this->remnant;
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
                    yield $this->key => \substr($this->source, $start, $this->size);
                    
                    $start += $this->size;
                } else {
                    $this->remnant = \substr($this->source, $start);
                    $this->remainder = $length - $start;
                    $this->oldKey = $this->key;
                    break;
                }
            } else {
                if ($this->remainder + $length < $this->size) {
                    $this->remnant .= $this->source;
                    $this->remainder += $length;
                    break;
                }
                
                $start = $this->size - $this->remainder;
                
                yield $this->oldKey => $this->remnant.\substr($this->source, 0, $start);
                
                $this->remnant = null;
            }
        } while ($start < $length);
    }
}