<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector\State;

use FiiSoft\Jackdaw\Memo\Inspector\BaseInspector;
use FiiSoft\Jackdaw\Memo\Inspector\Inspectors;
use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class SequenceIsNotEmpty extends BaseInspector
{
    public function inspect(SequenceMemo $sequence): bool
    {
        return !$sequence->isEmpty();
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other instanceof self;
    }
    
    public function negate(): SequenceInspector
    {
        return Inspectors::isEmpty();
    }
}