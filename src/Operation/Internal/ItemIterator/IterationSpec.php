<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Internal\ItemIterator;

use FiiSoft\Jackdaw\Exception\InvalidParamException;

final class IterationSpec
{
    private bool $reverse;
    
    private int $limit;
    private int $skip;
    
    /**
     * @param int $limit any value less than 0 means there is no limit
     */
    public function __construct(bool $reverse = false, int $skip = 0, int $limit = -1)
    {
        $this->setSkip($skip);
        
        $this->limit = $limit;
        $this->reverse = $reverse;
    }
    
    public function setSkip(int $skip): void
    {
        if ($skip < 0) {
            throw InvalidParamException::describe('skip', $skip);
        }
        
        $this->skip = $skip;
    }
    
    public function skip(): int
    {
        return $this->skip;
    }
    
    public function computeIterationParams(int $numOfElements): IterationParams
    {
        if ($numOfElements < 0) {
            throw InvalidParamException::describe('numOfElements', $numOfElements);
        }
        
        if ($numOfElements === 0 || $this->limit === 0) {
            return IterationParams::empty();
        }
        
        $max = $numOfElements - 1;
        
        if ($this->reverse) {
            $first = $max - $this->skip;
            
            if ($first < 0) {
                return IterationParams::empty();
            }
            
            if ($this->limit < 0) {
                $last = 0;
            } else {
                $last = \max(0, $first - $this->limit + 1);
            }
            
            return IterationParams::backward($first, $last);
        }
        
        if ($this->skip > $max) {
            return IterationParams::empty();
        }
        
        if ($this->skip === 0 && $this->limit < 0) {
            return IterationParams::normal();
        }
        
        if ($this->limit > 0) {
            $last = \min($max, $this->skip + $this->limit - 1);
        } else {
            $last = $max;
        }
        
        if ($this->skip === 0 && $last === $max) {
            return IterationParams::normal();
        }
        
        return IterationParams::forward($this->skip, $last);
    }
}