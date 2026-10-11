<?php

namespace Pilot\Laravel\Support;

class RichText
{
    /**
     * True when link text has no meaningful characters (spaces, NBSP, zero-width, &nbsp; entities).
     */
    public static function isBlankLinkText(string $text): bool
    {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\s\x{00A0}\x{2000}-\x{200B}\x{202F}\x{205F}\x{3000}\x{FEFF}]+/u', '', $decoded);

        return $normalized === null || $normalized === '';
    }

    private string $html = '';

    public static function render(mixed $richtext): string
    {
        if (is_string($richtext)) {
            return $richtext;
        }
        if (empty($richtext) || ! isset($richtext['content'])) {
            return '';
        }

        $instance = new self;

        return $instance->parseContent($richtext);
    }

    private function escapedUrl(mixed $value, string $fallback = '#'): string
    {
        $url = trim((string) $value);
        if (preg_match('/^(?:javascript|vbscript|data):/i', preg_replace('/[\x00-\x20]+/', '', $url))) {
            $url = $fallback;
        }

        return htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function parseContent($richtext)
    {
        if (empty($richtext) || ! isset($richtext['content'])) {
            return '';
        }

        foreach ($richtext['content'] as $block) {
            $this->parseBlock($block);
        }

        return $this->html;
    }

    private function parseBlock($block)
    {
        switch ($block['type']) {
            case 'paragraph':
                $this->renderParagraph($block);
                break;

            case 'heading':
                $this->renderHeading($block);
                break;

            case 'bullet_list':
                $this->renderList($block, 'ul');
                break;

            case 'ordered_list':
                $this->renderList($block, 'ol');
                break;

            case 'code_block':
                $this->renderCodeBlock($block);
                break;

            case 'image':
                $this->renderBlockImage($block);
                break;

            case 'horizontal_rule':
                $this->html .= '<hr>';
                break;

            case 'blockquote':
                $this->renderBlockquote($block);
                break;

            case 'table':
                $this->renderTable($block);
                break;
            case 'text':
                $this->renderText($block);
                break;
        }
    }

    private function parseInlineContent($content)
    {
        switch ($content['type']) {
            case 'text':
                $this->renderText($content);
                break;
            case 'link':
                $this->renderLink($content);
                break;
            case 'bold':
                $this->renderWrappedContent($content, 'strong');
                break;
            case 'italic':
                $this->renderWrappedContent($content, 'em');
                break;
            case 'code':
                $this->renderInlineCode($content);
                break;
            case 'strike':
                $this->renderWrappedContent($content, 'del');
                break;
            case 'underline':
                $this->renderWrappedContent($content, 'u');
                break;
            case 'superscript':
                $this->renderWrappedContent($content, 'sup');
                break;
            case 'subscript':
                $this->renderWrappedContent($content, 'sub');
                break;
            case 'image':
                $this->renderImage($content);
                break;
            case 'anchor':
                $this->renderAnchor($content);
                break;
        }
    }

    private function renderInlineCode($content)
    {
        if (isset($content['content'][0]['text'])) {
            $text = $content['content'][0]['text'];
            if (stripos($text, '<iframe') !== false ||
                stripos($text, '<div') !== false ||
                stripos($text, '<script') !== false) {
                $this->html .= $text;
            } else {
                $this->html .= '<code>'.htmlspecialchars($text).'</code>';
            }
        }
    }

    private function renderLink($content)
    {

        $target = htmlspecialchars((string) ($content['attrs']['target'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = htmlspecialchars((string) ($content['attrs']['id'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $href = $this->escapedUrl($content['attrs']['href'] ?? '#');
        $target = isset($content['attrs']['target']) ? " target=\"{$target}\"" : '';
        $id = isset($content['attrs']['id']) ? " id=\"{$id}\"" : '';
        $this->html .= "<a href=\"{$href}\"{$target}{$id}>";
        if (isset($content['content'])) {
            foreach ($content['content'] as $innerContent) {
                $this->parseInlineContent($innerContent);
            }
        }
        $this->html .= '</a>';
    }

    private function renderWrappedContent($content, $tag)
    {
        $this->html .= "<{$tag}>";
        if (isset($content['content'])) {
            foreach ($content['content'] as $innerContent) {
                $this->parseInlineContent($innerContent);
            }
        }
        $this->html .= "</{$tag}>";
    }

    private function renderHeading($block)
    {
        $level = max(1, min(6, (int) ($block['attrs']['level'] ?? 1)));
        $this->html .= "<h{$level} class='h{$level}'>";
        if (isset($block['content'])) {
            foreach ($block['content'] as $content) {
                $this->parseInlineContent($content);
            }
        }
        $this->html .= "</h{$level}>";
    }

    private function renderList($block, $type)
    {
        $this->html .= "<{$type}>";
        if (isset($block['content'])) {
            foreach ($block['content'] as $item) {
                $this->html .= '<li>';
                if (isset($item['content'])) {
                    foreach ($item['content'] as $paragraph) {
                        if (isset($paragraph['content'])) {
                            foreach ($paragraph['content'] as $content) {
                                $this->parseInlineContent($content);
                            }
                        }
                    }
                }
                $this->html .= '</li>';
            }
        }
        $this->html .= "</{$type}>";
    }

    private function renderCodeBlock($block)
    {
        if (isset($block['content']) && ! empty($block['content'])) {
            $content = $block['content'][0]['text'] ?? '';

            $this->html .= $content;
        }
    }

    private function renderText($content)
    {
        $text = $content['text'] ?? '';

        if (isset($content['marks']) && ! empty($content['marks'])) {
            $openTags = [];
            $closeTags = [];

            foreach ($content['marks'] as $mark) {
                switch ($mark['type']) {
                    case 'bold':
                        $openTags[] = '<strong>';
                        $closeTags[] = '</strong>';
                        break;
                    case 'italic':
                        $openTags[] = '<em>';
                        $closeTags[] = '</em>';
                        break;
                    case 'strike':
                        $openTags[] = '<del>';
                        $closeTags[] = '</del>';
                        break;
                    case 'underline':
                        $openTags[] = '<u>';
                        $closeTags[] = '</u>';
                        break;
                    case 'superscript':
                        $openTags[] = '<sup>';
                        $closeTags[] = '</sup>';
                        break;
                    case 'subscript':
                        $openTags[] = '<sub>';
                        $closeTags[] = '</sub>';
                        break;
                    case 'textStyle':
                        break;
                    case 'link':
                        // Whitespace/nbsp-only linked text creates empty anchors (Siteimprove).
                        if (self::isBlankLinkText($text)) {
                            break;
                        }
                        $target = htmlspecialchars((string) ($mark['attrs']['target'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $id = htmlspecialchars((string) ($mark['attrs']['id'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $href = $this->escapedUrl($mark['attrs']['href'] ?? '#');
                        $target = isset($mark['attrs']['target']) ? " target=\"{$target}\"" : '';
                        $id = isset($mark['attrs']['id']) ? " id=\"{$id}\"" : '';
                        $ariaLabel = ' aria-label="'.htmlspecialchars($text).'"';
                        $openTags[] = "<a href=\"{$href}\"{$target}{$id}{$ariaLabel}>";
                        $closeTags[] = '</a>';
                        break;
                    case 'anchor':
                        $id = htmlspecialchars((string) ($mark['attrs']['id'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $id = isset($mark['attrs']['id']) ? " id=\"{$id}\"" : '';
                        $openTags[] = "<span{$id}>";
                        $closeTags[] = '</span>';
                        break;
                }
            }

            $this->html .= implode('', $openTags);

            $this->html .= htmlspecialchars($text);

            $this->html .= implode('', array_reverse($closeTags));
        } else {
            $this->html .= htmlspecialchars($text);
        }
    }

    private function renderImage($content)
    {

        $title = htmlspecialchars((string) ($content['attrs']['title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $width = htmlspecialchars((string) ($content['attrs']['width'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $height = htmlspecialchars((string) ($content['attrs']['height'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (isset($content['attrs'])) {
            $src = $this->escapedUrl($content['attrs']['src'] ?? '', '');
            $alt = htmlspecialchars((string) ($content['attrs']['alt'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $title = isset($content['attrs']['title']) ? " title=\"{$title}\"" : '';
            $width = isset($content['attrs']['width']) ? " width=\"{$width}\"" : '';
            $height = isset($content['attrs']['height']) ? " height=\"{$height}\"" : '';

            $this->html .= "<img src=\"{$src}\" alt=\"{$alt}\"{$title}{$width}{$height}>";
        }
    }

    private function renderBlockImage($block)
    {

        $title = htmlspecialchars((string) ($block['attrs']['title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $width = htmlspecialchars((string) ($block['attrs']['width'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $height = htmlspecialchars((string) ($block['attrs']['height'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $caption = htmlspecialchars((string) ($block['attrs']['caption'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (isset($block['attrs'])) {
            $src = $this->escapedUrl($block['attrs']['src'] ?? '', '');
            $alt = htmlspecialchars((string) ($block['attrs']['alt'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $title = isset($block['attrs']['title']) ? " title=\"{$title}\"" : '';
            $width = isset($block['attrs']['width']) ? " width=\"{$width}\"" : '';
            $height = isset($block['attrs']['height']) ? " height=\"{$height}\"" : '';

            $this->html .= '<figure>';
            $this->html .= "<img src=\"{$src}\" alt=\"{$alt}\"{$title}{$width}{$height}>";

            if (isset($block['attrs']['caption'])) {
                $this->html .= "<figcaption>{$caption}</figcaption>";
            }

            $this->html .= '</figure>';
        }
    }

    private function renderParagraph($block)
    {

        $style = '';
        if (isset($block['attrs'])) {
            if (isset($block['attrs']['textAlign'])) {
                $alignment = $block['attrs']['textAlign'];
                if (in_array($alignment, ['left', 'right', 'center', 'justify'], true)) {
                    $style .= 'text-align: '.$alignment.';';
                }
            }
        }

        $styleAttr = ! empty($style) ? " style=\"{$style}\"" : '';

        $this->html .= "<p{$styleAttr}>";
        if (isset($block['content'])) {
            foreach ($block['content'] as $content) {
                $this->parseInlineContent($content);
            }
        }
        $this->html .= '</p>';
    }

    private function renderBlockquote($block)
    {
        $this->html .= '<blockquote>';
        if (isset($block['content'])) {
            foreach ($block['content'] as $innerBlock) {
                if ($innerBlock['type'] === 'heading') {
                    // Convert heading to paragraph
                    $paragraphBlock = [
                        'type' => 'paragraph',
                        'content' => $innerBlock['content'] ?? [],
                    ];
                    $this->parseBlock($paragraphBlock);
                } else {
                    $this->parseBlock($innerBlock);
                }
            }
        }
        $this->html .= '</blockquote>';
    }

    private function renderTable($block)
    {
        $this->html .= '<table>';

        if (isset($block['content'])) {
            if (isset($block['content'][0]) && $block['content'][0]['type'] === 'table_row' && isset($block['attrs']['isHeaderRow']) && $block['attrs']['isHeaderRow']) {
                $this->html .= '<thead>';
                $this->renderTableRow($block['content'][0], true);
                $this->html .= '</thead>';

                if (count($block['content']) > 1) {
                    $this->html .= '<tbody>';
                    for ($i = 1; $i < count($block['content']); $i++) {
                        $this->renderTableRow($block['content'][$i], false);
                    }
                    $this->html .= '</tbody>';
                }
            } else {
                $this->html .= '<tbody>';
                foreach ($block['content'] as $row) {
                    $this->renderTableRow($row, false);
                }
                $this->html .= '</tbody>';
            }
        }

        $this->html .= '</table>';
    }

    private function renderAnchor($content)
    {

        $id = htmlspecialchars((string) ($content['attrs']['id'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = isset($content['attrs']['id']) ? " id=\"{$id}\"" : '';
        $this->html .= "<span{$id}>";
        if (isset($content['content'])) {
            foreach ($content['content'] as $innerContent) {
                $this->parseInlineContent($innerContent);
            }
        }
        $this->html .= '</span>';
    }

    private function renderTableRow($row, $isHeader)
    {
        $this->html .= '<tr>';

        if (isset($row['content'])) {
            foreach ($row['content'] as $cell) {
                $tag = $isHeader ? 'th' : 'td';

                $colspan = htmlspecialchars((string) ($cell['attrs']['colspan'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $rowspan = htmlspecialchars((string) ($cell['attrs']['rowspan'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $attrs = '';
                if (isset($cell['attrs'])) {
                    if (isset($cell['attrs']['colspan']) && $cell['attrs']['colspan'] > 1) {
                        $attrs .= " colspan=\"{$colspan}\"";
                    }
                    if (isset($cell['attrs']['rowspan']) && $cell['attrs']['rowspan'] > 1) {
                        $attrs .= " rowspan=\"{$rowspan}\"";
                    }
                }

                $this->html .= "<{$tag}{$attrs}>";

                if (isset($cell['content'])) {
                    foreach ($cell['content'] as $content) {
                        $this->parseBlock($content);
                    }
                }

                $this->html .= "</{$tag}>";
            }
        }

        $this->html .= '</tr>';
    }
}
