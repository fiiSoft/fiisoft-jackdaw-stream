<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Sequence\Predicate;

use FiiSoft\Jackdaw\Memo\SequenceMemo;
use FiiSoft\Jackdaw\Memo\SequencePredicate;
use FiiSoft\Jackdaw\Published\SequenceInspectorApi;

final class SequenceExternalPredicate implements SequencePredicate
{
    private SequenceInspectorApi $inspector;
    private SequenceMemo $sequence;
    
    public function __construct(SequenceMemo $sequence, SequenceInspectorApi $inspector)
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
            && $other->inspector === $this->inspector
            && $other->sequence === $this->sequence;
    }
}