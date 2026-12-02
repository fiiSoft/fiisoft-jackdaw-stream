<?php declare(strict_types=1);

namespace FiiSoft\Test\Helper;

use PHPUnit\Framework\Assert;

final class ApiTester extends Assert
{
    private static ?bool $isPHP85 = null;
    
    public static function examinePublishedApi(array $specification): void
    {
        $refl = new \ReflectionClass($specification['sut']);
        unset($specification['sut']);
        
        $specification = self::prepareSpecification($specification);
        
        //check extends
        self::assertSame($specification['isInterface'], $refl->isInterface(), 'Checking is interface');
        
        if (!empty($specification['extends'])) {
            if (!$specification['isInterface']) {
                $parentClass = $refl->getParentClass();
                if ($parentClass !== false) {
                    $key = \array_search(
                        $parentClass->getName(),
                        \array_map(static fn(string $cls): string => \ltrim($cls, '\\'), $specification['extends']),
                        true
                    );
                    
                    if ($key !== false) {
                        unset($specification['extends'][$key]);
                    } else {
                        self::fail('Parent class '.$parentClass->getName().' not found on extends list');
                    }
                }
            }
            
            foreach ($specification['extends'] as $requiredAbstract) {
                self::assertTrue(
                    $refl->implementsInterface($requiredAbstract),
                    'Checking if interface '.$requiredAbstract.' is implemented'
                );
            }
        }
        
        unset($specification['extends'], $specification['isInterface']);
        
        //check constants
        $constants = $specification['constants'];
        unset($specification['constants']);
        
        self::assertCount(\count($constants), $refl->getConstants(), 'Checking number of constants');
        self::assertSame($constants, $refl->getConstants(), 'Checking constants');
        
        //check methods
        $publicMethods = self::getPublicMethods($refl);
        $expectedNumOfMethods = self::countNumOfMethods($specification);
        
        if (\count($publicMethods) !== $expectedNumOfMethods) {
            self::assertSame(
                self::extratNamesOfMethod($specification),
                self::getNamesOfMethod($publicMethods),
                'Checking public methods'
            );
        }
        
        $numOfCheckedMethods = 0;
        
        foreach ($publicMethods as $method) {
            $spec = self::findSpecForMethod($method, $specification);
            if (empty($spec)) {
                continue;
            }
            
            $message = 'Checking method '.$method->getName();
            
            self::assertTrue($method->isPublic(), $message);
            self::assertSame($spec['static'], $method->isStatic(), $message);
            
            //check method's return type
            if (isset($spec['type'])) {
                if (\mb_strpos($spec['type'], '|')) {
                    self::assertNull($method->getReturnType(), $message);
                    self::assertSame($spec['type'], self::getReturnDocComment($method));
                } else {
                    self::assertNotNull($method->getReturnType(), $message);
                    
                    $methodType = $spec['type'];
                    
                    if (\strncmp($methodType, '?', 1) === 0) {
                        $methodType = \substr($methodType, 1);
                        $allowsNull = true;
                    } else {
                        $allowsNull = false;
                    }
                    
                    self::assertSame($allowsNull, $method->getReturnType()->allowsNull(), $message);
                    
                    if ($spec['type'] !== 'self' || !self::isPHP85()) {
                        self::assertSame(\ltrim($methodType, '\\'), $method->getReturnType()->getName(), $message);
                    }
                }
            } else {
                self::assertNull($method->getReturnType(), $message);
            }
            
            self::assertSame(\count($spec['params']), $method->getNumberOfParameters(), $message);
            
            //check method's parameters
            foreach ($spec['params'] as $num => $param) {
                $methodParam = $method->getParameters()[$num];
                $message = 'Checking param '.$methodParam->getName().' of method '.$method->getName();
                
                self::assertSame(!empty($param['var']), $methodParam->isVariadic(), $message);
                
                if (isset($param['type'])) {
                    $paramType = $param['type'];
                    $allowsNull = true;
                    
                    $isTypeArray = \mb_strpos($paramType, 'array<') === 0 || \mb_strpos($paramType, '[]') !== false;
                    if ($isTypeArray || $paramType === 'resource' || \mb_strpos($paramType, '|')) {
                        if ($isTypeArray) {
                            if ($methodParam->getType() !== null) {
                                self::assertSame('array', $methodParam->getType()->getName(), $message);
                                $allowsNull = false;
                            }
                        } else {
                            self::assertNull($methodParam->getType(), $message);
                        }
                        
                        self::assertSame($paramType, self::getParamDocComment($method, $num), $message);
                    } else {
                        if (\strncmp($paramType, '?', 1) === 0) {
                            $paramType = \substr($paramType, 1);
                        } elseif ($paramType !== 'any') {
                            $allowsNull = false;
                        }
                        
                        if ($paramType === 'any') {
                            self::assertNull($methodParam->getType(), $message);
                        } else {
                            self::assertNotNull($methodParam->getType(), $message);
                            self::assertSame(\ltrim($paramType, '\\'), $methodParam->getType()->getName(), $message);
                        }
                    }
                    
                    self::assertSame($allowsNull, $methodParam->allowsNull(), $message);
                } else {
                    self::assertNull($methodParam->getType(), $message);
                }
                
                if ($param['ref'] ?? false) {
                    self::assertTrue($methodParam->isPassedByReference());
                }
                
                self::assertSame(
                    \array_key_exists('def', $param),
                    $methodParam->isDefaultValueAvailable(),
                    $message
                );
                
                if (\array_key_exists('def', $param)) {
                    self::assertSame($param['def'], $methodParam->getDefaultValue(), $message);
                }
            }
            
            ++$numOfCheckedMethods;
        }
        
        self::assertSame($expectedNumOfMethods, $numOfCheckedMethods);
    }
    
    /**
     * @param \ReflectionMethod[] $methods
     */
    private static function getNamesOfMethod(array $methods): array
    {
        $names = \array_map(static fn(\ReflectionMethod $method): string => $method->getName(), $methods);
        \sort($names, \SORT_REGULAR);
        
        return $names;
    }
    
    private static function extratNamesOfMethod(array $specification): array
    {
        $names = [];
        
        foreach ($specification as $spec) {
            foreach ($spec['methods'] as $method) {
                $names[] = $method;
            }
        }
        
        \sort($names, \SORT_REGULAR);
        
        return $names;
    }
    
    private static function findSpecForMethod(\ReflectionMethod $method, array $specification): array
    {
        foreach ($specification as $spec) {
            if (\in_array($method->getName(), $spec['methods'], true)) {
                return $spec;
            }
        }
        
        return [];
    }
    
    /**
     * @return \ReflectionMethod[]
     */
    private static function getPublicMethods(\ReflectionClass $refl): array
    {
        return \array_filter(
            $refl->getMethods(),
            static fn(\ReflectionMethod $method): bool => !$method->isConstructor() && $method->isPublic()
        );
    }
    
    private static function getParamDocComment(\ReflectionMethod $method, int $paramNum): string
    {
        $nameOfParam = $method->getParameters()[$paramNum]->getName();
        $pattern = '/@param (?P<paramComm>[\p{L}\s\[\]:\(\),<>\\\|]+) (\.\.\.)?\$'.$nameOfParam.'/u';
        
        if (\preg_match($pattern, $method->getDocComment() ?: '', $matches)) {
            return $matches['paramComm'];
        }
        
        return '';
    }
    
    private static function getReturnDocComment(\ReflectionMethod $method): string
    {
        if (\preg_match('/@return (?P<returnComm>[\p{L},<>\\\|]+)\s/u', $method->getDocComment() ?: '', $matches)) {
            return $matches['returnComm'];
        }
        
        return '';
    }
    
    private static function prepareSpecification(array $specification): array
    {
        if (isset($specification['allStatic'])) {
            $isStatic = $specification['allStatic'];
            unset($specification['allStatic']);
        } else {
            $isStatic = false;
        }
        
        if (isset($specification['defaultType'])) {
            $defaultType = $specification['defaultType'];
            unset($specification['defaultType']);
        } else {
            $defaultType = null;
        }
        
        if (isset($specification['isInterface'])) {
            $isInterface = $specification['isInterface'];
            unset($specification['isInterface']);
        } else {
            $isInterface = false;
        }
        
        if (isset($specification['extends'])) {
            if (\is_array($specification['extends'])) {
                $extends = $specification['extends'];
            } else {
                $extends = [$specification['extends']];
            }
            unset($specification['extends']);
        } else {
            $extends = [];
        }
        
        if (isset($specification['constants'])) {
            $constants = $specification['constants'];
            unset($specification['constants']);
        } else {
            $constants = [];
        }
        
        if (isset($specification['methods'])) {
            $methods = $specification['methods'];
            unset($specification['methods']);
            
            foreach ($methods as $methodName => $methodSpec) {
                if (\is_string($methodSpec)) {
                    if (\is_int($methodName)) {
                        $methodName = $methodSpec;
                        $methodSpec = [];
                    } elseif (\is_string($methodName)) {
                        $methodSpec = ['type' => $methodSpec];
                    }
                } elseif (\is_array($methodSpec)
                    && !isset($methodSpec['params'])
                    && !isset($methodSpec['type'])
                    && !isset($methodSpec['static'])
                ) {
                    $methodSpec['params'] = $methodSpec;
                }
                
                $specification[] = [
                    'methods' => [$methodName],
                    'type' => $methodSpec['type'] ?? $defaultType,
                    'params' => $methodSpec['params'] ?? [],
                    'static' => $methodSpec['static'] ?? $isStatic,
                ];
            }
        }
        
        foreach ($specification as &$spec) {
            if (!isset($spec['static'])) {
                $spec['static'] = $isStatic;
            }
            
            if (!isset($spec['type'])) {
                $spec['type'] = $defaultType;
            }
            
            if (isset($spec['params'])) {
                foreach ($spec['params'] as $key => $param) {
                    if (\is_string($param)) {
                        if ($param === 'any') {
                            $spec['params'][$key] = [];
                        } else {
                            $spec['params'][$key] = ['type' => $param];
                        }
                    }
                }
            } else {
                $spec['params'] = [];
            }
        }
        
        unset($spec);
        
        $specification['isInterface'] = $isInterface;
        $specification['constants'] = $constants;
        $specification['extends'] = $extends;
        
        return $specification;
    }
    
    private static function countNumOfMethods(array $specifications): int
    {
        return \array_sum(\array_map(static fn(array $spec): int => \count($spec['methods']), $specifications));
    }
    
    private static function isPHP85(): bool
    {
        if (self::$isPHP85 === null) {
            self::$isPHP85 = \version_compare(\PHP_VERSION, '8.5.0') >= 0;
        }
        
        return self::$isPHP85;
    }
}