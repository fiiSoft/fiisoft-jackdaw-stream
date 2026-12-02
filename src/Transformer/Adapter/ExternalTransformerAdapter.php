<?php declare(strict_types=1);

namespace FiiSoft\Jackdaw\Transformer\Adapter;

use FiiSoft\Jackdaw\Published\TransformerApi;
use FiiSoft\Jackdaw\Transformer\Transformer;

final class ExternalTransformerAdapter implements Transformer
{
    private TransformerApi $transformer;
    
    public function __construct(TransformerApi $transformer)
    {
        $this->transformer = $transformer;
    }
    
    /**
     * @inheritDoc
     */
    public function transform($value, $key)
    {
        return $this->transformer->transform($value, $key);
    }
}