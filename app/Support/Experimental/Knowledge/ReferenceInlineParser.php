<?php

namespace App\Support\Experimental\Knowledge;

use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

/** Subconjunto experimental: não interpreta embeds, fragmentos ou plugins. */
final class ReferenceInlineParser implements InlineParserInterface
{
    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::regex('\[\[[^\[\]\r\n]{1,512}\]\]|#[\p{L}\p{N}_][\p{L}\p{M}\p{N}_\/-]{0,127}(?![\p{L}\p{M}\p{N}_\/-])');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $match = $inlineContext->getFullMatch();
        $cursor = $inlineContext->getCursor();
        $previous = $cursor->peek(-1);
        if (str_starts_with($match, '#')) {
            if ($previous !== null && preg_match('/\s/u', $previous) !== 1) {
                return false;
            }
            $kind = 'tag';
            $value = substr($match, 1);
        } else {
            if (in_array($previous, ['!', '[', '\\'], true)) {
                return false;
            }
            $kind = 'wiki';
            $parts = explode('|', substr($match, 2, -2));
            if (count($parts) > 2 || $parts[0] === '' || (isset($parts[1]) && $parts[1] === '')) {
                return false;
            }
            $value = $parts[0];
        }
        $cursor->advanceBy($inlineContext->getFullMatchLength());
        $inlineContext->getContainer()->appendChild(new ReferenceToken($kind, $value));

        return true;
    }
}
