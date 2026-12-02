<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Internal\ItemIterator;

final class IterationParams
{
    public bool $isNormal;
    public bool $isReversed;
    
    public int $first;
    public int $last;
    
    public static function normal(): self
    {
        return new self(true);
    }
    
    public static function empty(): self
    {
        return new self(false, 1);
    }
    
    public static function forward(int $first, int $last): self
    {
        return new self(false, $first, $last);
    }
    
    public static function backward(int $first, int $last): self
    {
        return new self(false, $first, $last, true);
    }
    
    private function __construct(
        bool $isNormal = false,
        int $first = 0,
        int $last = 0,
        bool $reversed = false
    ) {
        $this->isReversed = $reversed;
        $this->isNormal = $isNormal;
        $this->first = $first;
        $this->last = $last;
    }
}