<?php

namespace App\Http\Controllers;

use App\Models\Page;

/**
 * Public web pages: privacy policy, terms, help (login ke baghair).
 * Content plain text hai; yahan blocks mein tod kar headings / lists / paragraphs banate hain.
 */
class PageController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)->where('status', true)->firstOrFail();

        $others = Page::where('status', true)->where('id', '!=', $page->id)->orderBy('title')->get(['slug', 'title']);

        return view('pages.show', [
            'page'   => $page,
            'blocks' => $this->blocks((string) $page->content),
            'others' => $others,
        ]);
    }

    /**
     * Blank line se alag kiye hue blocks:
     *  - "1. Heading" (akeli line, full stop ke baghair) => heading
     *  - akeli line jo "?" pe khatam ho => question (Help FAQ)
     *  - har line "- " ya "• " se shuru => list
     *  - baqi => paragraph
     */
    private function blocks(string $content): array
    {
        $content = trim(str_replace(["\r\n", "\r"], "\n", $content));
        if ($content === '') {
            return [];
        }

        $blocks = [];
        foreach (preg_split('/\n\s*\n/', $content) as $raw) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $raw)), fn ($l) => $l !== ''));
            if (!$lines) {
                continue;
            }

            if (count($lines) === 1 && mb_strlen($lines[0]) <= 90 && preg_match('/^\d+\.\s+\S.*[^.]$/u', $lines[0])) {
                $blocks[] = ['type' => 'heading', 'text' => $lines[0]];
            } elseif (count($lines) === 1 && mb_strlen($lines[0]) <= 160 && str_ends_with($lines[0], '?')) {
                $blocks[] = ['type' => 'question', 'text' => $lines[0]];
            } elseif (collect($lines)->every(fn ($l) => preg_match('/^[-•]\s+/u', $l))) {
                $blocks[] = ['type' => 'list', 'items' => array_map(fn ($l) => preg_replace('/^[-•]\s+/u', '', $l), $lines)];
            } else {
                $blocks[] = ['type' => 'paragraph', 'lines' => $lines];
            }
        }

        return $blocks;
    }
}
