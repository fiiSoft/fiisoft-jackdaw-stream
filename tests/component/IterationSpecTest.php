<?php declare(strict_types=1);

namespace FiiSoft\Test\Jackdaw;

use FiiSoft\Jackdaw\Exception\InvalidParamException;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\IterationParams;
use FiiSoft\Jackdaw\Operation\Internal\ItemIterator\IterationSpec;
use PHPUnit\Framework\TestCase;

final class IterationSpecTest extends TestCase
{
    public function test_iterationParams_empty(): void
    {
        $this->checkParams(IterationParams::empty(), false, false, 1, 0);
    }
    
    public function test_iterationParams_normal(): void
    {
        $this->checkParams(IterationParams::normal(), false, true, 0, 0);
    }
    
    public function test_iterationParams_forward(): void
    {
        $this->checkParams(IterationParams::forward(1, 3), false, false, 1, 3);
    }
    
    public function test_iterationParams_backward(): void
    {
        $this->checkParams(IterationParams::backward(3, 1), true, false, 3, 1);
    }
    
    private function checkParams(IterationParams $params, bool $isReversed, bool $isNormal, int $first, int $last): void
    {
        self::assertSame($isReversed, $params->isReversed);
        self::assertSame($isNormal, $params->isNormal);
        self::assertSame($first, $params->first);
        self::assertSame($last, $params->last);
    }
    
    public function test_it_throw_exception_when_param_skip_is_less_than_zero(): void
    {
        $this->expectExceptionObject(InvalidParamException::describe('skip', -1));
        
        $this->spec(false, -1);
    }
    
    public function test_iterationSpec_forward_empty_data(): void
    {
        $this->checkSpec($this->spec(), [], IterationParams::empty());
    }
    
    public function test_iterationSpec_forward_normal(): void
    {
        $this->checkSpec($this->spec(), [1], IterationParams::normal());
    }
    
    public function test_iterationSpec_forward_skip_1(): void
    {
        $this->checkSpec($this->spec(false, 1), [1, 2, 3, 4], IterationParams::forward(1, 3));
    }
    
    public function test_iterationSpec_forward_skip_2(): void
    {
        $this->checkSpec($this->spec(false, 4), [1, 2, 3, 4], IterationParams::empty());
    }
    
    public function test_iterationSpec_forward_skip_3(): void
    {
        $this->checkSpec($this->spec(false, 5), [1, 2, 3, 4], IterationParams::empty());
    }
    
    public function test_iterationSpec_forward_limit_0(): void
    {
        $this->checkSpec($this->spec(false, 0, 0), [], IterationParams::empty());
    }
    
    public function test_iterationSpec_forward_limit_1(): void
    {
        $this->checkSpec($this->spec(false, 0, 3), [1, 2, 3, 4], IterationParams::forward(0, 2));
    }
    
    public function test_iterationSpec_forward_limit_2(): void
    {
        $this->checkSpec($this->spec(false, 0, 1), [1, 2, 3, 4], IterationParams::forward(0, 0));
    }
    
    public function test_iterationSpec_forward_limit_3(): void
    {
        $this->checkSpec($this->spec(false, 0, 4), [1, 2, 3, 4], IterationParams::normal());
    }
    
    public function test_iterationSpec_forward_limit_4(): void
    {
        $this->checkSpec($this->spec(false, 0, 10), [1, 2, 3, 4], IterationParams::normal());
    }
    
    public function test_iterationSpec_forward_skip_limit_1(): void
    {
        $this->checkSpec($this->spec(false, 1, 2), [1, 2, 3, 4], IterationParams::forward(1, 2));
    }
    
    public function test_iterationSpec_forward_skip_limit_2(): void
    {
        $this->checkSpec($this->spec(false, 2, 2), [1, 2, 3, 4], IterationParams::forward(2, 3));
    }
    
    public function test_iterationSpec_forward_skip_limit_3(): void
    {
        $this->checkSpec($this->spec(false, 3, 2), [1, 2, 3, 4], IterationParams::forward(3, 3));
    }
    
    public function test_iterationSpec_backward(): void
    {
        $this->checkSpec($this->spec(true), [1, 2, 3, 4], IterationParams::backward(3, 0));
    }
    
    public function test_iterationSpec_backward_skip_1(): void
    {
        $this->checkSpec($this->spec(true, 1), [1, 2, 3, 4], IterationParams::backward(2, 0));
    }
    
    public function test_iterationSpec_backward_skip_2(): void
    {
        $this->checkSpec($this->spec(true, 4), [1, 2, 3, 4], IterationParams::empty());
    }
    
    public function test_iterationSpec_backward_limit_1(): void
    {
        $this->checkSpec($this->spec(true, 0, 2), [1, 2, 3, 4], IterationParams::backward(3, 2));
    }
    
    public function test_iterationSpec_backward_limit_2(): void
    {
        $this->checkSpec($this->spec(true, 0, 10), [1, 2, 3, 4], IterationParams::backward(3, 0));
    }
    
    public function test_iterationSpec_backward_limit_3(): void
    {
        $this->checkSpec($this->spec(true, 0, 0), [1, 2, 3, 4], IterationParams::empty());
    }
    
    public function test_iterationSpec_backward_skip_limit_1(): void
    {
        $this->checkSpec($this->spec(true, 1, 2), [1, 2, 3, 4], IterationParams::backward(2, 1));
    }
    
    public function test_iterationSpec_backward_skip_limit_2(): void
    {
        $this->checkSpec($this->spec(true, 2, 5), [1, 2, 3, 4], IterationParams::backward(1, 0));
    }
    
    public function test_iterationSpec_throws_exception_when_number_of_elements_is_invalid(): void
    {
        $this->expectExceptionObject(InvalidParamException::describe('numOfElements', -1));
        
        $this->spec()->computeIterationParams(-1);
    }
    
    private function spec(bool $reverse = false, int $skip = 0, int $limit = -1): IterationSpec
    {
        return new IterationSpec($reverse, $skip, $limit);
    }
    
    private function checkSpec(IterationSpec $spec, array $data, IterationParams $expected): void
    {
        self::assertEquals($expected, $spec->computeIterationParams(\count($data)));
    }
}