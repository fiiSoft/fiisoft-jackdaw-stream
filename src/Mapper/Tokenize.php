<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

final class Tokenize extends BaseMapper
{
    private string $tokens;
    
    public function __construct(string $tokens)
    {
        $this->tokens = $tokens;
    }
    
    /**
     * @param string $value
     * @param mixed $key
     * @return string[]
     */
    public function map($value, $key = null): array
    {
        $result = [];
        
        $token = \strtok($value, $this->tokens);
        while ($token !== false) {
            $result[] = $token;
            $token = \strtok($this->tokens);
        }
        
        return $result;
    }
    
    /**
     * @param string $key
     * @param mixed $value
     * @return string[]
     */
    public function mapKey($key, $value = null): array
    {
        $result = [];
        
        $token = \strtok($key, $this->tokens);
        while ($token !== false) {
            $result[] = $token;
            $token = \strtok($this->tokens);
        }
        
        return $result;
    }
    
    protected function buildValueToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $result = [];
            
            $token = \strtok($value, $this->tokens);
            while ($token !== false) {
                $result[] = $token;
                $token = \strtok($this->tokens);
            }
            
            yield $key => $result;
        }
    }
    
    protected function buildKeyToValueMapper(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $result = [];
            
            $token = \strtok($key, $this->tokens);
            while ($token !== false) {
                $result[] = $token;
                $token = \strtok($this->tokens);
            }
            
            yield $key => $result;
        }
    }
    
    public function tokens(): string
    {
        return $this->tokens;
    }
    
    public function equals(Mapper $other): bool
    {
        return $other === $this || $other instanceof $this
            && $other->mapperMode === $this->mapperMode
            && $other->tokens === $this->tokens;
    }
}