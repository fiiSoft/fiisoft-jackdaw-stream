<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector;

use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class AllValuesAreTheSame extends BaseInspector
{
    public function inspect(SequenceMemo $sequence): bool
    {
        if ($sequence->count() < 2) {
            return true;
        }
        
        $isFirst = true;
        $first = null;
        
        foreach ($sequence as $current) {
            if ($isFirst) {
                $isFirst = false;
                $first = $current;
            } elseif ($first !== $current) {
                return false;
            }
        }
        
        return true;
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other instanceof $this;
    }
}