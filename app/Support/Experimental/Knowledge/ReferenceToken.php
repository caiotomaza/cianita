<?php

namespace App\Support\Experimental\Knowledge;

use League\CommonMark\Node\Inline\AbstractInline;

/** Nó de análise sem renderizador; jamais usado pelo preview ativo. */
final class ReferenceToken extends AbstractInline
{
    public function __construct(public readonly string $kind, public readonly string $value)
    {
        parent::__construct();
    }
}
