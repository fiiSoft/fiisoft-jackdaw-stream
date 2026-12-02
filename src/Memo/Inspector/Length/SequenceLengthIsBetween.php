<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector\Length;

use FiiSoft\Jackdaw\Memo\Inspector\BaseInspector;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\ValueRef\IntNum;
use FiiSoft\Jackdaw\ValueRef\IntProvider;
use FiiSoft\Jackdaw\ValueRef\IntValue;

final class SequenceLengthIsBetween extends BaseInspector
{
    private IntValue $min, $max;
    
    /**
     * @param IntProvider|callable|int $minLength
     * @param IntProvider|callable|int $maxLength
     */
    public function __construct($minLength, $maxLength)
    {
        $this->min = IntNum::getAdapter($minLength);
        $this->max = IntNum::getAdapter($maxLength);
    }
    
    public function inspect(SequenceMemo $sequence): bool
    {
        $length = $sequence->count();
        
        return $length >= $this->min->int() && $length <= $this->max->int();
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other === $this || $other instanceof self
            && $other->min->equals($this->min)
            && $other->max->equals($this->max);
    }
}