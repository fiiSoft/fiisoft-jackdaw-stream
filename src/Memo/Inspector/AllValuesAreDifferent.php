<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Memo\Inspector;

use FiiSoft\Jackdaw\Memo\SequenceInspector;
use FiiSoft\Jackdaw\Memo\SequenceMemo;

final class AllValuesAreDifferent extends BaseInspector
{
    public function inspect(SequenceMemo $sequence): bool
    {
        if ($sequence->count() < 2) {
            return true;
        }
        
        $values = [];
        $j = 0;
        
        foreach ($sequence as $value) {
            for ($i = 0; $i < $j ; ++$i) {
                if ($value === $values[$i]) {
                    return false;
                }
            }
            
            $values[] = $value;
            ++$j;
        }
        
        return true;
    }
    
    public function equals(SequenceInspector $other): bool
    {
        return $other instanceof $this;
    }
}