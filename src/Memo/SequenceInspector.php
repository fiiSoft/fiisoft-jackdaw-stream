<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo;

interface SequenceInspector extends SequenceInspectorReady
{
    public function inspect(SequenceMemo $sequence): bool;
    
    public function equals(SequenceInspector $other): bool;
    
    public function and(SequenceInspector $other): SequenceInspector;
    
    public function or(SequenceInspector $other): SequenceInspector;
    
    public function andNot(SequenceInspector $other): SequenceInspector;
    
    public function orNot(SequenceInspector $other): SequenceInspector;
    
    public function negate(): SequenceInspector;
}