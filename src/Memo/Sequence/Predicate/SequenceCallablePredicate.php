<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Sequence\Predicate;

use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\Memo\SequencePredicate;

final class SequenceCallablePredicate implements SequencePredicate
{
    /** @var callable */
    private $inspector;
    
    private SequenceMemo $sequence;
    
    public function __construct(SequenceMemo $sequence, callable $inspector)
    {
        $this->sequence = $sequence;
        $this->inspector = $inspector;
    }
    
    public function evaluate(): bool
    {
        return ($this->inspector)($this->sequence);
    }
    
    public function equals(SequencePredicate $other): bool
    {
        return $other === $this || $other instanceof self
            && $other->inspector === $this->inspector
            && $other->sequence === $this->sequence;
    }
}