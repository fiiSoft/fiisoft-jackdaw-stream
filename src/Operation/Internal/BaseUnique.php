<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Operation\Internal;

use FiiSoft\Jackdaw\Comparator\Basic\GenericComparator;
use FiiSoft\Jackdaw\Comparator\ComparatorReady;
use FiiSoft\Jackdaw\Comparator\Comparison\Comparison;
use FiiSoft\Jackdaw\Internal\Check;
use FiiSoft\Jackdaw\Operation\Filtering\Unique\ItemByItemChecker\FullAssocChecker;
use FiiSoft\Jackdaw\Operation\Filtering\Unique\ItemByItemChecker\PairChecker;
use FiiSoft\Jackdaw\Operation\Filtering\Unique\UniquenessChecker;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\CollectsItems;
use FiiSoft\Jackdaw\Operation\Internal\Descriptor\DoesntChangeItems;
use FiiSoft\Jackdaw\Operation\Filtering\Unique\ComparisonStrategy;
use FiiSoft\Jackdaw\Operation\Filtering\Unique\StandardChecker;

abstract class BaseUnique extends BaseOperation implements DoesntChangeItems, CollectsItems
{
    protected UniquenessChecker $checker;
    
    /** @var ComparatorReady|callable|null */
    private $comparison;
    
    /**
     * @param ComparatorReady|callable|null $comparison
     */
    final public function __construct($comparison = null)
    {
        $this->comparison = $comparison;
    }
    
    final public function prepare(): void
    {
        parent::prepare();
        
        $this->prepareStrategy();
    }
    
    private function prepareStrategy(): void
    {
        $comparison = Comparison::prepare($this->comparison);
        $this->comparison = null;
        
        if ($comparison->isPairComparison()) {
            $this->checker = new PairChecker(...$comparison->getComparators());
            return;
        }
        
        $comparator = $comparison->comparator();
        
        if ($comparator !== null) {
            if ($comparator instanceof GenericComparator && $comparator->isFullAssoc()) {
                $this->checker = new FullAssocChecker($comparator);
                return;
            }
            
            $strategy = new ComparisonStrategy\CustomComparator($comparator);
        } else {
            $strategy = new ComparisonStrategy\StandardComparator();
        }
        
        switch ($comparison->mode()) {
            case Check::VALUE:
                $this->checker = new StandardChecker\Single\CheckValue($strategy);
            break;
            case Check::KEY:
                $this->checker = new StandardChecker\Single\CheckKey($strategy);
            break;
            case Check::BOTH:
                $this->checker = new StandardChecker\Double\CheckValueAndKey($strategy);
            break;
            default:
                $this->checker = new StandardChecker\Double\CheckValueOrKey($strategy);
        }
    }
    
    public function destroy(): void
    {
        if (!$this->isDestroying) {
            $this->checker->destroy();
            
            parent::destroy();
        }
    }
}