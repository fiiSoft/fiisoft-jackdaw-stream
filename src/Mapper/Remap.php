<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Internal\Helper;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Remap extends BaseMapper
{
    /** @var array<string|int> */
    private array $keys;
    
    /**
     * @param array<string|int> $keys
     */
    public function __construct(array $keys)
    {
        if (!$this->isParamKeysValid($keys)) {
            throw InvalidParamException::describe('keys', $keys);
        }
        
        $this->keys = $keys;
    }
    
    /**
     * @param array<string|int> $keys
     */
    private function isParamKeysValid(array $keys): bool
    {
        if (empty($keys)) {
            return false;
        }
    
        foreach ($keys as $before => $after) {
            if (!Helper::isFieldValid($before) || !Helper::isFieldValid($after)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * @param array<string|int, mixed> $value
     * @param mixed $key
     * @return array<string|int, mixed>
     */
    public function map($value, $key = null): array
    {
        $result = [];
        
        foreach ($value as $k => $v) {
            if (isset($this->keys[$k])) {
                $result[$this->keys[$k]] = $v;
            } else {
                $result[$k] = $v;
            }
        }
        
        return $result;
    }
    
    /**
     * @param array<string|int, mixed> $key
     * @param mixed $value
     * @return array<string|int, mixed>
     */
    public function mapKey($key, $value = null): array
    {
        $result = [];
        
        foreach ($key as $k => $v) {
            if (isset($this->keys[$k])) {
                $result[$this->keys[$k]] = $v;
            } else {
                $result[$k] = $v;
            }
        }
        
        return $result;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $result = [];
            
            foreach ($value as $k => $v) {
                if (isset($this->keys[$k])) {
                    $result[$this->keys[$k]] = $v;
                } else {
                    $result[$k] = $v;
                }
            }
            
            yield $key => $result;
        }
    }
    
    public function mergeWith(Mapper $other): bool
    {
        if ($other instanceof self) {
            foreach ($other->keys as $before => $after) {
                $pos = \array_search($before, $this->keys, true);
                if ($pos !== false) {
                    $this->keys[$pos] = $after;
                } else {
                    $this->keys[$before] = $after;
                }
            }
            
            return true;
        }
        
        return false;
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->keys === $this->keys;
    }
}