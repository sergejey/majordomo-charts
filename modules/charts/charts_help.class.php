<?php
/**
 * README.md of the module as HTML for the help page of the control panel.
 * A small Markdown reader for what the README uses: headings with GitHub anchors, paragraphs,
 * nested lists, tables, code blocks, inline code, bold, italic and links. Text is escaped first.
 */
class chartsHelp
{
    // anchor of a heading as GitHub makes it, so the table of contents of the README works
    static function slug($text)
    {
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s_-]+/u', '', $text);
        return preg_replace('/\s/u', '-', trim($text));
    }

    static function inline($text)
    {
        $codes = array();
        // inline code first: nothing inside it is formatted
        $text = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
            $codes[] = '<code>' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '</code>';
            return "\x01" . (count($codes) - 1) . "\x02";
        }, $text);
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
            $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            if ($url !== '' && $url[0] == '#') {
                return '<a href="#' . htmlspecialchars(rawurldecode(substr($url, 1)), ENT_QUOTES, 'UTF-8') . '">' . $m[1] . '</a>';
            }
            if (!preg_match('~^https?://~i', $url)) return $m[1];
            return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
        }, $text);
        // bare addresses
        $text = preg_replace('~(^|[\s(])(https?://[^\s<)]+[^\s<).,;:])~u', '$1<a href="$2" target="_blank" rel="noopener">$2</a>', $text);
        $text = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $text);
        $text = preg_replace('/(^|[\s(])\*([^*\s][^*]*?)\*(?=[\s).,;:]|$)/u', '$1<i>$2</i>', $text);
        return preg_replace_callback("/\x01(\d+)\x02/", function ($m) use ($codes) {
            return $codes[(int)$m[1]];
        }, $text);
    }

    static function cells($line)
    {
        $line = trim($line);
        if (substr($line, 0, 1) == '|') $line = substr($line, 1);
        if (substr($line, -1) == '|') $line = substr($line, 0, -1);
        // a | inside inline code or escaped as \| stays in its cell
        $cells = array();
        $cur = '';
        $code = false;
        $n = strlen($line);
        for ($i = 0; $i < $n; $i++) {
            $ch = $line[$i];
            if ($ch == '\\' && $i + 1 < $n && $line[$i + 1] == '|') {
                $cur .= '|';
                $i++;
                continue;
            }
            if ($ch == '`') $code = !$code;
            if ($ch == '|' && !$code) {
                $cells[] = trim($cur);
                $cur = '';
                continue;
            }
            $cur .= $ch;
        }
        $cells[] = trim($cur);
        return $cells;
    }

    static function render($md)
    {
        $lines = preg_split("/\r\n|\n|\r/", (string)$md);
        $html = array();
        $para = array();
        $lists = array();
        $flushPara = function () use (&$para, &$html) {
            if (count($para)) $html[] = '<p>' . chartsHelp::inline(implode(' ', $para)) . '</p>';
            $para = array();
        };
        $closeLists = function ($indent) use (&$lists, &$html) {
            while (count($lists) && end($lists)[0] >= $indent) {
                $l = array_pop($lists);
                $html[] = '</li></' . $l[1] . '>';
            }
        };
        $n = count($lines);
        for ($i = 0; $i < $n; $i++) {
            $line = $lines[$i];
            if (preg_match('/^\s*```/', $line)) {
                $flushPara();
                $closeLists(0);
                $code = array();
                for ($i++; $i < $n && !preg_match('/^\s*```/', $lines[$i]); $i++) $code[] = $lines[$i];
                $html[] = '<pre><code>' . htmlspecialchars(implode("\n", $code), ENT_QUOTES, 'UTF-8') . '</code></pre>';
                continue;
            }
            if (trim($line) === '') {
                $flushPara();
                continue;
            }
            if (preg_match('/^(#{1,6})\s+(.*)$/', $line, $m)) {
                $flushPara();
                $closeLists(0);
                $lvl = strlen($m[1]);
                $text = trim($m[2]);
                $html[] = '<h' . $lvl . ' id="' . htmlspecialchars(self::slug(str_replace('`', '', $text)), ENT_QUOTES, 'UTF-8') . '">' . self::inline($text) . '</h' . $lvl . '>';
                continue;
            }
            if (preg_match('/^\s*\|/', $line) && $i + 1 < $n && preg_match('/^\s*\|?\s*:?-{3,}/', $lines[$i + 1])) {
                $flushPara();
                $closeLists(0);
                $head = self::cells($line);
                $out = '<div class="charts-help-table"><table class="table table-bordered table-condensed"><thead><tr>';
                foreach ($head as $c) $out .= '<th>' . self::inline($c) . '</th>';
                $out .= '</tr></thead><tbody>';
                for ($i += 2; $i < $n && preg_match('/^\s*\|/', $lines[$i]); $i++) {
                    $out .= '<tr>';
                    foreach (self::cells($lines[$i]) as $c) $out .= '<td>' . self::inline($c) . '</td>';
                    $out .= '</tr>';
                }
                $i--;
                $html[] = $out . '</tbody></table></div>';
                continue;
            }
            if (preg_match('/^(\s*)([-*]|\d+\.)\s+(.*)$/', $line, $m)) {
                $flushPara();
                $indent = strlen(str_replace("\t", '    ', $m[1]));
                $tag = ($m[2] == '-' || $m[2] == '*') ? 'ul' : 'ol';
                if (count($lists) && end($lists)[0] > $indent) $closeLists($indent + 1);
                if (count($lists) && end($lists)[0] == $indent) {
                    if (end($lists)[1] != $tag) {
                        $closeLists($indent);
                        $lists[] = array($indent, $tag);
                        $html[] = '<' . $tag . '><li>';
                    } else {
                        $html[] = '</li><li>';
                    }
                } else {
                    $lists[] = array($indent, $tag);
                    $html[] = '<' . $tag . '><li>';
                }
                $html[] = self::inline($m[3]);
                continue;
            }
            if (count($lists) && preg_match('/^\s+\S/', $line)) {
                // continuation of a list item
                $html[] = ' ' . self::inline(trim($line));
                continue;
            }
            $closeLists(0);
            $para[] = trim($line);
        }
        $flushPara();
        $closeLists(0);
        // the template engine must not see [#...#] or <#...#> in the text
        return str_replace(array('[', ']'), array('&#91;', '&#93;'), implode("\n", $html));
    }
}
