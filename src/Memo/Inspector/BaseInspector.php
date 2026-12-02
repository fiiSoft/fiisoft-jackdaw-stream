<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector;

use FiiSoft\Jackdaw\Memo\Inspector\Logic\InspectorNOT;
use FiiSoft\Jackdaw\Memo\SequenceInspector;

abstract class BaseInspector implements SequenceInspector
{
    final public function and(SequenceInspector $other): SequenceInspector
    {
        return Inspectors::AND($this, $other);
    }
    
    final public function or(SequenceInspector $other): SequenceInspector
    {
        return Inspectors::OR($this, $other);
    }
    
    final public function andNot(SequenceInspector $other): SequenceInspector
    {
        return Inspectors::AND($this, $other->negate());
    }
    
    final public function orNot(SequenceInspector $other): SequenceInspector
    {
        return Inspectors::OR($this, $other->negate());
    }
    
    public function negate(): SequenceInspector
    {
        return new InspectorNOT($this);
    }
}