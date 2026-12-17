<?php

namespace App\Support\Experimental\Knowledge;

use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

/** Reconhece sintaxe wiki sem interpretar URLs ou conceder acesso. */
final class AttachmentInlineParser implements InlineParserInterface
{
    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::regex('!?\[\[[^\[\]\r\n]{1,1024}\]\]');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $match = $inlineContext->getFullMatch();
        $embed = str_starts_with($match, '!');
        $parts = explode('|', substr($match, $embed ? 3 : 2, -2));
        if (count($parts) > 2 || $parts[0] === '' || (isset($parts[1]) && $parts[1] === '')) {
            return false;
        }
        $cursor = $inlineContext->getCursor();
        if (in_array($cursor->peek(-1), ['!', '[', '\\'], true)) {
            return false;
        }
        $cursor->advanceBy($inlineContext->getFullMatchLength());
        $inlineContext->getContainer()->appendChild(new ReferenceToken($embed ? 'embed' : (AttachmentReferenceIndex::isDocument($parts[0]) ? 'document' : 'wiki'), substr($match, $embed ? 3 : 2, -2)));

        return true;
    }
}
