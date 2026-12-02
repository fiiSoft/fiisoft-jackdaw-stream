<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Reducer;

use FiiSoft\Jackdaw\Reducer\Internal\StatelessReducer;

final class Shortest extends StatelessReducer
{
    private ?string $result = null;
    
    private int $length = \PHP_INT_MAX;
    
    /**
     * @param string $value
     */
    public function consume($value): void
    {
        $value = (string) $value;
        $length = \mb_strlen($value);
        
        if ($length < $this->length) {
            $this->result = $value;
            $this->length = $length;
        }
    }
    
    public function result(): ?string
    {
        return $this->result;
    }
    
    public function hasResult(): bool
    {
        return $this->result !== null;
    }
    
    public function reset(): void
    {
        $this->result = null;
        $this->length = \PHP_INT_MAX;
    }
}