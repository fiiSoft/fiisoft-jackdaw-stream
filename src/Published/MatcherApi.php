<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Published;

use FiiSoft\Jackdaw\Matcher\MatcherReady;

interface MatcherApi extends MatcherReady
{
    /**
     * @param mixed $value1
     * @param mixed $value2
     * @param mixed $key1
     * @param mixed $key2
     */
    public function matches($value1, $value2, $key1, $key2): bool;
}