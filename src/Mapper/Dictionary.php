<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Dictionary\MapperDictionary;
use FiiSoft\Jackdaw\Mapper\Dictionary\SimpleDictionary;
use FiiSoft\Jackdaw\Mapper\Dictionary\OrElseDictionary;
use FiiSoft\Jackdaw\Mapper\Internal\BaseMapper;

abstract class Dictionary extends BaseMapper
{
    /** @var array<string|int, mixed> */
    protected array $dictionary;
    
    /**
     * @param array<string|int, mixed> $dictionary
     * @param MapperReady|callable|iterable|array<string|int, MapperReady|callable|iterable|mixed>|mixed $default
     */
    final public static function create(array $dictionary, bool $getDefaultWhenAbsent = false, $default = null): self
    {
        $dictionary = self::normalizeDict($dictionary);
        
        if ($getDefaultWhenAbsent) {
            $default = Mappers::getAdapter($default);
            
            if ($default instanceof Simple) {
                return new OrElseDictionary($dictionary, $default->getValue());
            }
            
            return new MapperDictionary($dictionary, $default);
        }
        
        return new SimpleDictionary($dictionary);
    }
    
    /**
     * @param array<string|int, mixed> $dict
     * @return array<string|int, mixed>
     */
    final protected static function normalizeDict(array $dict): array
    {
        foreach ($dict as $key => $value) {
            if ($key === $value) {
                unset($dict[$key]);
            }
        }
        
        $keys = \array_keys($dict);
        \usort($keys, static fn($a, $b): int => $a <=> $b ?: $dict[$a] <=> $dict[$b]);
        
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $dict[$key];
        }
        
        return $result;
    }
    
    /**
     * @param array<string|int, mixed> $dictionary
     */
    protected function __construct(array $dictionary)
    {
        if (empty($dictionary)) {
            throw InvalidParamException::byName('dictionary');
        }
        
        $this->dictionary = $dictionary;
    }
}