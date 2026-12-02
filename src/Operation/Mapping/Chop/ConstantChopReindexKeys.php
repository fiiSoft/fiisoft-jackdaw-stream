<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Mapping\Chop;

final class ConstantChopReindexKeys extends ConstantChop
{
    use ChopReindexCommon;
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $value) {
            $length = \strlen($value);
            $start = 0;
            
            do {
                if ($this->remnant === null) {
                    if ($start + $this->length <= $length) {
                        yield ++$this->index => \substr($value, $start, $this->length);
                        
                        $start += $this->length;
                    } else {
                        $this->remnant = \substr($value, $start);
                        $this->remainder = $length - $start;
                        continue 2;
                    }
                } else {
                    if ($this->remainder + $length < $this->length) {
                        $this->remnant .= $value;
                        $this->remainder += $length;
                        continue 2;
                    }
                    
                    $start = $this->length - $this->remainder;
                    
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
                if ($start + $this->length <= $length) {
                    yield ++$this->index => \substr($this->source, $start, $this->length);
                    
                    $start += $this->length;
                } else {
                    $this->remnant = \substr($this->source, $start);
                    $this->remainder = $length - $start;
                    break;
                }
            } else {
                if ($this->remainder + $length < $this->length) {
                    $this->remnant .= $this->source;
                    $this->remainder += $length;
                    break;
                }
                
                $start = $this->length - $this->remainder;
                
                yield ++$this->index => $this->remnant.\substr($this->source, 0, $start);
                
                $this->remnant = null;
            }
        } while ($start < $length);
    }
}