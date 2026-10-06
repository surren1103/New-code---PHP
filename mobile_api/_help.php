<?PHP
/*
 * Staff Help for the mobile app. The web page (staff/help.php) prints the HTML an administrator saved in pages_tb (id=1) through a rich-text
 * editor. The app never receives or renders that HTML: it is converted here into plain text blocks, so scripts, styles, iframes, forms and
 * images can never reach the phone.
 *
 * cis_help_blocks($html) returns a list of blocks:
 *   array('type' => 'heading' | 'paragraph' | 'bullet' | 'number', 'n' => int (numbered only), 'runs' => list of array('t' => text, 'b' => true, 'i' => true, 'href' => url))
 * Only http, https, mailto and tel links are kept. Colours/fonts/sizes of the editor are ignored; headings come from <h1>-<h4> or from a paragraph
 * whose whole text is bold (how the existing Help content is written).
 */
const CIS_HELP_MAX_BLOCKS = 300;
const CIS_HELP_MAX_CHARS = 60000;
const CIS_HELP_MAX_HTML = 400000;

function cis_help_safe_href($href)
{
    $href = trim((string)$href);
    if ($href === '' || strlen($href) > 500 || preg_match('/[\x00-\x1F\x7F\s]/', $href)) return null;
    return preg_match('#^(https?://[^/\s]+|mailto:[^\s@]+@[^\s@]+|tel:\+?[0-9][0-9\-\s]{3,})#i', $href) ? $href : null;
}

function cis_help_blocks($html)
{
    $html = (string)$html;
    if (strlen($html) > CIS_HELP_MAX_HTML) $html = substr($html, 0, CIS_HELP_MAX_HTML);
    if (trim($html) === '') return array();
    $prev = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $doc->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $body = $doc->getElementsByTagName('body')->item(0);
    if (!$body) return array();

    $blocks = array();
    $chars = 0;
    $runs = array();
    $kind = 'paragraph';
    $num = 0;

    $flush = function () use (&$blocks, &$runs, &$kind, &$num, &$chars) {
        // trim and merge the runs of the block that just ended
        $out = array();
        foreach ($runs as $r) {
            if ($out && ($out[count($out) - 1]['b'] ?? false) === ($r['b'] ?? false) && ($out[count($out) - 1]['i'] ?? false) === ($r['i'] ?? false) && ($out[count($out) - 1]['href'] ?? null) === ($r['href'] ?? null)) {
                $out[count($out) - 1]['t'] .= $r['t'];
            } else {
                $out[] = $r;
            }
        }
        $runs = array();
        if (!$out) return;
        $out[0]['t'] = ltrim($out[0]['t']);
        $out[count($out) - 1]['t'] = rtrim($out[count($out) - 1]['t']);
        $out = array_values(array_filter($out, function ($r) { return $r['t'] !== ''; }));
        if (!$out) return;
        $text = '';
        $allBold = true;
        foreach ($out as $r) {
            $text .= $r['t'];
            if (trim($r['t']) !== '' && empty($r['b'])) $allBold = false;
        }
        if ($chars + strlen($text) > CIS_HELP_MAX_CHARS || count($blocks) >= CIS_HELP_MAX_BLOCKS) return;
        $chars += strlen($text);
        $type = $kind;
        if ($type === 'paragraph' && $allBold) $type = 'heading';
        $b = array('type' => $type, 'runs' => array_map(function ($r) {
            $o = array('t' => $r['t']);
            if (!empty($r['b'])) $o['b'] = true;
            if (!empty($r['i'])) $o['i'] = true;
            if (!empty($r['href'])) $o['href'] = $r['href'];
            return $o;
        }, $out));
        if ($type === 'number') $b['n'] = $num;
        $blocks[] = $b;
    };

    $skip = array('script' => 1, 'style' => 1, 'head' => 1, 'iframe' => 1, 'object' => 1, 'embed' => 1, 'form' => 1, 'input' => 1, 'button' => 1, 'select' => 1, 'textarea' => 1, 'img' => 1, 'svg' => 1, 'video' => 1, 'audio' => 1, 'canvas' => 1, 'noscript' => 1);
    $block = array('p' => 1, 'div' => 1, 'h1' => 1, 'h2' => 1, 'h3' => 1, 'h4' => 1, 'h5' => 1, 'h6' => 1, 'li' => 1, 'ul' => 1, 'ol' => 1, 'blockquote' => 1, 'pre' => 1, 'tr' => 1, 'table' => 1, 'section' => 1, 'article' => 1, 'header' => 1, 'footer' => 1, 'hr' => 1);

    $walk = function ($node, $b, $i, $href, $olIndex) use (&$walk, &$runs, &$kind, &$num, $flush, $skip, $block) {
        foreach ($node->childNodes as $c) {
            if ($c->nodeType === XML_TEXT_NODE || $c->nodeType === XML_CDATA_SECTION_NODE) {
                $t = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$c->nodeValue);
                $t = preg_replace('/\s+/u', ' ', (string)$t);
                if ($t === '' || $t === null) continue;
                $r = array('t' => $t);
                if ($b) $r['b'] = true;
                if ($i) $r['i'] = true;
                if ($href) $r['href'] = $href;
                $runs[] = $r;
                continue;
            }
            if ($c->nodeType !== XML_ELEMENT_NODE) continue;
            $tag = strtolower($c->nodeName);
            if (isset($skip[$tag])) continue;
            if ($tag === 'br') {
                $runs[] = array('t' => "\n");
                continue;
            }
            if (isset($block[$tag])) {
                $flush();
                $oldKind = $kind;
                $isHeading = in_array($tag, array('h1', 'h2', 'h3', 'h4'), true);
                if ($tag === 'li') {
                    $kind = ($olIndex > 0) ? 'number' : 'bullet';
                    if ($olIndex > 0) $num = $olIndex;
                } elseif ($isHeading) {
                    $kind = 'heading';
                } else {
                    $kind = 'paragraph';
                }
                if ($tag === 'ol') {
                    $k = 0;
                    foreach ($c->childNodes as $li) {
                        if ($li->nodeType === XML_ELEMENT_NODE && strtolower($li->nodeName) === 'li') {
                            $k++;
                            $flush();
                            $kind = 'number';
                            $num = $k;
                            $walk($li, $b, $i, $href, 0);
                            $flush();
                        }
                    }
                } else {
                    $walk($c, $b || $isHeading, $i, $href, ($tag === 'ul') ? 0 : 0);
                }
                $flush();
                $kind = $oldKind;
                continue;
            }
            if ($tag === 'strong' || $tag === 'b') { $walk($c, true, $i, $href, $olIndex); continue; }
            if ($tag === 'em' || $tag === 'i') { $walk($c, $b, true, $href, $olIndex); continue; }
            if ($tag === 'a') { $walk($c, $b, $i, cis_help_safe_href($c->getAttribute('href')) ?: $href, $olIndex); continue; }
            $walk($c, $b, $i, $href, $olIndex);
        }
    };
    $walk($body, false, false, null, 0);
    $flush();
    return $blocks;
}
