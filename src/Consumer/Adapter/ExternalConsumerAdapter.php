<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Consumer\Adapter;

use FiiSoft\Jackdaw\Consumer\Consumer;
use FiiSoft\Jackdaw\Published\ConsumerApi;

final class ExternalConsumerAdapter implements Consumer
{
    private ConsumerApi $consumer;
    
    public function __construct(ConsumerApi $consumer)
    {
        $this->consumer = $consumer;
    }
    
    public function consume($value, $key): void
    {
        $this->consumer->consume($value, $key);
    }
    
    public function buildStream(iterable $stream): iterable
    {
        foreach ($stream as $key => $value) {
            $this->consumer->consume($value, $key);
            
            yield $key => $value;
        }
    }
}