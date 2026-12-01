<?php

if (!defined('ABSPATH')) exit;

// Home "Testo 1" / "Testo 2": the only formatting allowed is bold.
// Anything else pasted in (spans, inline styles, links, headings, dir="ltr"…) is stripped
// when the field is saved and again when it is displayed, so old content is covered too.

const SP_BOLD_ONLY_FIELDS = ['field_home_testo_1', 'field_home_testo_2'];

// Editor toolbar with only the bold button
add_filter('acf/fields/wysiwyg/toolbars', function ($toolbars) {
    $toolbars['Solo grassetto'] = [1 => ['bold']];
    return $toolbars;
});

foreach (SP_BOLD_ONLY_FIELDS as $sp_field_key) {
    add_filter('acf/update_value/key=' . $sp_field_key, 'sp_bold_only_html', 20);
    // after ACF's own formatting (wpautop etc.), priority 10
    add_filter('acf/format_value/key=' . $sp_field_key, 'sp_bold_only_html', 20);
}

/**
 * Rebuilds the HTML as plain paragraphs whose text is either normal or <strong>.
 * Bold is recognised from <strong>, <b> and inline font-weight (600+ or "bold"),
 * so bold pasted from Word / Google Docs survives; font-weight 400 and below does not.
 */
function sp_bold_only_html($html) {
    if (!is_string($html) || trim($html) === '') return $html;

    $html = wpautop($html);

    if (!class_exists('DOMDocument')) {
        $html = preg_replace('#<(/?)b(\s[^>]*)?>#i', '<$1strong>', $html);
        return wp_kses($html, ['p' => [], 'br' => [], 'strong' => []]);
    }

    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="sp-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $doc->getElementById('sp-root');
    if (!$root) return wp_kses($html, ['p' => [], 'br' => [], 'strong' => []]);

    $blocks = [];
    $current = [];
    sp_bold_only_walk($root, false, $blocks, $current);
    $blocks[] = $current;

    $out = [];
    foreach ($blocks as $segments) {
        $p = sp_bold_only_render($segments);
        if ($p !== '') $out[] = '<p>' . $p . '</p>';
    }

    return implode("\n", $out);
}

// Collects text runs as [text, bold] segments, starting a new paragraph at each block element
function sp_bold_only_walk(DOMNode $node, $bold, array &$blocks, array &$current) {
    $block_tags = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'ul', 'ol', 'blockquote', 'section', 'article', 'table', 'tr'];

    foreach ($node->childNodes as $child) {
        if ($child->nodeType === XML_TEXT_NODE) {
            $current[] = [$child->nodeValue, $bold];
            continue;
        }
        if ($child->nodeType !== XML_ELEMENT_NODE) continue;

        $tag = strtolower($child->nodeName);

        if (in_array($tag, ['script', 'style'], true)) continue;

        if ($tag === 'br') {
            $current[] = ["\n", false];
            continue;
        }

        $child_bold = sp_bold_only_is_bold($child, $bold);

        if (in_array($tag, $block_tags, true)) {
            $blocks[] = $current;
            $current = [];
            sp_bold_only_walk($child, $child_bold, $blocks, $current);
            $blocks[] = $current;
            $current = [];
        } else {
            sp_bold_only_walk($child, $child_bold, $blocks, $current);
        }
    }
}

function sp_bold_only_is_bold(DOMElement $el, $inherited) {
    $tag = strtolower($el->nodeName);
    if ($tag === 'strong' || $tag === 'b') return true;

    $style = $el->getAttribute('style');
    if ($style && preg_match('/font-weight\s*:\s*([a-z0-9]+)/i', $style, $m)) {
        $w = strtolower($m[1]);
        if ($w === 'bold' || $w === 'bolder' || (is_numeric($w) && (int) $w >= 600)) return true;
        if ($w === 'normal' || $w === 'lighter' || is_numeric($w)) return false;
    }

    return $inherited;
}

// Merges runs of the same weight, wraps bold runs in <strong>, keeps spaces outside the tags
function sp_bold_only_render(array $segments) {
    $runs = [];
    foreach ($segments as [$text, $bold]) {
        $text = str_replace("\xC2\xA0", ' ', $text); // &nbsp;
        if ($text === "\n") {
            $runs[] = ["\n", null];
            continue;
        }
        $text = preg_replace('/\s+/u', ' ', $text);
        if ($text === '') continue;

        $last = count($runs) - 1;
        if ($last >= 0 && $runs[$last][1] === $bold) {
            $runs[$last][0] .= $text;
        } else {
            $runs[] = [$text, $bold];
        }
    }

    $html = '';
    foreach ($runs as [$text, $bold]) {
        if ($bold === null) {
            $html .= '<br>';
            continue;
        }
        if (!$bold || trim($text) === '') {
            $html .= htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8');
            continue;
        }
        preg_match('/^(\s*)(.*?)(\s*)$/us', $text, $m);
        $html .= $m[1] . '<strong>' . htmlspecialchars($m[2], ENT_NOQUOTES, 'UTF-8') . '</strong>' . $m[3];
    }

    // no spaces or line breaks at the paragraph's edges, no double spaces
    $html = preg_replace('/^(\s|<br>)+|(\s|<br>)+$/u', '', $html);
    return preg_replace('/ {2,}/', ' ', $html);
}
