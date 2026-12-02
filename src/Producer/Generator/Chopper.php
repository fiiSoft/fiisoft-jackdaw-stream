<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Producer\Generator;

use FiiSoft\Jackdaw\Producer\Generator\Chopper\ConstantSizeChopper;
use FiiSoft\Jackdaw\Producer\Generator\Chopper\VolatileSizeChopper;
use FiiSoft\Jackdaw\Producer\Tech\BaseProducer;
use FiiSoft\Jackdaw\ValueRef\IntNum;
use FiiSoft\Jackdaw\ValueRef\IntProvider;

abstract class Chopper extends BaseProducer
{
    protected string $source;
    
    protected int $index = -1;
    
    /**
     * @param IntProvider|\Traversable<int>|iterable<int>|callable|int $length
     */
    final public static function create(string $source, $length): self
    {
        $length = IntNum::getAdapter($length);
        
        return $length->isConstant()
            ? new ConstantSizeChopper($source, $length->int())
            : new VolatileSizeChopper($source, $length);
    }
    
    protected function __construct(string $source)
    {
        $this->source = $source;
    }
    
    final public function restartWith(string $source, bool $resetKeys = false): self
    {
        $this->source = $source;
        
        if ($resetKeys) {
            $this->index = -1;
        }
        
        return $this;
    }
    
    final public function destroy(): void
    {
        $this->source = '';
        
        parent::destroy();
    }
}