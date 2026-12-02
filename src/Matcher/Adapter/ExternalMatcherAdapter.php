<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Matcher\Adapter;

use FiiSoft\Jackdaw\Matcher\Matcher;
use FiiSoft\Jackdaw\Published\MatcherApi;

final class ExternalMatcherAdapter implements Matcher
{
    private MatcherApi $matcher;
    
    public function __construct(MatcherApi $matcher)
    {
        $this->matcher = $matcher;
    }
    
    /**
     * @inheritDoc
     */
    public function matches($value1, $value2, $key1 = null, $key2 = null): bool
    {
        return $this->matcher->matches($value1, $value2, $key1, $key2);
    }
    
    public function equals(Matcher $other): bool
    {
        return $other === $this || $other instanceof $this && $other->matcher === $this->matcher;
    }
}