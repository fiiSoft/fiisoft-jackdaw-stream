<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\ReindexKeys;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;
use FiiSoft\Jackdaw\Mapper\Mapper;

final class ReindexKeysComplex extends BaseMapper
{
    private int $start;
    private int $step;
    
    /** @var array<int[]> */
    private array $keys = [];
    
    public function __construct(int $start = 0, int $step = 1)
    {
        $this->start = $start;
        $this->step = $step;
    }
    
    /**
     * @return array<int, mixed>|false
     */
    public function map($value, $key = null)
    {
        return \array_combine($this->keys[\count($value)] ?? $this->prepareKeys(\count($value)), $value);
    }
    
    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        return \array_combine($this->keys[\count($key)] ?? $this->prepareKeys(\count($key)), $key);
    }
    
    /**
     * @inheritDoc
     */
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            yield $key => \array_combine($this->keys[\count($value)] ?? $this->prepareKeys(\count($value)), $value);
        }
    }
    
    /**
     * @return int[]
     */
    private function prepareKeys(int $count): array
    {
        for ($i = 0, $index = $this->start; $i < $count; ++$i, $index += $this->step) {
            $this->keys[$count][] = $index;
        }
        
        return $this->keys[$count];
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->start === $this->start
            && $other->step === $this->step;
    }
}