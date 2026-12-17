<?php

namespace App\Support\Experimental\Knowledge;

use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/** Marcador intermediário; somente o allowlist do preview pode emitir elementos ativos. */
final class AttachmentTokenRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        if (! $node instanceof ReferenceToken) {
            throw new \LogicException('Token inválido.');
        }

        return '<span data-cianita-attachment="'.htmlspecialchars($node->value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" data-cianita-kind="'.(in_array($node->kind, ['embed', 'document', 'wiki'], true) ? $node->kind : 'wiki').'"></span>';
    }
}
