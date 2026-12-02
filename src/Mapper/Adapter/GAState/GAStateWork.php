<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Adapter\GAState;

final class GAStateWork extends GAState
{
    /**
     * @inheritDoc
     */
    public function map($value)
    {
        $this->source->next();
        
        if ($this->source->valid()) {
            return $this->source->current();
        }
        
        $this->transitToStop();
        
        return $value;
    }
}