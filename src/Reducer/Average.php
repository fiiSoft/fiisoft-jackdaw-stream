<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Reducer;

final class Average implements Reducer
{
    private int $count = 0;
    
    /** @var float|int */
    private $total = 0;
    
    private ?int $precision;
    
    public function __construct(?int $roundPrecision = null)
    {
        $this->precision = $roundPrecision;
    }
    
    /**
     * @param float|int $value
     * @return void
     */
    public function consume($value): void
    {
        $this->total += $value;
        
        ++$this->count;
    }
    
    /**
     * @return float|int
     */
    public function result()
    {
        return $this->precision !== null
            ? \round($this->total / $this->count, $this->precision)
            : $this->total / $this->count;
    }
    
    public function hasResult(): bool
    {
        return $this->count !== 0;
    }
    
    public function reset(): void
    {
        $this->count = 0;
        $this->total = 0;
    }
    
    public function equals(Reducer $other): bool
    {
        return $other === $this || $other instanceof $this && $other->precision === $this->precision;
    }
}