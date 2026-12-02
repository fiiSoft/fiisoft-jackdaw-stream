<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Filter\Adapter\ExternalFilter;

use FiiSoft\Jackdaw\Filter\Adapter\ExternalFilterAdapter;
use FiiSoft\Jackdaw\Filter\Filter;
use FiiSoft\Jackdaw\Internal\Check;
use FiiSoft\Jackdaw\Internal\Mode;

final class ExternalFilterNot extends ExternalFilterAdapter
{
    /**
     * @inheritDoc
     */
    public function isAllowed($value, $key = null): bool
    {
        if ($this->mode === Check::VALUE) {
            return !$this->filter->accept($value);
        }
        
        if ($this->mode === Check::KEY) {
            return !$this->filter->accept($key);
        }
        
        if ($this->mode === Check::BOTH) {
            return !$this->filter->accept($value) && !$this->filter->accept($key);
        }
        
        return !$this->filter->accept($value) || !$this->filter->accept($key);
    }
    
    /**
     * @inheritDoc
     */
    public function buildStream(iterable $stream): iterable
    {
        if ($this->mode === Check::VALUE) {
            foreach ($stream as $key => $value) {
                if (!$this->filter->accept($value)) {
                    yield $key => $value;
                }
            }
        } elseif ($this->mode === Check::KEY) {
            foreach ($stream as $key => $value) {
                if (!$this->filter->accept($key)) {
                    yield $key => $value;
                }
            }
        } elseif ($this->mode === Check::BOTH) {
            foreach ($stream as $key => $value) {
                if (!$this->filter->accept($value) && !$this->filter->accept($key)) {
                    yield $key => $value;
                }
            }
        } else {
            foreach ($stream as $key => $value) {
                if (!$this->filter->accept($value) || !$this->filter->accept($key)) {
                    yield $key => $value;
                }
            }
        }
    }
    
    public function negate(): Filter
    {
        return new ExternalFilterYes($this->filter, Mode::negate($this->mode));
    }
}