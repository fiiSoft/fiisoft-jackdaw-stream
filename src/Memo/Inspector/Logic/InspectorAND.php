<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector\Logic;

use FiiSoft\Jackdaw\Memo\Inspector\Inspectors;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class InspectorAND extends LogicInspector
{
    public function inspect(SequenceMemo $sequence): bool
    {
        foreach ($this->inspectors as $inspector) {
            if (!$inspector->inspect($sequence)) {
                return false;
            }
        }
        
        return true;
    }
    
    public function negate(): SequenceInspector
    {
        return Inspectors::OR(
            ...\array_map(static fn(SequenceInspector $insp): SequenceInspector => $insp->negate(), $this->inspectors)
        );
    }
}