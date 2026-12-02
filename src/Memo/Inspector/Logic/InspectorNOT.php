<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector\Logic;

use FiiSoft\Jackdaw\Memo\Inspector\BaseInspector;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class InspectorNOT extends BaseInspector
{
    private SequenceInspector $inspector;
    
    public function __construct(SequenceInspector $inspector)
    {
        $this->inspector = $inspector;
    }
    
    public function inspect(SequenceMemo $sequence): bool
    {
        return !$this->inspector->inspect($sequence);
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other === $this || $other instanceof $this && $other->inspector->equals($this->inspector);
    }
    
    public function negate(): SequenceInspector
    {
        return $this->inspector;
    }
}