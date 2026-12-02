<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Filter\Adapter;

use FiiSoft\Jackdaw\Filter\Adapter\ExternalFilter\ExternalFilterYes;
use FiiSoft\Jackdaw\Filter\BaseFilter;
use FiiSoft\Jackdaw\Filter\Filter;
use FiiSoft\Jackdaw\Internal\Mode;
use FiiSoft\Jackdaw\Published\FilterApi;

abstract class ExternalFilterAdapter extends BaseFilter
{
    protected FilterApi $filter;
    
    final public static function create(FilterApi $filter, ?int $mode = null): Filter
    {
        return new ExternalFilterYes($filter, $mode);
    }
    
    final protected function __construct(FilterApi $filter, ?int $mode)
    {
        parent::__construct($mode);
        
        $this->filter = $filter;
    }
    
    final public function inMode(?int $mode): Filter
    {
        if ($mode !== null) {
            $mode = Mode::get($mode);
            
            if ($this->mode !== $mode) {
                return new static($this->filter, $mode);
            }
        }
        
        return $this;
    }
    
    final public function equals(Filter $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mode === $this->mode
            && $other->filter === $this->filter;
    }
}