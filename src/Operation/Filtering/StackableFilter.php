<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Filtering;

use FiiSoft\Jackdaw\Filter\Filter;
use FiiSoft\Jackdaw\Filter\FilterReady;
use FiiSoft\Jackdaw\Filter\Filters;
use FiiSoft\Jackdaw\Operation\Filtering\FilterData\FilterConditionalData;
use FiiSoft\Jackdaw\Operation\Internal\BaseOperation;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\IsRegularFilter;

abstract class StackableFilter extends BaseOperation implements IsRegularFilter
{
    protected Filter $filter;
    
    /**
     * @param FilterReady|callable|array<string|int, mixed>|scalar $filter
     */
    public function __construct($filter, ?int $mode = null)
    {
        $this->filter = Filters::getAdapter($filter, $mode);
    }
    
    abstract public function filterData(): FilterConditionalData;
}