<?php

namespace App\Support\Experimental\Knowledge;

use League\CommonMark\Node\Inline\AbstractInline;

/** Nó de referência; análise e prévia usam parsers separados. */
final class ReferenceToken extends AbstractInline
{
    public function __construct(public readonly string $kind, public readonly string $value)
    {
        parent::__construct();
    }
}
