<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Sequence\Predicate;

use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\Memo\SequencePredicate;

final class SequenceObjectPredicate implements SequencePredicate
{
    private SequenceInspector $inspector;
    private SequenceMemo $sequence;
    
    public function __construct(SequenceMemo $sequence, SequenceInspector $inspector)
    {
        $this->inspector = $inspector;
        $this->sequence = $sequence;
    }
    
    public function evaluate(): bool
    {
        return $this->inspector->inspect($this->sequence);
    }
    
    public function equals(SequencePredicate $other): bool
    {
        return $other === $this || $other instanceof self
            && $other->inspector->equals($this->inspector)
            && $other->sequence === $this->sequence;
    }
}