<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Mapper\Internal;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Mapper\Exception\MapperExceptionFactory;
use FiiSoft\Jackdaw\Mapper\Mapper;
use FiiSoft\Jackdaw\Mapper\MapperMode;
use FiiSoft\Jackdaw\Mapper\Mappers;

final class ChainOfMappers implements Mapper
{
    /** @var Mapper[] */
    private array $mappers = [];
    
    private int $mapperMode;
    
    final public static function create(Mapper ...$mappers): Mapper
    {
        if (\count($mappers) < 2) {
            throw InvalidParamException::byName('mappers');
        }
        
        $mode = null;
        
        foreach ($mappers as $mapper) {
            if ($mode === null) {
                $mode = $mapper->getMode();
            } elseif ($mapper->getMode() !== $mode) {
                throw MapperExceptionFactory::cannotStackMappersWithDifferentOperatingModes();
            }
        }
        
        return self::createInMode($mode, $mappers);
    }
    
    /**
     * @param Mapper[] $mappers
     */
    private static function createInMode(int $mode, array $mappers): Mapper
    {
        return new self($mode, ...$mappers);
    }
    
    private function __construct(int $mapperMode, Mapper ...$mappers)
    {
        $this->mapperMode = OperatingMode::get($mapperMode);
        
        $this->addMappers($mappers);
    }
    
    /**
     * @param Mapper[] $mappers
     */
    private function addMappers(array $mappers): void
    {
        foreach ($mappers as $mapper) {
            $this->addMapper($mapper);
        }
    }
    
    private function addMapper(Mapper $mapper): void
    {
        if ($mapper instanceof self) {
            if ($mapper !== $this) {
                $mappers = $mapper->mappers;
                if ($this->mapperMode === MapperMode::KEY_TO_VALUE) {
                    $mappers[0] = $mappers[0]->inMode(MapperMode::VALUE_TO_VALUE);
                } elseif ($this->mapperMode === MapperMode::VALUE_TO_KEY) {
                    $mappers[0] = $mappers[0]->inMode(MapperMode::KEY_TO_KEY);
                }
                $this->addMappers($mappers);
            }
        } else {
            $this->mappers[] = $mapper;
        }
    }
    
    /**
     * @inheritDoc
     */
    public function mergeWith(Mapper $other): bool
    {
        if ($other === $this) {
            return true;
        }
        
        if ($other->getMode() === $this->mapperMode) {
            $this->addMapper($other);
            return true;
        }
        
        return false;
    }
    
    /**
     * @inheritDoc
     */
    public function map($value, $key = null)
    {
        foreach ($this->mappers as $mapper) {
            $value = $mapper->map($value, $key);
        }

        return $value;
    }

    /**
     * @inheritDoc
     */
    public function mapKey($key, $value = null)
    {
        foreach ($this->mappers as $mapper) {
            $key = $mapper->mapKey($key, $value);
        }

        return $key;
    }
    
    /**
     * @inheritDoc
     */
    public function equals(Mapper $other): bool
    {
        if ($other === $this) {
            return true;
        }
        
        if (! $other instanceof $this) {
            return false;
        }
        
        if ($this->mapperMode !== $other->mapperMode) {
            return false;
        }
        
        if (\count($this->mappers) !== \count($other->mappers)) {
            return false;
        }
        
        for ($i = 0, $j = \count($this->mappers); $i < $j; ++$i) {
            if (!$this->mappers[$i]->equals($other->mappers[$i])) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * @inheritDoc
     */
    public function inMode(int $mapperMode): Mapper
    {
        $mapperMode = OperatingMode::get($mapperMode);
        
        if ($mapperMode === $this->mapperMode) {
            return $this;
        }
        
        if ($mapperMode === MapperMode::KEY_TO_VALUE) {
            $headMode = MapperMode::KEY_TO_VALUE;
            $tailMode = MapperMode::VALUE_TO_VALUE;
        } elseif ($mapperMode === MapperMode::VALUE_TO_KEY) {
            $headMode = MapperMode::VALUE_TO_KEY;
            $tailMode = MapperMode::KEY_TO_KEY;
        } else {
            $headMode = $tailMode = $mapperMode;
        }
        
        $mappers = [];
        $isFirst = true;
        
        foreach ($this->mappers as $mapper) {
            if ($isFirst) {
                $mappers[] = $mapper->inMode($headMode);
                $isFirst = false;
            } else {
                $mappers[] = $mapper->inMode($tailMode);
            }
        }
        
        return self::createInMode($mapperMode, $mappers);
    }
    
    /**
     * @inheritDoc
     */
    public function then($next): Mapper
    {
        if ($next === $this) {
            return $this;
        }
        
        if ($next instanceof Mapper) {
            if ($next->getMode() !== $this->mapperMode) {
                throw MapperExceptionFactory::cannotStackMappersWithDifferentOperatingModes();
            }
        } else {
            $next = Mappers::getAdapter($next, $this->mapperMode);
        }
        
        $mappers = $this->mappers;
        $mappers[] = $next;
        
        return self::createInMode($this->mapperMode, $mappers);
    }
    
    /**
     * @inheritDoc
     */
    public function buildStream(iterable $stream): iterable
    {
        foreach ($this->mappers as $mapper) {
            $stream = $mapper->buildStream($stream);
        }
        
        return $stream;
    }
    
    public function getMode(): int
    {
        return $this->mapperMode;
    }
}