<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Reducer\Internal;

use FiiSoft\Jackdaw\Reducer\Reducer;

abstract class StatelessReducer implements Reducer
{
    final public function equals(Reducer $other): bool
    {
        return $other instanceof $this;
    }
}