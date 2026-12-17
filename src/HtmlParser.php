<?php

namespace App;

use Symfony\Component\DomCrawler\Crawler;

class HtmlParser
{
    private const MAX_FIELD_LENGTH = 200;
    private Crawler $crawler;

    public function __construct(string $html)
    {
        $this->crawler = new Crawler();
        $this->crawler->addHtmlContent($html, 'UTF-8');
    }

    public function parse(): array
    {
        $title = $this->crawler->filter('title')->text('');
        $h1 = $this->crawler->filter('h1')->text('');
        $description = $this->crawler
        ->filter('meta[name]')
            ->reduce(
                fn (Crawler $node) => strtolower($node->attr('name')) === 'description'
            )
            ->first()
            ->attr('content', '');

        return [
            'title' => $this->truncateAtWordBoundary($title, self::MAX_FIELD_LENGTH),
            'h1' => $this->truncateAtWordBoundary($h1, self::MAX_FIELD_LENGTH),
            'description' => $this->truncateAtWordBoundary($description, self::MAX_FIELD_LENGTH)
        ];
    }

    private function truncateAtWordBoundary(string $text, int $maxLength, string $suffix = '...'): string
    {
        if (mb_strlen($text, 'UTF-8') <= $maxLength) {
            return $text;
        }

        $contentLength = $maxLength - mb_strlen($suffix, 'UTF-8');

        if ($contentLength <= 0) {
            return mb_substr($text, 0, $maxLength, 'UTF-8');
        }

        $truncatedText = mb_substr($text, 0, $contentLength, 'UTF-8');
        $lastSpacePosition = mb_strrpos($truncatedText, ' ', 0, 'UTF-8');

        if ($lastSpacePosition !== false && $lastSpacePosition > 0) {
            $truncatedText = mb_substr($truncatedText, 0, $lastSpacePosition, 'UTF-8');
        }

        return rtrim($truncatedText) . $suffix;
    }
}
