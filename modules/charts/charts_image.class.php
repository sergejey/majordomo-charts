<?php
/**
 * Chart picture drawn on the server with GD from the saved Highcharts config of a chart.
 * No browser, Node or internet: the same options the page used (theme, language, series
 * settings) are read from the config, the data comes from imageSeriesData().
 * The look follows Highcharts closely, not pixel for pixel.
 */
class chartsImage
{
    var $o = array();
    var $W = 800;
    var $H = 400;
    var $S = 2;
    var $im = null;
    var $fonts = array();
    var $lang = array();
    var $series = array();
    var $xAxes = array();
    var $yAxes = array();
    var $type = '';
    var $plot = array(0, 0, 0, 0);
    var $bg = array(255, 255, 255, 0);
    var $bgGradient = null;
    var $dark = false;
    var $labelBoxes = array();
    var $error = '';
    var $legend = null;
    var $colorMinMax = null;
    var $stackBase = array();
    var $columnGroups = array();
    var $dataLabelQueue = array();
    var $layers = array();
    var $markerQueue = array();

    function __construct($config, $width, $height, $lang = array())
    {
        $this->W = max(100, (int)$width);
        $this->H = max(80, (int)$height);
        $c = json_decode(json_encode($config), true);
        if (!is_array($c)) $c = array();
        $global = isset($c['chartsGlobal']) && is_array($c['chartsGlobal']) ? $c['chartsGlobal'] : array();
        unset($c['chartsGlobal']);
        $theme = isset($global['theme']) && is_array($global['theme']) ? $global['theme'] : array();
        $this->lang = array_merge($this->defaultLang(), is_array($lang) ? $lang : array(), isset($global['lang']) && is_array($global['lang']) ? $global['lang'] : array());
        $this->o = $this->merge($this->defaults(), $theme, $c);
        $this->layers = array($this->defaults(), $theme, $c);
        // axes of the theme apply to every axis of the chart
        foreach (array('xAxis', 'yAxis') as $k) {
            $list = isset($c[$k]) ? $c[$k] : array(array());
            if (!is_array($list) || !$this->isList($list)) $list = array($list);
            $out = array();
            foreach ($list as $a) {
                $out[] = $this->merge($this->axisDefaults($k), isset($theme[$k]) && is_array($theme[$k]) ? $theme[$k] : array(), is_array($a) ? $a : array());
            }
            $this->o[$k] = $out;
        }
        if (isset($c['colorAxis'])) {
            $this->o['colorAxis'] = $this->merge(array('labels' => array('style' => array('color' => '#666666', 'fontSize' => '11px'))),
                isset($theme['colorAxis']) && is_array($theme['colorAxis']) ? $theme['colorAxis'] : array(), $c['colorAxis']);
        }
        $this->type = isset($this->o['chart']['type']) ? (string)$this->o['chart']['type'] : 'line';
    }

    // ---------------------------------------------------------------- options

    function defaults()
    {
        return array(
            'colors' => array('#7cb5ec', '#434348', '#90ed7d', '#f7a35c', '#8085e9', '#f15c80', '#e4d354', '#2b908f', '#f45b5b', '#91e8e1'),
            'chart' => array('backgroundColor' => '#ffffff', 'plotBorderColor' => '#cccccc', 'plotBorderWidth' => 0, 'borderWidth' => 0, 'borderColor' => '#335cad', 'spacing' => array(10, 10, 15, 10), 'style' => array()),
            'title' => array('text' => '', 'align' => 'center', 'margin' => 15, 'style' => array('color' => '#333333', 'fontSize' => '18px')),
            'subtitle' => array('text' => '', 'align' => 'center', 'style' => array('color' => '#666666', 'fontSize' => '12px')),
            'legend' => array('enabled' => true, 'align' => 'center', 'verticalAlign' => 'bottom', 'layout' => 'horizontal', 'margin' => 12, 'padding' => 8, 'itemDistance' => 20, 'symbolWidth' => 16, 'symbolPadding' => 5, 'borderWidth' => 0, 'borderColor' => '#999999',
                'itemStyle' => array('color' => '#333333', 'fontSize' => '12px', 'fontWeight' => 'bold')),
            'plotOptions' => array(
                'series' => array('lineWidth' => 2, 'marker' => array('radius' => 4, 'lineWidth' => 0, 'lineColor' => '#ffffff', 'enabledThreshold' => 2), 'dataLabels' => array('style' => array('fontSize' => '11px', 'fontWeight' => 'bold', 'color' => 'contrast', 'textOutline' => '1px contrast'))),
                'area' => array('fillOpacity' => 0.75, 'threshold' => 0),
                'areaspline' => array('fillOpacity' => 0.75, 'threshold' => 0),
                'arearange' => array('fillOpacity' => 0.75, 'threshold' => null, 'lineWidth' => 1),
                'areasplinerange' => array('fillOpacity' => 0.75, 'threshold' => null, 'lineWidth' => 1),
                'column' => array('groupPadding' => 0.2, 'pointPadding' => 0.1, 'borderWidth' => 1, 'borderColor' => '#ffffff', 'borderRadius' => 0, 'threshold' => 0),
                'bar' => array('groupPadding' => 0.2, 'pointPadding' => 0.1, 'borderWidth' => 1, 'borderColor' => '#ffffff', 'borderRadius' => 0, 'threshold' => 0),
                'columnrange' => array('groupPadding' => 0.2, 'pointPadding' => 0.1, 'borderWidth' => 1, 'borderColor' => '#ffffff', 'threshold' => null),
                'scatter' => array('lineWidth' => 0, 'marker' => array('enabled' => true)),
                'pie' => array('borderColor' => '#ffffff', 'borderWidth' => 1, 'dataLabels' => array('enabled' => true, 'distance' => 30)),
                'gauge' => array('dial' => array(), 'pivot' => array(), 'dataLabels' => array('enabled' => true, 'y' => 15, 'borderWidth' => 1, 'borderColor' => '#cccccc', 'borderRadius' => 3)),
                'solidgauge' => array('dataLabels' => array('enabled' => true, 'y' => 0)),
                'heatmap' => array('borderWidth' => 0, 'nullColor' => '#f7f7f7'),
                'xrange' => array('borderRadius' => 3, 'minPointLength' => 0),
            ),
        );
    }

    function axisDefaults($k)
    {
        $base = array(
            'type' => 'linear', 'labels' => array('enabled' => true, 'style' => array('color' => '#666666', 'fontSize' => '11px')),
            'title' => array('style' => array('color' => '#666666', 'fontSize' => '12px')),
            'lineColor' => '#ccd6eb', 'tickColor' => '#ccd6eb', 'gridLineColor' => '#e6e6e6',
            'plotLines' => array(), 'plotBands' => array(), 'reversed' => false, 'opposite' => false,
        );
        if ($k == 'xAxis') {
            return array_merge($base, array('lineWidth' => 1, 'tickWidth' => 1, 'tickLength' => 10, 'gridLineWidth' => 0, 'startOnTick' => false, 'endOnTick' => false));
        }
        return array_merge($base, array('lineWidth' => 0, 'tickWidth' => 0, 'tickLength' => 10, 'gridLineWidth' => 1, 'startOnTick' => true, 'endOnTick' => true,
            'title' => array('text' => '', 'style' => array('color' => '#666666', 'fontSize' => '12px'))));
    }

    function defaultLang()
    {
        return array(
            'months' => array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'),
            'shortMonths' => array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'),
            'weekdays' => array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
            'shortWeekdays' => array('Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'),
            'decimalPoint' => '.', 'thousandsSep' => ' ',
        );
    }

    function isList($a)
    {
        if (!is_array($a)) return false;
        $i = 0;
        foreach ($a as $k => $v) {
            if ($k !== $i++) return false;
        }
        return true;
    }

    // deep merge of option objects; lists (colors, stops, data) are replaced as a whole
    function merge()
    {
        $out = array();
        foreach (func_get_args() as $a) {
            if (!is_array($a)) continue;
            foreach ($a as $k => $v) {
                if (is_array($v) && !$this->isList($v) && isset($out[$k]) && is_array($out[$k]) && !$this->isList($out[$k])) {
                    $out[$k] = $this->merge($out[$k], $v);
                } else {
                    $out[$k] = $v;
                }
            }
        }
        return $out;
    }

    function get($a, $path, $def = null)
    {
        foreach (explode('.', $path) as $k) {
            if (!is_array($a) || !array_key_exists($k, $a)) return $def;
            $a = $a[$k];
        }
        return $a;
    }

    // ---------------------------------------------------------------- colours

    function parseColor($c, $def = null)
    {
        if (is_array($c)) {
            // gradient: its first stop stands for it where a plain colour is needed
            if (isset($c['stops'][0][1])) return $this->parseColor($c['stops'][0][1], $def);
            return $def;
        }
        if (!is_string($c)) return $def;
        $c = strtolower(trim($c));
        $names = array('white' => '#ffffff', 'black' => '#000000', 'silver' => '#c0c0c0', 'gray' => '#808080', 'grey' => '#808080', 'red' => '#ff0000', 'green' => '#008000', 'blue' => '#0000ff', 'yellow' => '#ffff00', 'orange' => '#ffa500');
        if (isset($names[$c])) $c = $names[$c];
        if ($c == 'transparent' || $c == 'none' || $c == '') return array(0, 0, 0, 127);
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $c, $m)) {
            return array(hexdec($m[1] . $m[1]), hexdec($m[2] . $m[2]), hexdec($m[3] . $m[3]), 0);
        }
        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})?$/', $c, $m)) {
            $a = isset($m[4]) && $m[4] !== '' ? 127 - (int)round(hexdec($m[4]) / 255 * 127) : 0;
            return array(hexdec($m[1]), hexdec($m[2]), hexdec($m[3]), $a);
        }
        if (preg_match('/^rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)\s*(?:,\s*([\d.]+)\s*)?\)$/', $c, $m)) {
            $a = isset($m[4]) && $m[4] !== '' ? 127 - (int)round(max(0, min(1, (float)$m[4])) * 127) : 0;
            return array((int)$m[1], (int)$m[2], (int)$m[3], $a);
        }
        return $def;
    }

    function rgba($c, $opacity = 1)
    {
        $c = is_array($c) && count($c) == 4 && is_int($c[0]) ? $c : $this->parseColor($c, array(0, 0, 0, 0));
        $a = 127 - (127 - $c[3]) * max(0, min(1, $opacity));
        return imagecolorallocatealpha($this->im, max(0, min(255, (int)$c[0])), max(0, min(255, (int)$c[1])), max(0, min(255, (int)$c[2])), max(0, min(127, (int)round($a))));
    }

    function tween($a, $b, $r)
    {
        $out = array();
        for ($i = 0; $i < 4; $i++) $out[$i] = (int)round($a[$i] + ($b[$i] - $a[$i]) * $r);
        return $out;
    }

    function isDarkColor($c)
    {
        if (!(is_array($c) && count($c) == 4 && isset($c[0]) && is_int($c[0]))) $c = $this->parseColor($c, array(255, 255, 255, 0));
        if ($c[3] > 100) return false;
        return (0.299 * $c[0] + 0.587 * $c[1] + 0.114 * $c[2]) < 128;
    }

    // colour of a gradient at 0..1 (stops [[0, c], [1, c]])
    function stopColor($stops, $r)
    {
        $prev = null;
        foreach ($stops as $s) {
            $c = $this->parseColor($s[1], array(0, 0, 0, 0));
            if ($r <= $s[0]) {
                if ($prev === null || $s[0] == $prev[0]) return $c;
                return $this->tween($prev[1], $c, ($r - $prev[0]) / ($s[0] - $prev[0]));
            }
            $prev = array($s[0], $c);
        }
        return $prev ? $prev[1] : array(0, 0, 0, 0);
    }

    // ---------------------------------------------------------------- fonts and text

    function findFonts()
    {
        $dirs = array();
        if (defined('ROOT')) $dirs[] = ROOT . '3rdparty/jpgraph/fonts/';
        $dirs[] = dirname(__FILE__) . '/../../3rdparty/jpgraph/fonts/';
        $dirs[] = '/usr/share/fonts/truetype/dejavu/';
        $dirs[] = '/data/data/com.termux/files/usr/share/fonts/TTF/';
        foreach ($dirs as $d) {
            if (is_file($d . 'DejaVuSans.ttf')) {
                $this->fonts = array('n' => $d . 'DejaVuSans.ttf', 'b' => is_file($d . 'DejaVuSans-Bold.ttf') ? $d . 'DejaVuSans-Bold.ttf' : $d . 'DejaVuSans.ttf');
                return true;
            }
        }
        // Android has Roboto with Cyrillic
        foreach (array('/system/fonts/Roboto-Regular.ttf', '/system/fonts/NotoSans-Regular.ttf') as $f) {
            if (is_file($f)) {
                $b = str_replace('Regular', 'Bold', $f);
                $this->fonts = array('n' => $f, 'b' => is_file($b) ? $b : $f);
                return true;
            }
        }
        return false;
    }

    // style of a text: Highcharts style object (fontSize, fontWeight, color, font shorthand)
    function textStyle($style, $def = array())
    {
        $st = $this->merge($def, is_array($style) ? $style : array());
        $size = 12;
        $bold = false;
        if (isset($st['font']) && is_string($st['font'])) {
            if (preg_match('/(\d+(?:\.\d+)?)px/', $st['font'], $m)) $size = (float)$m[1];
            if (preg_match('/\bbold\b|\b[6-9]00\b/', $st['font'])) $bold = true;
        }
        if (isset($st['fontSize'])) {
            if (preg_match('/^(\d+(?:\.\d+)?)(px)?$/', trim((string)$st['fontSize']), $m)) $size = (float)$m[1];
            elseif (preg_match('/^(\d+(?:\.\d+)?)em$/', trim((string)$st['fontSize']), $m)) $size = 12 * (float)$m[1];
        }
        if (isset($st['fontWeight'])) $bold = in_array((string)$st['fontWeight'], array('bold', 'bolder', '600', '700', '800', '900'), true);
        $color = isset($st['color']) ? $st['color'] : '#333333';
        return array('size' => $size, 'bold' => $bold, 'color' => $color, 'outline' => isset($st['textOutline']) ? $st['textOutline'] : 'none',
            'opacity' => isset($st['opacity']) ? (float)$st['opacity'] : 1, 'transform' => isset($st['textTransform']) ? (string)$st['textTransform'] : '');
    }

    function transform($text, $st)
    {
        if (empty($st['transform']) || !function_exists('mb_strtoupper')) return $text;
        if ($st['transform'] == 'uppercase') return mb_strtoupper($text, 'UTF-8');
        if ($st['transform'] == 'lowercase') return mb_strtolower($text, 'UTF-8');
        return $text;
    }

    // DejaVu is wider than the page fonts: a slightly smaller size keeps the same text length
    function pt($px)
    {
        return $px * 0.75 * 0.9 * $this->S;
    }

    function textSize($text, $st, $angle = 0)
    {
        $text = $this->transform((string)$text, $st);
        if ($text === '') return array(0, 0);
        $font = $st['bold'] ? $this->fonts['b'] : $this->fonts['n'];
        $b = imagettfbbox($this->pt($st['size']), 0, $font, $text);
        $w = (max($b[2], $b[4]) - min($b[0], $b[6])) / $this->S;
        $h = $st['size'] * 1.2;
        if ($angle) {
            $r = deg2rad($angle);
            return array(abs($w * cos($r)) + abs($h * sin($r)), abs($w * sin($r)) + abs($h * cos($r)));
        }
        return array($w, $h);
    }

    // text at x, y (logical pixels); align left/center/right, valign top/middle/bottom/baseline
    function text($x, $y, $text, $st, $align = 'left', $valign = 'baseline', $angle = 0, $contrastTo = null)
    {
        $text = $this->transform((string)$text, $st);
        if ($text === '') return array(0, 0, 0, 0);
        $font = $st['bold'] ? $this->fonts['b'] : $this->fonts['n'];
        $size = $this->pt($st['size']);
        $b = imagettfbbox($size, 0, $font, $text);
        $w = max($b[2], $b[4]) - min($b[0], $b[6]);
        $asc = $st['size'] * 0.78 * $this->S;
        $desc = $st['size'] * 0.22 * $this->S;
        $dx = ($align == 'center') ? -$w / 2 : (($align == 'right') ? -$w : 0);
        $dy = ($valign == 'top') ? $asc : (($valign == 'middle') ? ($asc - $desc) / 2 : (($valign == 'bottom') ? -$desc : 0));
        $color = $st['color'];
        if ($color === 'contrast') {
            $color = $this->isDarkColor($contrastTo !== null ? $contrastTo : $this->bg) ? '#ffffff' : '#000000';
        }
        $px = $x * $this->S;
        $py = $y * $this->S;
        $r = deg2rad($angle);
        // offsets turn with the text
        $ox = $px + $dx * cos($r) + $dy * sin($r);
        $oy = $py - $dx * sin($r) + $dy * cos($r);
        if (is_string($st['outline']) && preg_match('/^([\d.]+)px\s+(.+)$/', $st['outline'], $m)) {
            $oc = trim($m[2]);
            if ($oc === 'contrast') $oc = $this->isDarkColor($color) ? '#ffffff' : '#000000';
            $occ = $this->rgba($oc, 0.6);
            $ow = max(1, (int)round((float)$m[1] * $this->S));
            for ($i = -$ow; $i <= $ow; $i++) {
                for ($j = -$ow; $j <= $ow; $j++) {
                    if ($i || $j) imagettftext($this->im, $size, $angle, (int)round($ox + $i), (int)round($oy + $j), $occ, $font, $text);
                }
            }
        }
        $col = $this->rgba($color, $st['opacity']);
        imagettftext($this->im, $size, $angle, (int)round($ox), (int)round($oy), $col, $font, $text);
        if ($st['bold'] && $font == $this->fonts['n']) {
            imagettftext($this->im, $size, $angle, (int)round($ox + 1), (int)round($oy), $col, $font, $text);
        }
        $lw = $w / $this->S;
        $left = $x + $dx / $this->S;
        $top = $y + ($dy - $asc) / $this->S;
        return array($left, $top, $lw, $st['size'] * 1.2);
    }

    function plain($html)
    {
        $s = preg_replace('/<br\s*\/?>/i', "\n", (string)$html);
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8');
        return trim($s);
    }

    // ---------------------------------------------------------------- numbers and dates

    // a number as JavaScript prints it: 19.5, 2400, -7.5
    function rawNumber($v)
    {
        $s = sprintf('%.15g', (float)$v);
        if (strpos($s, 'e') !== false) return (string)$v;
        return $s;
    }

    function numberFormat($v, $decimals = -1, $thousands = true)
    {
        if (!is_numeric($v)) return (string)$v;
        $v = (float)$v;
        if ($decimals < 0) {
            $s = rtrim(rtrim(sprintf('%.10F', $v), '0'), '.');
            $decimals = strpos($s, '.') === false ? 0 : strlen($s) - strpos($s, '.') - 1;
            $decimals = min($decimals, 10);
        }
        $out = number_format(abs($v), $decimals, '.', '');
        $parts = explode('.', $out);
        $int = $parts[0];
        if ($thousands && strlen($int) > 3) {
            $int = strrev(implode(strrev($this->lang['thousandsSep']), str_split(strrev($int), 3)));
        }
        $res = $int . (isset($parts[1]) ? $this->lang['decimalPoint'] . $parts[1] : '');
        if ($v < 0 && (float)$out != 0) $res = '-' . $res;
        return $res;
    }

    // Highcharts date format; times are already shifted to local time by the module
    function dateFormat($f, $ms)
    {
        $t = (int)floor($ms / 1000);
        $l = $this->lang;
        $map = array(
            '%a' => $l['shortWeekdays'][(int)gmdate('w', $t)],
            '%A' => $l['weekdays'][(int)gmdate('w', $t)],
            '%d' => gmdate('d', $t), '%e' => gmdate('j', $t),
            '%b' => $l['shortMonths'][(int)gmdate('n', $t) - 1],
            '%B' => $l['months'][(int)gmdate('n', $t) - 1],
            '%m' => gmdate('m', $t), '%y' => gmdate('y', $t), '%Y' => gmdate('Y', $t),
            '%H' => gmdate('H', $t), '%k' => gmdate('G', $t), '%I' => gmdate('h', $t), '%l' => gmdate('g', $t),
            '%M' => gmdate('i', $t), '%p' => gmdate('A', $t), '%P' => gmdate('a', $t), '%S' => gmdate('s', $t),
            '%L' => sprintf('%03d', ((int)$ms) % 1000), '%w' => gmdate('w', $t),
        );
        return strtr($f, $map);
    }

    // "{value} °C", "{value:%e.%m}", "{point.y:.1f}", "{point.name}"
    function format($fmt, $ctx)
    {
        $self = $this;
        return preg_replace_callback('/\{([\w.]+)(?::([^}]*))?\}/', function ($m) use ($ctx, $self) {
            $v = $self->get($ctx, $m[1]);
            if ($v === null && strpos($m[1], 'point.') === 0) $v = $self->get($ctx, substr($m[1], 6));
            if ($v === null) return '';
            $f = isset($m[2]) ? $m[2] : '';
            if ($f !== '' && strpos($f, '%') !== false && is_numeric($v)) return $self->dateFormat($f, $v);
            if (preg_match('/^(,?)\.(\d+)f$/', $f, $d)) return $self->numberFormat($v, (int)$d[2], $d[1] === ',');
            if (is_float($v) || is_int($v)) return $self->rawNumber($v);
            return (string)$v;
        }, (string)$fmt);
    }

    // ---------------------------------------------------------------- drawing primitives (logical pixels)

    function P($v)
    {
        return (int)round($v * $this->S);
    }

    function polygon($pts, $color, $opacity = 1)
    {
        if (count($pts) < 6) return;
        $p = array();
        foreach ($pts as $v) $p[] = $this->P($v);
        $c = is_int($color) ? $color : $this->rgba($color, $opacity);
        if (PHP_VERSION_ID >= 80000) {
            imagefilledpolygon($this->im, $p, $c);
        } else {
            imagefilledpolygon($this->im, $p, count($p) / 2, $c);
        }
    }

    function rect($x, $y, $w, $h, $color, $opacity = 1)
    {
        if ($w < 0) {
            $x += $w;
            $w = -$w;
        }
        if ($h < 0) {
            $y += $h;
            $h = -$h;
        }
        $x1 = $this->P($x);
        $y1 = $this->P($y);
        $x2 = $this->P($x + $w) - 1;
        $y2 = $this->P($y + $h) - 1;
        if ($x2 < $x1) $x2 = $x1;
        if ($y2 < $y1) $y2 = $y1;
        imagefilledrectangle($this->im, $x1, $y1, $x2, $y2, is_int($color) ? $color : $this->rgba($color, $opacity));
    }

    function roundRect($x, $y, $w, $h, $r, $color, $opacity = 1)
    {
        $r = min($r, abs($w) / 2, abs($h) / 2);
        if ($r < 0.5) {
            $this->rect($x, $y, $w, $h, $color, $opacity);
            return;
        }
        if ($w < 0) {
            $x += $w;
            $w = -$w;
        }
        $pts = array();
        $corners = array(array($x + $w - $r, $y + $r, -90), array($x + $w - $r, $y + $h - $r, 0), array($x + $r, $y + $h - $r, 90), array($x + $r, $y + $r, 180));
        foreach ($corners as $cn) {
            for ($a = 0; $a <= 90; $a += 15) {
                $t = deg2rad($cn[2] + $a);
                $pts[] = $cn[0] + $r * cos($t);
                $pts[] = $cn[1] + $r * sin($t);
            }
        }
        $this->polygon($pts, $color, $opacity);
    }

    function strokeRoundRect($x, $y, $w, $h, $r, $lw, $color)
    {
        $pts = array();
        $corners = array(array($x + $w - $r, $y + $r, -90), array($x + $w - $r, $y + $h - $r, 0), array($x + $r, $y + $h - $r, 90), array($x + $r, $y + $r, 180));
        foreach ($corners as $cn) {
            for ($a = 0; $a <= 90; $a += 15) {
                $t = deg2rad($cn[2] + $a);
                $pts[] = $cn[0] + $r * cos($t);
                $pts[] = $cn[1] + $r * sin($t);
            }
        }
        $pts[] = $pts[0];
        $pts[] = $pts[1];
        $this->line($pts, $lw, $color);
    }

    function strokeRect($x, $y, $w, $h, $lw, $color)
    {
        $this->line(array($x, $y, $x + $w, $y, $x + $w, $y + $h, $x, $y + $h, $x, $y), $lw, $color);
    }

    function circle($x, $y, $r, $color, $opacity = 1)
    {
        $d = max(1, (int)round(2 * $r * $this->S));
        imagefilledellipse($this->im, $this->P($x), $this->P($y), $d, $d, is_int($color) ? $color : $this->rgba($color, $opacity));
    }

    function dashPattern($style, $w)
    {
        $p = array('shortdash' => array(3, 1), 'shortdot' => array(1, 1), 'shortdashdot' => array(3, 1, 1, 1), 'shortdashdotdot' => array(3, 1, 1, 1, 1, 1),
            'dot' => array(1, 3), 'dash' => array(4, 3), 'longdash' => array(8, 3), 'dashdot' => array(4, 3, 1, 3), 'longdashdot' => array(8, 3, 1, 3), 'longdashdotdot' => array(8, 3, 1, 3, 1, 3));
        $k = strtolower((string)$style);
        if (!isset($p[$k])) return null;
        $out = array();
        foreach ($p[$k] as $v) $out[] = $v * $w;
        return $out;
    }

    // polyline [x0, y0, x1, y1, ...] with round joins; a dash style cuts it into pieces
    function line($pts, $lw, $color, $dash = null, $opacity = 1)
    {
        $n = count($pts);
        if ($n < 4 || $lw <= 0) return;
        $c = is_int($color) ? $color : $this->rgba($color, $opacity);
        if ($dash) {
            $pattern = $this->dashPattern($dash, $lw);
            if ($pattern) {
                $this->dashed($pts, $lw, $c, $pattern);
                return;
            }
        }
        $h = $lw / 2;
        for ($i = 0; $i + 3 < $n; $i += 2) {
            $this->segment($pts[$i], $pts[$i + 1], $pts[$i + 2], $pts[$i + 3], $h, $c);
        }
        if ($lw * $this->S >= 3) {
            for ($i = 2; $i + 3 < $n; $i += 2) {
                $this->circle($pts[$i], $pts[$i + 1], $h, $c);
            }
        }
    }

    function segment($x1, $y1, $x2, $y2, $h, $c)
    {
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $len = sqrt($dx * $dx + $dy * $dy);
        if ($len < 0.0001) return;
        $nx = -$dy / $len * $h;
        $ny = $dx / $len * $h;
        $this->polygon(array($x1 + $nx, $y1 + $ny, $x2 + $nx, $y2 + $ny, $x2 - $nx, $y2 - $ny, $x1 - $nx, $y1 - $ny), $c);
    }

    function dashed($pts, $lw, $c, $pattern)
    {
        $pi = 0;
        $left = $pattern[0];
        $on = true;
        $h = $lw / 2;
        for ($i = 0; $i + 3 < count($pts); $i += 2) {
            $x1 = $pts[$i];
            $y1 = $pts[$i + 1];
            $x2 = $pts[$i + 2];
            $y2 = $pts[$i + 3];
            $len = sqrt(($x2 - $x1) * ($x2 - $x1) + ($y2 - $y1) * ($y2 - $y1));
            $pos = 0;
            while ($pos < $len - 0.0001) {
                $step = min($left, $len - $pos);
                if ($on) {
                    $a = $pos / $len;
                    $b = ($pos + $step) / $len;
                    $this->segment($x1 + ($x2 - $x1) * $a, $y1 + ($y2 - $y1) * $a, $x1 + ($x2 - $x1) * $b, $y1 + ($y2 - $y1) * $b, $h, $c);
                }
                $pos += $step;
                $left -= $step;
                if ($left <= 0.0001) {
                    $pi = ($pi + 1) % count($pattern);
                    $left = $pattern[$pi];
                    $on = !$on;
                }
            }
        }
    }

    // ring sector between radii r1 < r2 from angle a1 to a2 (degrees, 0 = up, clockwise)
    function sector($cx, $cy, $r1, $r2, $a1, $a2, $color, $opacity = 1)
    {
        if ($a2 < $a1) {
            $t = $a1;
            $a1 = $a2;
            $a2 = $t;
        }
        $steps = max(2, (int)ceil(($a2 - $a1) / 2));
        $pts = array();
        for ($i = 0; $i <= $steps; $i++) {
            $a = deg2rad($a1 + ($a2 - $a1) * $i / $steps);
            $pts[] = $cx + $r2 * sin($a);
            $pts[] = $cy - $r2 * cos($a);
        }
        if ($r1 > 0) {
            for ($i = $steps; $i >= 0; $i--) {
                $a = deg2rad($a1 + ($a2 - $a1) * $i / $steps);
                $pts[] = $cx + $r1 * sin($a);
                $pts[] = $cy - $r1 * cos($a);
            }
        } else {
            $pts[] = $cx;
            $pts[] = $cy;
        }
        $this->polygon($pts, $color, $opacity);
    }

    function arcLine($cx, $cy, $r, $a1, $a2, $lw, $color)
    {
        $steps = max(2, (int)ceil(abs($a2 - $a1) / 2));
        $pts = array();
        for ($i = 0; $i <= $steps; $i++) {
            $a = deg2rad($a1 + ($a2 - $a1) * $i / $steps);
            $pts[] = $cx + $r * sin($a);
            $pts[] = $cy - $r * cos($a);
        }
        $this->line($pts, $lw, $color);
    }

    // area filled with a colour or a linear gradient (Highcharts gradient object)
    function fill($x, $y, $w, $h, $fill, $opacity = 1)
    {
        if (is_array($fill) && isset($fill['stops']) && is_array($fill['stops'])) {
            $g = isset($fill['linearGradient']) ? $fill['linearGradient'] : array('x1' => 0, 'y1' => 0, 'x2' => 0, 'y2' => 1);
            if (isset($g[0])) $g = array('x1' => $g[0], 'y1' => $g[1], 'x2' => $g[2], 'y2' => $g[3]);
            $vx = (isset($g['x2']) ? $g['x2'] : 0) - (isset($g['x1']) ? $g['x1'] : 0);
            $vy = (isset($g['y2']) ? $g['y2'] : 1) - (isset($g['y1']) ? $g['y1'] : 0);
            $px1 = $this->P($x);
            $py1 = $this->P($y);
            $pw = max(1, $this->P($x + $w) - $px1);
            $ph = max(1, $this->P($y + $h) - $py1);
            if (abs($vx) < 0.001) {
                for ($i = 0; $i < $ph; $i++) {
                    $r = $vy > 0 ? $i / $ph : 1 - $i / $ph;
                    imagefilledrectangle($this->im, $px1, $py1 + $i, $px1 + $pw - 1, $py1 + $i, $this->rgba($this->stopColor($fill['stops'], $r), $opacity));
                }
            } elseif (abs($vy) < 0.001) {
                for ($i = 0; $i < $pw; $i++) {
                    $r = $vx > 0 ? $i / $pw : 1 - $i / $pw;
                    imagefilledrectangle($this->im, $px1 + $i, $py1, $px1 + $i, $py1 + $ph - 1, $this->rgba($this->stopColor($fill['stops'], $r), $opacity));
                }
            } else {
                // diagonal: rows of short pieces
                $len = abs($vx) + abs($vy);
                for ($i = 0; $i < $ph; $i += 2) {
                    for ($j = 0; $j < $pw; $j += 8) {
                        $r = ($vx * $j / $pw + $vy * $i / $ph) / $len;
                        if ($vx < 0) $r += abs($vx) / $len;
                        if ($vy < 0) $r += abs($vy) / $len;
                        imagefilledrectangle($this->im, $px1 + $j, $py1 + $i, min($px1 + $pw - 1, $px1 + $j + 7), min($py1 + $ph - 1, $py1 + $i + 1), $this->rgba($this->stopColor($fill['stops'], max(0, min(1, $r))), $opacity));
                    }
                }
            }
            return;
        }
        $c = $this->parseColor($fill);
        if ($c && $c[3] < 127) $this->rect($x, $y, $w, $h, $c, $opacity);
    }

    // a polygon filled with a vertical gradient between y0 (stop 0) and y1 (stop 1)
    function gradientPolygon($pts, $stops, $y0, $y1, $opacity = 1)
    {
        $miny = INF;
        $maxy = -INF;
        for ($i = 1; $i < count($pts); $i += 2) {
            $miny = min($miny, $pts[$i]);
            $maxy = max($maxy, $pts[$i]);
        }
        $band = 2;
        for ($y = floor($miny); $y < $maxy; $y += $band) {
            $clip = $this->clipY($pts, $y, $y + $band);
            if (count($clip) < 6) continue;
            $r = ($y1 != $y0) ? max(0, min(1, ($y + $band / 2 - $y0) / ($y1 - $y0))) : 0;
            $this->polygon($clip, $this->stopColor($stops, $r), $opacity);
        }
    }

    // Sutherland-Hodgman against the band ymin..ymax
    function clipY($pts, $ymin, $ymax)
    {
        foreach (array(array($ymin, 1), array($ymax, -1)) as $edge) {
            $out = array();
            $n = count($pts);
            if ($n < 6) return array();
            for ($i = 0; $i < $n; $i += 2) {
                $cx = $pts[$i];
                $cy = $pts[$i + 1];
                $px = $pts[($i - 2 + $n) % $n];
                $py = $pts[($i - 1 + $n) % $n];
                $cin = ($cy - $edge[0]) * $edge[1] >= 0;
                $pin = ($py - $edge[0]) * $edge[1] >= 0;
                if ($cin) {
                    if (!$pin) {
                        $t = ($edge[0] - $py) / ($cy - $py);
                        $out[] = $px + ($cx - $px) * $t;
                        $out[] = $edge[0];
                    }
                    $out[] = $cx;
                    $out[] = $cy;
                } elseif ($pin) {
                    $t = ($edge[0] - $py) / ($cy - $py);
                    $out[] = $px + ($cx - $px) * $t;
                    $out[] = $edge[0];
                }
            }
            $pts = $out;
        }
        return $pts;
    }

    // parts of a polyline inside the band ymin..ymax
    function clipLineY($pts, $ymin, $ymax)
    {
        $parts = array();
        $cur = array();
        for ($i = 0; $i + 3 < count($pts); $i += 2) {
            $x1 = $pts[$i];
            $y1 = $pts[$i + 1];
            $x2 = $pts[$i + 2];
            $y2 = $pts[$i + 3];
            $t0 = 0;
            $t1 = 1;
            $dy = $y2 - $y1;
            if (abs($dy) < 1e-9) {
                if ($y1 < $ymin || $y1 > $ymax) $t0 = 2;
            } else {
                $ta = ($ymin - $y1) / $dy;
                $tb = ($ymax - $y1) / $dy;
                $t0 = max($t0, min($ta, $tb));
                $t1 = min($t1, max($ta, $tb));
            }
            if ($t0 > $t1) {
                if (count($cur) >= 4) $parts[] = $cur;
                $cur = array();
                continue;
            }
            $ax = $x1 + ($x2 - $x1) * $t0;
            $ay = $y1 + $dy * $t0;
            $bx = $x1 + ($x2 - $x1) * $t1;
            $by = $y1 + $dy * $t1;
            $n = count($cur);
            if ($n && (abs($cur[$n - 2] - $ax) > 0.01 || abs($cur[$n - 1] - $ay) > 0.01)) {
                if ($n >= 4) $parts[] = $cur;
                $cur = array();
            }
            if (!count($cur)) {
                $cur[] = $ax;
                $cur[] = $ay;
            }
            $cur[] = $bx;
            $cur[] = $by;
            if ($t1 < 1) {
                if (count($cur) >= 4) $parts[] = $cur;
                $cur = array();
            }
        }
        if (count($cur) >= 4) $parts[] = $cur;
        return $parts;
    }

    function marker($x, $y, $symbol, $r, $fill, $lineColor, $lineWidth)
    {
        if ($r <= 0) return;
        $pts = null;
        switch ($symbol) {
            case 'square':
                $pts = array($x - $r, $y - $r, $x + $r, $y - $r, $x + $r, $y + $r, $x - $r, $y + $r);
                break;
            case 'diamond':
                $pts = array($x, $y - $r, $x + $r, $y, $x, $y + $r, $x - $r, $y);
                break;
            case 'triangle':
                $pts = array($x, $y - $r, $x + $r, $y + $r, $x - $r, $y + $r);
                break;
            case 'triangle-down':
                $pts = array($x - $r, $y - $r, $x + $r, $y - $r, $x, $y + $r);
                break;
        }
        $lw = (float)$lineWidth;
        if ($lw > 0) {
            if ($pts) {
                $grow = array();
                for ($i = 0; $i < count($pts); $i += 2) {
                    $dx = $pts[$i] - $x;
                    $dy = $pts[$i + 1] - $y;
                    $grow[] = $x + $dx * ($r + $lw) / $r;
                    $grow[] = $y + $dy * ($r + $lw) / $r;
                }
                $this->polygon($grow, $lineColor);
            } else {
                $this->circle($x, $y, $r + $lw / 2, $lineColor);
            }
        }
        if ($pts) {
            $this->polygon($pts, $fill);
        } else {
            $this->circle($x, $y, $lw > 0 ? $r - $lw / 2 : $r, $fill);
        }
    }

    // ---------------------------------------------------------------- render

    function render()
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagettftext')) {
            $this->error = 'GD with FreeType is not available';
            return false;
        }
        if (!$this->findFonts()) {
            $this->error = 'no TrueType font found';
            return false;
        }
        $this->im = imagecreatetruecolor($this->W * $this->S, $this->H * $this->S);
        imagealphablending($this->im, true);
        $this->prepareSeries();
        $bgOpt = $this->o['chart']['backgroundColor'];
        $bg = $this->parseColor($bgOpt, array(255, 255, 255, 0));
        if ($bg[3] >= 100) {
            // no background of its own: a picture gets a white one (the page shows through otherwise)
            $bgOpt = '#ffffff';
            $bg = array(255, 255, 255, 0);
        }
        $this->bg = $bg;
        $this->bgGradient = $bgOpt;
        $this->dark = $this->isDarkColor($bg);
        imagefilledrectangle($this->im, 0, 0, $this->W * $this->S - 1, $this->H * $this->S - 1, $this->rgba(array($bg[0], $bg[1], $bg[2], 0)));
        $this->fill(0, 0, $this->W, $this->H, $bgOpt);
        $bw = (float)$this->get($this->o, 'chart.borderWidth', 0);
        $sp = $this->spacing();
        $top = $this->drawTitles($sp[0], false);
        $box = array($sp[3], $top, $this->W - $sp[1], $this->H - $sp[2]);
        $box = $this->layoutLegend($box);
        if (in_array($this->type, array('gauge', 'solidgauge'), true)) {
            $this->drawGauge($box);
        } elseif ($this->type == 'pie') {
            $this->drawPie($box);
        } elseif (!empty($this->o['chart']['polar'])) {
            $this->drawPolar($box);
        } else {
            $this->drawCartesian($box);
        }
        $this->drawTitles($sp[0], true);
        $this->drawLegend();
        if ($bw > 0) {
            $this->strokeRect($bw / 2, $bw / 2, $this->W - $bw, $this->H - $bw, $bw, $this->get($this->o, 'chart.borderColor', '#335cad'));
        }
        $out = imagecreatetruecolor($this->W, $this->H);
        imagecopyresampled($out, $this->im, 0, 0, 0, 0, $this->W, $this->H, $this->W * $this->S, $this->H * $this->S);
        $this->free($this->im);
        ob_start();
        imagepng($out);
        $png = ob_get_clean();
        $this->free($out);
        return $png;
    }

    // images are freed by PHP 8 itself; imagedestroy() is deprecated since PHP 8.5
    function free($im)
    {
        if (PHP_VERSION_ID < 80000) imagedestroy($im);
    }

    function spacing()
    {
        $sp = $this->get($this->o, 'chart.spacing', array(10, 10, 15, 10));
        if (!is_array($sp) || count($sp) < 4) $sp = array(10, 10, 15, 10);
        foreach (array('spacingTop' => 0, 'spacingRight' => 1, 'spacingBottom' => 2, 'spacingLeft' => 3) as $k => $i) {
            if (isset($this->o['chart'][$k])) $sp[$i] = $this->o['chart'][$k];
        }
        return array((float)$sp[0], (float)$sp[1], (float)$sp[2], (float)$sp[3]);
    }

    function drawTitles($top, $draw)
    {
        $sp = $this->spacing();
        $any = false;
        foreach (array('title', 'subtitle') as $k) {
            $t = $this->get($this->o, $k . '.text');
            if ($t === null || $t === '') continue;
            $st = $this->textStyle($this->get($this->o, $k . '.style'), array('color' => $k == 'title' ? '#333333' : '#666666', 'fontSize' => $k == 'title' ? '18px' : '12px'));
            $al = $this->get($this->o, $k . '.align', 'center');
            $x = $al == 'left' ? $sp[3] : ($al == 'right' ? $this->W - $sp[1] : $this->W / 2);
            $lines = explode("\n", $this->plain($t));
            foreach ($lines as $line) {
                if ($draw) $this->text($x, $top, $line, $st, $al, 'top');
                $top += $st['size'] * 1.25;
            }
            $top += 2;
            $any = true;
        }
        return $any ? $top + (float)$this->get($this->o, 'title.margin', 15) - 4 : $top;
    }

    // ---------------------------------------------------------------- series

    function prepareSeries()
    {
        $list = isset($this->o['series']) && is_array($this->o['series']) ? $this->o['series'] : array();
        $colors = isset($this->o['colors']) && is_array($this->o['colors']) && count($this->o['colors']) ? $this->o['colors'] : array('#7cb5ec');
        $symbols = array('circle', 'diamond', 'square', 'triangle', 'triangle-down');
        $polar = !empty($this->o['chart']['polar']);
        $windCount = count($list);
        foreach ($list as $i => $s) {
            if (!is_array($s)) continue;
            $type = isset($s['type']) && $s['type'] ? $s['type'] : $this->type;
            if ($type == '') $type = 'line';
            $opt = array();
            foreach ($this->layers as $layer) {
                $opt = $this->merge($opt, $this->get($layer, 'plotOptions.series', array()), $this->get($layer, 'plotOptions.' . $type, array()));
            }
            $opt = $this->merge($opt, $s);
            $color = isset($s['color']) ? $s['color'] : $colors[$i % count($colors)];
            if ($polar && !isset($s['color']) && $windCount > 1) {
                // speed classes of a wind rose: light to dark, as on the page
                $r = $i / ($windCount - 1);
                $color = $r < 0.5 ? $this->tween($this->parseColor('#c6e2f7'), $this->parseColor('#3a7bd5'), $r * 2)
                    : $this->tween($this->parseColor('#3a7bd5'), $this->parseColor('#7b1fa2'), ($r - 0.5) * 2);
            }
            $marker = isset($opt['marker']) && is_array($opt['marker']) ? $opt['marker'] : array();
            if (!isset($marker['symbol'])) $marker['symbol'] = $symbols[$i % count($symbols)];
            $opt['marker'] = $marker;
            $points = array();
            $data = isset($s['data']) && is_array($s['data']) ? $s['data'] : array();
            foreach ($data as $n => $p) {
                $points[] = $this->point($p, $n, $type);
            }
            if (isset($s['chartsGap']) && $s['chartsGap'] > 0) {
                $withGaps = array();
                foreach ($points as $n => $p) {
                    if ($n && $p['x'] - $points[$n - 1]['x'] > $s['chartsGap']) $withGaps[] = array('x' => ($p['x'] + $points[$n - 1]['x']) / 2, 'y' => null, 'low' => null, 'high' => null);
                    $withGaps[] = $p;
                }
                $points = $withGaps;
            }
            $this->series[] = array('opt' => $opt, 'type' => $type, 'color' => $color, 'points' => $points, 'index' => $i,
                'name' => isset($s['name']) ? $this->plain($s['name']) : '',
                'visible' => !isset($s['visible']) || $s['visible'] !== false,
                'xAxis' => isset($s['xAxis']) ? (int)$s['xAxis'] : 0, 'yAxis' => isset($s['yAxis']) ? (int)$s['yAxis'] : 0);
        }
    }

    function point($p, $n, $type)
    {
        $range = in_array($type, array('arearange', 'areasplinerange', 'columnrange'), true);
        $pt = array('x' => $n, 'y' => null, 'low' => null, 'high' => null);
        if (is_array($p) && $this->isList($p)) {
            $c = count($p);
            if ($type == 'heatmap' && $c >= 3) {
                $pt['x'] = $p[0];
                $pt['y'] = $p[1];
                $pt['value'] = $p[2];
            } elseif ($range) {
                if ($c >= 3) {
                    $pt['x'] = $p[0];
                    $pt['low'] = $p[1];
                    $pt['high'] = $p[2];
                } elseif ($c == 2) {
                    $pt['low'] = $p[0];
                    $pt['high'] = $p[1];
                }
                $pt['y'] = $pt['high'];
            } elseif ($c >= 2) {
                $pt['x'] = $p[0];
                $pt['y'] = $p[1];
            } elseif ($c == 1) {
                $pt['y'] = $p[0];
            }
        } elseif (is_array($p)) {
            $pt = array_merge($pt, $p);
            if ($range && isset($p['high'])) $pt['y'] = $p['high'];
        } elseif (is_numeric($p)) {
            $pt['y'] = $p;
        }
        foreach (array('x', 'y', 'low', 'high') as $k) {
            if (isset($pt[$k]) && $pt[$k] !== null && !is_numeric($pt[$k])) $pt[$k] = null;
            if (isset($pt[$k]) && $pt[$k] !== null) $pt[$k] = (float)$pt[$k];
        }
        return $pt;
    }

    function visibleSeries()
    {
        $out = array();
        foreach ($this->series as $s) {
            if ($s['visible']) $out[] = $s;
        }
        return $out;
    }

    function isLineType($t)
    {
        return in_array($t, array('line', 'spline', 'area', 'areaspline', 'arearange', 'areasplinerange'), true);
    }

    function isColumnType($t)
    {
        return in_array($t, array('column', 'bar', 'columnrange'), true);
    }

    // ---------------------------------------------------------------- legend

    function legendItems()
    {
        $items = array();
        if ($this->type == 'pie') {
            foreach ($this->series as $s) {
                $colors = $this->pieColors($s);
                foreach ($s['points'] as $n => $p) {
                    if (!isset($p['y']) || $p['y'] === null) continue;
                    $items[] = array('name' => isset($p['name']) ? $this->plain($p['name']) : (isset($p['title']) ? $p['title'] : 'Slice ' . $n), 'color' => $colors[$n % count($colors)], 'symbol' => 'circle', 'series' => null);
                }
                if (!$this->get($s['opt'], 'showInLegend', false)) $items = array();
            }
            return $items;
        }
        if ($this->type == 'heatmap') return array();
        foreach ($this->series as $s) {
            if (in_array($s['type'], array('gauge', 'solidgauge'), true)) continue;
            if ($this->get($s['opt'], 'showInLegend', true) === false) continue;
            if ($this->type == 'bar' && $this->get($s['opt'], 'colorByPoint')) continue;
            $sym = ($this->isLineType($s['type']) && !in_array($s['type'], array('arearange', 'areasplinerange'), true) && !in_array($s['type'], array('area', 'areaspline'), true)) ? 'line' : ($s['type'] == 'scatter' ? 'marker' : 'circle');
            $items[] = array('name' => $s['name'], 'color' => $s['visible'] ? $s['color'] : $this->get($this->o, 'legend.itemHiddenStyle.color', '#cccccc'), 'symbol' => $sym, 'series' => $s, 'hidden' => !$s['visible']);
        }
        return $items;
    }

    function layoutLegend($box)
    {
        $this->legend = null;
        $lg = isset($this->o['legend']) ? $this->o['legend'] : array();
        if (isset($lg['enabled']) && $lg['enabled'] === false) return $box;
        if ($this->type == 'heatmap') return $this->layoutColorLegend($box);
        $items = $this->legendItems();
        if (!count($items)) return $box;
        $st = $this->textStyle($this->get($lg, 'itemStyle'), array('color' => '#333333', 'fontSize' => '12px', 'fontWeight' => 'bold'));
        $pad = (float)$this->get($lg, 'padding', 8);
        $symW = (float)$this->get($lg, 'symbolWidth', 16);
        $symPad = (float)$this->get($lg, 'symbolPadding', 5);
        $dist = (float)$this->get($lg, 'itemDistance', 20);
        $rowH = max($st['size'] * 1.25, 14);
        $vertical = $this->get($lg, 'layout') == 'vertical';
        $align = $this->get($lg, 'align', 'center');
        $valign = $this->get($lg, 'verticalAlign', 'bottom');
        foreach ($items as $k => $it) {
            $sw = ($it['symbol'] == 'line') ? $symW : 12;
            $items[$k]['sw'] = $sw;
            $items[$k]['w'] = $sw + $symPad + $this->textSize($it['name'], $st)[0];
        }
        $maxW = ($box[2] - $box[0]) - 2 * $pad;
        $rows = array();
        if ($vertical) {
            foreach ($items as $it) $rows[] = array($it);
        } else {
            $row = array();
            $w = 0;
            foreach ($items as $it) {
                $add = ($row ? $dist : 0) + $it['w'];
                if ($row && $w + $add > $maxW) {
                    $rows[] = $row;
                    $row = array();
                    $w = 0;
                    $add = $it['w'];
                }
                $row[] = $it;
                $w += $add;
            }
            if ($row) $rows[] = $row;
        }
        $width = 0;
        foreach ($rows as $row) {
            $w = 0;
            foreach ($row as $n => $it) $w += ($n ? $dist : 0) + $it['w'];
            $width = max($width, $w);
        }
        $width = min($width + 2 * $pad, $box[2] - $box[0]);
        $height = count($rows) * $rowH + 2 * $pad - 4;
        $margin = (float)$this->get($lg, 'margin', 12);
        if ($vertical && $align != 'center') {
            $x = $align == 'left' ? $box[0] : $box[2] - $width;
            $y = $valign == 'top' ? $box[1] : ($valign == 'bottom' ? $box[3] - $height : ($box[1] + $box[3] - $height) / 2);
            if ($align == 'left') $box[0] += $width + $margin;
            else $box[2] -= $width + $margin;
        } else {
            $x = $align == 'left' ? $box[0] : ($align == 'right' ? $box[2] - $width : ($box[0] + $box[2] - $width) / 2);
            if ($valign == 'top') {
                $y = $box[1];
                $box[1] += $height + $margin;
            } else {
                $y = $box[3] - $height;
                $box[3] -= $height + $margin / 2;
            }
        }
        $this->legend = array('x' => $x, 'y' => $y, 'w' => $width, 'h' => $height, 'rows' => $rows, 'st' => $st, 'pad' => $pad, 'rowH' => $rowH, 'dist' => $dist, 'symPad' => $symPad, 'vertical' => $vertical);
        return $box;
    }

    function drawLegend()
    {
        if (empty($this->legend)) return;
        $L = $this->legend;
        if (isset($L['color'])) {
            $this->drawColorLegend();
            return;
        }
        $lg = $this->o['legend'];
        $bgc = $this->get($lg, 'backgroundColor');
        if ($bgc) $this->fill($L['x'], $L['y'], $L['w'], $L['h'], $bgc);
        $bw = (float)$this->get($lg, 'borderWidth', 0);
        if ($bw > 0) $this->strokeRect($L['x'], $L['y'], $L['w'], $L['h'], $bw, $this->get($lg, 'borderColor', '#999999'));
        $y = $L['y'] + $L['pad'];
        foreach ($L['rows'] as $row) {
            $w = 0;
            foreach ($row as $n => $it) $w += ($n ? $L['dist'] : 0) + $it['w'];
            $x = $L['vertical'] ? $L['x'] + $L['pad'] : $L['x'] + ($L['w'] - $w) / 2;
            $cy = $y + $L['rowH'] / 2 - 1;
            foreach ($row as $it) {
                $hidden = !empty($it['hidden']);
                $s = $it['series'];
                if ($hidden) $s['color'] = $it['color'];
                if ($it['symbol'] == 'line') {
                    $this->line(array($x, $cy, $x + $it['sw'], $cy), min(2, (float)$this->get($s['opt'], 'lineWidth', 2)), $it['color'], $this->get($s['opt'], 'dashStyle'));
                    if ($this->markersOn($s, 100)) {
                        if ($hidden) $s['opt']['marker']['fillColor'] = $it['color'];
                        $this->drawMarker($s, $x + $it['sw'] / 2, $cy, null, 1);
                    }
                } elseif ($it['symbol'] == 'marker') {
                    if ($hidden) $s['opt']['marker']['fillColor'] = $it['color'];
                    $this->drawMarker($s, $x + 6, $cy, null, 1);
                } else {
                    $this->circle($x + 6, $cy, 6, $it['color']);
                }
                $st = $L['st'];
                if ($hidden) $st['color'] = $this->get($this->o, 'legend.itemHiddenStyle.color', '#cccccc');
                $this->text($x + $it['sw'] + $L['symPad'], $cy, $it['name'], $st, 'left', 'middle');
                $x += $it['w'] + $L['dist'];
            }
            $y += $L['rowH'];
        }
    }

    function layoutColorLegend($box)
    {
        $ca = isset($this->o['colorAxis']) ? $this->o['colorAxis'] : array();
        $lg = $this->o['legend'];
        $vertical = $this->get($lg, 'layout') == 'vertical';
        $st = $this->textStyle($this->get($ca, 'labels.style'), array('color' => '#666666', 'fontSize' => '11px'));
        list($min, $max) = $this->colorRange();
        $ticks = $this->linearTicks($min, $max, $vertical ? 150 : 200, $vertical ? 50 : 100, false, false);
        $labW = 0;
        foreach ($ticks as $t) $labW = max($labW, $this->textSize($this->numberFormat($t), $st)[0]);
        if ($vertical) {
            $w = 12 + 6 + $labW + 16;
            $h = min(200, ($box[3] - $box[1]) * 0.8);
            $x = $box[2] - $w;
            $y = ($box[1] + $box[3] - $h) / 2;
            $box[2] -= $w + 12;
        } else {
            $w = min(300, ($box[2] - $box[0]) * 0.8);
            $h = 12 + 6 + $st['size'] * 1.3 + 16;
            $x = ($box[0] + $box[2] - $w) / 2;
            $y = $box[3] - $h;
            $box[3] -= $h + 8;
        }
        $this->legend = array('color' => true, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'vertical' => $vertical, 'st' => $st, 'min' => $min, 'max' => $max, 'ticks' => $ticks);
        return $box;
    }

    function drawColorLegend()
    {
        $L = $this->legend;
        $bgc = $this->get($this->o['legend'], 'backgroundColor');
        if ($bgc) $this->fill($L['x'], $L['y'], $L['w'], $L['h'], $bgc);
        $span = ($L['max'] - $L['min']) ?: 1;
        $classes = $this->get($this->o, 'colorAxis.dataClasses');
        if ($L['vertical']) {
            $bx = $L['x'] + 8;
            $by = $L['y'] + 8;
            $bh = $L['h'] - 16;
            for ($i = 0; $i < $bh; $i += 0.5) {
                $v = $L['max'] - $span * $i / $bh;
                $this->rect($bx, $by + $i, 12, 0.5, $this->colorOf($v));
            }
            foreach ($L['ticks'] as $t) {
                $yy = $by + ($L['max'] - $t) / $span * $bh;
                $this->text($bx + 18, $yy, $this->numberFormat($t), $L['st'], 'left', 'middle');
            }
        } else {
            $bx = $L['x'];
            $by = $L['y'] + 4;
            $bw = $L['w'];
            for ($i = 0; $i < $bw; $i += 0.5) {
                $this->rect($bx + $i, $by, 0.5, 12, $this->colorOf($L['min'] + $span * $i / $bw));
            }
            foreach ($L['ticks'] as $t) {
                $xx = $bx + ($t - $L['min']) / $span * $bw;
                $this->text($xx, $by + 16, $this->numberFormat($t), $L['st'], 'center', 'top');
            }
        }
        unset($classes);
    }

    // ---------------------------------------------------------------- colour axis (heatmap)

    function colorRange()
    {
        $min = INF;
        $max = -INF;
        foreach ($this->visibleSeries() as $s) {
            foreach ($s['points'] as $p) {
                if (isset($p['value']) && is_numeric($p['value'])) {
                    $min = min($min, $p['value']);
                    $max = max($max, $p['value']);
                }
            }
        }
        if ($min === INF) {
            $min = 0;
            $max = 1;
        }
        $ca = isset($this->o['colorAxis']) ? $this->o['colorAxis'] : array();
        if (isset($ca['min']) && is_numeric($ca['min'])) $min = (float)$ca['min'];
        if (isset($ca['max']) && is_numeric($ca['max'])) $max = (float)$ca['max'];
        if ($max == $min) $max = $min + 1;
        // the colour axis ends on round values as the page does
        $ticks = $this->linearTicks($min, $max, 200, 72, !isset($ca['min']), !isset($ca['max']));
        if (count($ticks)) {
            if (!isset($ca['min'])) $min = min($min, $ticks[0]);
            if (!isset($ca['max'])) $max = max($max, end($ticks));
        }
        return array($min, $max);
    }

    function colorOf($v)
    {
        $ca = isset($this->o['colorAxis']) ? $this->o['colorAxis'] : array();
        if (!empty($ca['dataClasses']) && is_array($ca['dataClasses'])) {
            foreach ($ca['dataClasses'] as $dc) {
                if ((!isset($dc['from']) || $v >= $dc['from']) && (!isset($dc['to']) || $v <= $dc['to'])) return $this->parseColor($dc['color'], array(200, 200, 200, 0));
            }
            return $this->parseColor($this->get($this->o, 'plotOptions.heatmap.nullColor', '#f7f7f7'));
        }
        if ($this->colorMinMax === null) $this->colorMinMax = $this->colorRange();
        list($min, $max) = $this->colorMinMax;
        $r = max(0, min(1, ($v - $min) / (($max - $min) ?: 1)));
        if (!empty($ca['reversed'])) $r = 1 - $r;
        if (!empty($ca['stops']) && is_array($ca['stops'])) return $this->stopColor($ca['stops'], $r);
        $a = $this->parseColor(isset($ca['minColor']) ? $ca['minColor'] : '#e6ebf5', array(230, 235, 245, 0));
        $b = $this->parseColor(isset($ca['maxColor']) ? $ca['maxColor'] : '#003399', array(0, 51, 153, 0));
        return $this->tween($a, $b, $r);
    }

    // ---------------------------------------------------------------- ticks

    function normalizeInterval($interval, $multiples = null, $mag = null)
    {
        if ($interval <= 0) return 1;
        if ($mag === null) $mag = pow(10, floor(log10($interval)));
        $norm = $interval / $mag;
        if (!$multiples) $multiples = array(1, 2, 2.5, 5, 10);
        $res = $multiples[count($multiples) - 1];
        foreach ($multiples as $i => $m) {
            $next = isset($multiples[$i + 1]) ? $multiples[$i + 1] : $m;
            if ($norm <= ($m + $next) / 2) {
                $res = $m;
                break;
            }
        }
        return $res * $mag;
    }

    function linearTicks($min, $max, $len, $pixInt, $startOnTick, $endOnTick, $interval = null)
    {
        if (!($max > $min)) return array($min);
        if (!$interval) $interval = $this->normalizeInterval(($max - $min) * $pixInt / max(1, $len));
        $first = $startOnTick ? floor($min / $interval + 1e-9) * $interval : ceil($min / $interval - 1e-9) * $interval;
        $last = $endOnTick ? ceil($max / $interval - 1e-9) * $interval : floor($max / $interval + 1e-9) * $interval;
        $ticks = array();
        for ($v = $first, $n = 0; $v <= $last + $interval * 1e-6 && $n < 200; $v += $interval, $n++) {
            $ticks[] = round($v / $interval) * $interval;
        }
        return $ticks;
    }

    // time ticks as Highcharts places them: a unit and a multiple, ticks on round local times
    function timeTicks($min, $max, $len, $pixInt)
    {
        $units = array(
            array('millisecond', 1, array(1, 2, 5, 10, 20, 25, 50, 100, 200, 500)),
            array('second', 1000, array(1, 2, 5, 10, 15, 30)),
            array('minute', 60000, array(1, 2, 5, 10, 15, 30)),
            array('hour', 3600000, array(1, 2, 3, 4, 6, 8, 12)),
            array('day', 86400000, array(1, 2)),
            array('week', 604800000, array(1, 2)),
            array('month', 2592000000, array(1, 2, 3, 4, 6)),
            array('year', 31556952000, null),
        );
        $approx = ($max - $min) * $pixInt / max(1, $len);
        $unit = $units[count($units) - 1];
        foreach ($units as $i => $u) {
            if (!isset($units[$i + 1])) {
                $unit = $u;
                break;
            }
            $nx = $units[$i + 1];
            $lastM = $u[2] ? $u[2][count($u[2]) - 1] : 1;
            if ($approx <= ($u[1] * $lastM + $nx[1] * ($nx[2] ? $nx[2][0] : 1)) / 2) {
                $unit = $u;
                break;
            }
        }
        if ($unit[0] == 'year') {
            $count = max(1, $this->normalizeInterval($approx / $unit[1]));
        } else {
            $count = $this->normalizeInterval($approx / $unit[1], $unit[2], 1);
            if ($unit[0] != 'millisecond') $count = max(1, round($count));
        }
        $ticks = array();
        $name = $unit[0];
        if ($name == 'month' || $name == 'year') {
            $t = (int)floor($min / 1000);
            $y = (int)gmdate('Y', $t);
            $m = (int)gmdate('n', $t);
            if ($name == 'year') {
                $y = (int)(floor($y / $count) * $count);
                $m = 1;
            } else {
                $m = (int)(floor(($m - 1) / $count) * $count) + 1;
            }
            for ($n = 0; $n < 500; $n++) {
                $v = gmmktime(0, 0, 0, $m, 1, $y) * 1000.0;
                if ($v > $max) break;
                if ($v >= $min) $ticks[] = $v;
                if ($name == 'year') $y += $count;
                else $m += $count;
            }
        } else {
            $interval = $unit[1] * $count;
            $start = floor($min / $interval) * $interval;
            if ($name == 'day' && $count > 1) {
                $day = floor($min / 86400000) * 86400000;
                $start = $day - (((int)gmdate('j', (int)($day / 1000))) % $count) * 86400000;
            }
            if ($name == 'week') {
                // weeks start on Monday
                $start = floor(($min - 4 * 86400000) / $interval) * $interval + 4 * 86400000;
            }
            for ($v = $start, $n = 0; $v <= $max && $n < 500; $v += $interval, $n++) {
                if ($v >= $min) $ticks[] = $v;
            }
        }
        return array($ticks, $name);
    }

    function timeRank($v, $unit)
    {
        $order = array('millisecond', 'second', 'minute', 'hour', 'day', 'week', 'month', 'year');
        $t = (int)floor($v / 1000);
        $ms = fmod($v, 1000);
        $rank = 'millisecond';
        if ($ms == 0) $rank = 'second';
        if ($rank == 'second' && gmdate('s', $t) == '00') $rank = 'minute';
        if ($rank == 'minute' && gmdate('i', $t) == '00') $rank = 'hour';
        if ($rank == 'hour' && gmdate('H', $t) == '00') $rank = 'day';
        if ($rank == 'day' && gmdate('j', $t) == '1') $rank = 'month';
        if ($rank == 'month' && gmdate('n', $t) == '1') $rank = 'year';
        // a label never goes below the unit of the ticks
        return array_search($rank, $order) > array_search($unit, $order) ? $rank : $unit;
    }

    function timeLabel($axis, $v, $unit)
    {
        $f = array('millisecond' => '%H:%M:%S.%L', 'second' => '%H:%M:%S', 'minute' => '%H:%M', 'hour' => '%H:%M', 'day' => '%e. %b', 'week' => '%e. %b', 'month' => "%b '%y", 'year' => '%Y');
        $own = isset($axis['opt']['dateTimeLabelFormats']) && is_array($axis['opt']['dateTimeLabelFormats']) ? $axis['opt']['dateTimeLabelFormats'] : array();
        foreach ($own as $k => $fmt) {
            if (is_array($fmt)) $fmt = isset($fmt['main']) ? $fmt['main'] : reset($fmt);
            if (is_string($fmt)) $f[$k] = $fmt;
        }
        $rank = $this->timeRank($v, $unit);
        return $this->dateFormat($f[$rank], $v);
    }

    // ---------------------------------------------------------------- axes

    function axisLog($opt)
    {
        if ($this->get($opt, 'type') != 'logarithmic') return null;
        $custom = isset($opt['custom']) && is_array($opt['custom']) ? $opt['custom'] : array();
        if (!empty($custom['chartsSymLog'])) {
            return array('sym', 0);
        }
        if (isset($custom['chartsLogBase']) && is_numeric($custom['chartsLogBase'])) {
            return array(!empty($custom['chartsLogDown']) ? 'down' : 'base', (float)$custom['chartsLogBase']);
        }
        return array('log', 0);
    }

    function toLin($axis, $v)
    {
        if (!$axis['log']) return $v;
        list($mode, $base) = $axis['log'];
        if ($mode == 'sym') {
            $a = abs($v);
            if ($a < 10) $a += (10 - $a) / 10;
            $r = log10($a);
            return $v < 0 ? -$r : $r;
        }
        if ($mode == 'down') return -log10(max($base - $v, 1e-12));
        if ($mode == 'base') return log10(max($v - $base, 1e-12));
        return log10(max($v, 1e-12));
    }

    function fromLin($axis, $v)
    {
        if (!$axis['log']) return $v;
        list($mode, $base) = $axis['log'];
        if ($mode == 'sym') {
            $r = pow(10, abs($v));
            if ($r < 10) $r = 10 * ($r - 1) / 9;
            return $v < 0 ? -$r : $r;
        }
        if ($mode == 'down') return $base - pow(10, -$v);
        if ($mode == 'base') return pow(10, $v) + $base;
        return pow(10, $v);
    }

    function validOnAxis($axis, $v)
    {
        if ($v === null || !is_numeric($v)) return false;
        if (!$axis['log']) return true;
        list($mode, $base) = $axis['log'];
        if ($mode == 'sym') return true;
        if ($mode == 'down') return $v < $base;
        return $v > $base;
    }

    // pixel of a value on an axis
    function pos($axis, $v)
    {
        if ($axis['cat']) {
            $l = $v;
        } else {
            $l = $this->toLin($axis, $v);
        }
        $span = ($axis['lmax'] - $axis['lmin']) ?: 1;
        $r = ($l - $axis['lmin']) / $span;
        if ($axis['reversed']) $r = 1 - $r;
        if ($axis['horiz']) return $axis['start'] + $r * $axis['len'];
        return $axis['start'] + $axis['len'] - $r * $axis['len'];
    }

    // data extremes of the series on an axis (stacks summed, thresholds of areas and columns)
    function extremes($which, $idx)
    {
        $min = INF;
        $max = -INF;
        $th = null;
        $stacks = array();
        foreach ($this->visibleSeries() as $s) {
            $sa = ($which == 'x') ? $s['xAxis'] : $s['yAxis'];
            if ($sa != $idx && !($sa >= count($which == 'x' ? $this->xAxes : $this->yAxes) && $idx == 0)) continue;
            $type = $s['type'];
            $stack = $this->get($s['opt'], 'stacking');
            foreach ($s['points'] as $p) {
                if ($which == 'x') {
                    $vals = array($p['x']);
                    if (isset($p['x2'])) $vals[] = $p['x2'];
                } else {
                    if ($type == 'xrange') {
                        $vals = array($p['y']);
                    } elseif (in_array($type, array('arearange', 'areasplinerange', 'columnrange'), true)) {
                        $vals = array($p['low'], $p['high']);
                    } elseif ($stack && $p['y'] !== null) {
                        $key = $type . '|' . (string)$p['x'] . '|' . ($p['y'] < 0 ? '-' : '+');
                        $stacks[$key] = (isset($stacks[$key]) ? $stacks[$key] : 0) + $p['y'];
                        $vals = array($stacks[$key]);
                    } else {
                        $vals = array($p['y']);
                    }
                }
                foreach ($vals as $v) {
                    if ($v === null || !is_numeric($v)) continue;
                    if ($which == 'y' && isset($this->yAxes[$idx]) && !$this->validOnAxis($this->yAxes[$idx], $v)) continue;
                    $min = min($min, $v);
                    $max = max($max, $v);
                }
            }
            if ($which == 'y' && in_array($type, array('area', 'areaspline', 'column', 'bar'), true)) {
                $t = array_key_exists('threshold', $s['opt']) ? $s['opt']['threshold'] : 0;
                if ($t !== null && is_numeric($t) && (!isset($this->yAxes[$idx]) || !$this->yAxes[$idx]['log'])) {
                    $th = (float)$t;
                }
            }
        }
        if ($th !== null && $min !== INF) {
            $min = min($min, $th);
            $max = max($max, $th);
        }
        return array($min, $max, $th);
    }

    // part of the plot height taken by a vertical axis (top and height in pixels or "70%")
    function paneOf($opt, $full)
    {
        $part = function ($v, $def) use ($full) {
            if ($v === null || $v === '') return $def;
            if (is_string($v) && substr(trim($v), -1) == '%') return $full * (float)$v / 100;
            return is_numeric($v) ? (float)$v : $def;
        };
        $top = max(0, min($full, $part($this->get($opt, 'top'), 0)));
        $len = max(1, min($full - $top, $part($this->get($opt, 'height'), $full - $top)));
        return array($top, $len);
    }

    function buildAxes($plotW, $plotH)
    {
        $this->xAxes = array();
        $this->yAxes = array();
        $bar = ($this->type == 'bar');
        foreach ($this->o['xAxis'] as $i => $opt) {
            $cats = isset($opt['categories']) && is_array($opt['categories']) ? $opt['categories'] : null;
            $type = $this->get($opt, 'type', 'linear');
            if ($bar || $type == 'category') {
                $cats = $this->categoryNames();
            }
            $this->xAxes[$i] = array('opt' => $opt, 'which' => 'x', 'horiz' => !$bar, 'cat' => $cats !== null, 'cats' => $cats, 'type' => $type, 'log' => null,
                'reversed' => $bar ? !$this->get($opt, 'reversed', false) : (bool)$this->get($opt, 'reversed', false), 'opposite' => (bool)$this->get($opt, 'opposite', false));
        }
        foreach ($this->o['yAxis'] as $i => $opt) {
            $cats = isset($opt['categories']) && is_array($opt['categories']) ? $opt['categories'] : null;
            $this->yAxes[$i] = array('opt' => $opt, 'which' => 'y', 'horiz' => $bar, 'cat' => false, 'cats' => $cats, 'type' => $this->get($opt, 'type', 'linear'), 'log' => $this->axisLog($opt),
                'reversed' => (bool)$this->get($opt, 'reversed', false), 'opposite' => (bool)$this->get($opt, 'opposite', false));
        }
        foreach ($this->yAxes as $i => $a) {
            if (!$a['log']) continue;
            $any = false;
            foreach ($this->visibleSeries() as $s) {
                if ($s['yAxis'] != $i) continue;
                foreach ($s['points'] as $p) {
                    foreach (array('y', 'low', 'high') as $k) {
                        if (isset($p[$k]) && $p[$k] !== null && $this->validOnAxis($a, $p[$k])) $any = true;
                    }
                }
            }
            if (!$any) {
                $this->yAxes[$i]['log'] = null;
                $this->yAxes[$i]['type'] = 'linear';
            }
        }
        foreach ($this->xAxes as $i => $a) $this->xAxes[$i] = $this->axisRange($a, $i, $bar ? $plotH : $plotW);
        foreach ($this->yAxes as $i => $a) {
            $pane = $this->paneOf($a['opt'], $plotH);
            $this->yAxes[$i] = $this->axisRange($a, $i, $bar ? $plotW : $pane[1]);
        }
        $this->alignTicks();
    }

    function categoryNames()
    {
        $names = array();
        foreach ($this->series as $s) {
            foreach ($s['points'] as $n => $p) {
                if (!isset($names[$n])) $names[$n] = isset($p['name']) ? $this->plain($p['name']) : (string)$n;
            }
        }
        if (isset($this->o['xAxis'][0]['categories']) && is_array($this->o['xAxis'][0]['categories'])) $names = $this->o['xAxis'][0]['categories'];
        return array_values($names);
    }

    function axisRange($a, $i, $len)
    {
        $a = $this->axisRangeOf($a, $i, $len);
        // an axis switched off (visible: false) takes no room and draws nothing
        $a['hidden'] = ($this->get($a['opt'], 'visible', true) === false);
        if ($a['hidden']) $a['empty'] = true;
        return $a;
    }

    function axisRangeOf($a, $i, $len)
    {
        $opt = $a['opt'];
        $a['len'] = $len;
        if ($a['cat']) {
            $n = max(1, count($a['cats']));
            $a['lmin'] = -0.5;
            $a['lmax'] = $n - 0.5;
            $a['ticks'] = range(0, $n - 1);
            $a['min'] = $a['lmin'];
            $a['max'] = $a['lmax'];
            return $a;
        }
        list($dmin, $dmax, $threshold) = $this->extremes($a['which'], $i);
        $hasMin = isset($opt['min']) && is_numeric($opt['min']);
        $hasMax = isset($opt['max']) && is_numeric($opt['max']);
        if ($hasMin) $dmin = (float)$opt['min'];
        if ($hasMax) $dmax = (float)$opt['max'];
        $a['empty'] = false;
        if ($dmin === INF || $dmax === -INF) {
            $a['empty'] = !$hasMin && !$hasMax && $a['cats'] === null;
            $dmin = 0;
            $dmax = 1;
        }
        if ($a['cats'] !== null && $a['which'] == 'y') {
            // categories of state bars: rows 0..n-1
            if (!$hasMin) $dmin = 0;
            if (!$hasMax) $dmax = count($a['cats']) - 1;
            $a['lmin'] = $dmin - 0.5;
            $a['lmax'] = $dmax + 0.5;
            $a['min'] = $a['lmin'];
            $a['max'] = $a['lmax'];
            $a['ticks'] = range((int)$dmin, (int)$dmax);
            return $a;
        }
        $lmin = $this->toLin($a, $dmin);
        $lmax = $this->toLin($a, $dmax);
        if ($lmax == $lmin && !$hasMin && !$hasMax && $a['type'] != 'datetime' && !$a['empty']) {
            // one value: a single tick in the middle, as Highcharts shows a flat line
            $a['lmin'] = $lmin - 0.5;
            $a['lmax'] = $lmax + 0.5;
            $a['min'] = $this->fromLin($a, $a['lmin']);
            $a['max'] = $this->fromLin($a, $a['lmax']);
            $a['ticks'] = array($lmin);
            $a['unit'] = null;
            return $a;
        }
        if ($lmax == $lmin) {
            if ($a['type'] == 'datetime') {
                $lmin -= 3600000;
                $lmax += 3600000;
            } else {
                $d = $lmin == 0 ? 1 : abs($lmin) * 0.1;
                if (!$hasMin) $lmin -= $d;
                if (!$hasMax) $lmax += $d;
                if ($lmax == $lmin) $lmax = $lmin + 1;
            }
        }
        $span = $lmax - $lmin;
        if ($a['which'] == 'y') {
            // a bound given by the threshold of areas and columns stays where it is
            $thLin = ($threshold !== null) ? $this->toLin($a, $threshold) : null;
            if (!$hasMin && !($thLin !== null && abs($lmin - $thLin) < 1e-9)) $lmin -= $span * (float)$this->get($opt, 'minPadding', 0.05);
            if (!$hasMax && !($thLin !== null && abs($lmax - $thLin) < 1e-9)) $lmax += $span * (float)$this->get($opt, 'maxPadding', 0.05);
            if (!$a['log']) {
                if (!$hasMin && $dmin >= 0 && $lmin < 0) $lmin = 0;
                if (!$hasMax && $dmax <= 0 && $lmax > 0) $lmax = 0;
            }
        } else {
            // columns take half their width at the ends; scatter points get some room
            $pr = $this->pointRange($i);
            if ($pr > 0) {
                if (!$hasMin) $lmin -= $pr / 2;
                if (!$hasMax) $lmax += $pr / 2;
            } elseif ($this->scatterOnly($i) || isset($opt['minPadding']) || isset($opt['maxPadding'])) {
                if (!$hasMin) $lmin -= $span * (float)$this->get($opt, 'minPadding', 0.01);
                if (!$hasMax) $lmax += $span * (float)$this->get($opt, 'maxPadding', 0.01);
            }
        }
        if (isset($opt['minRange']) && $lmax - $lmin < $opt['minRange']) $lmax = $lmin + $opt['minRange'];
        $pix = (float)$this->get($opt, 'tickPixelInterval', $a['horiz'] ? 100 : 72);
        $startOnTick = (bool)$this->get($opt, 'startOnTick', $a['which'] == 'y');
        $endOnTick = (bool)$this->get($opt, 'endOnTick', $a['which'] == 'y');
        $a['unit'] = null;
        if (isset($opt['tickPositions']) && is_array($opt['tickPositions']) && count($opt['tickPositions'])) {
            $ticks = array();
            foreach ($opt['tickPositions'] as $t) $ticks[] = $a['log'] ? $this->toLin($a, $t) : (float)$t;
        } elseif ($a['type'] == 'datetime') {
            list($ticks, $a['unit']) = $this->timeTicks($lmin, $lmax, $len, $pix);
            if ($this->type == 'heatmap' && $a['which'] == 'x') {
                $ticks = $this->heatDayTicks($lmin, $lmax, $len);
            }
        } elseif ($a['log'] && $a['log'][0] == 'log') {
            $ticks = $this->plainLogTicks($lmin, $lmax, $len, $pix);
            if (count($ticks) >= 2) {
                if ($startOnTick && !$hasMin) $lmin = min($lmin, $ticks[0]);
                if ($endOnTick && !$hasMax) $lmax = max($lmax, $ticks[count($ticks) - 1]);
            }
        } elseif ($a['log']) {
            // own scales of the module: round values inside the data, no extension
            $ticks = $this->logTicks($a, $lmin, $lmax, $len);
        } else {
            $interval = isset($opt['tickInterval']) && $opt['tickInterval'] > 0 ? (float)$opt['tickInterval'] : null;
            $ticks = $this->linearTicks($lmin, $lmax, $len, $pix, $startOnTick && !$hasMin, $endOnTick && !$hasMax, $interval);
            if (count($ticks) >= 2) {
                if ($startOnTick && !$hasMin) $lmin = min($lmin, $ticks[0]);
                if ($endOnTick && !$hasMax) $lmax = max($lmax, $ticks[count($ticks) - 1]);
            }
        }
        $a['lmin'] = $lmin;
        $a['lmax'] = $lmax;
        $a['min'] = $this->fromLin($a, $lmin);
        $a['max'] = $this->fromLin($a, $lmax);
        $a['ticks'] = $ticks;
        return $a;
    }

    // closest distance between points of column series on an x axis
    function pointRange($idx)
    {
        $xs = array();
        foreach ($this->visibleSeries() as $s) {
            if ($s['xAxis'] != $idx || !$this->isColumnType($s['type'])) continue;
            foreach ($s['points'] as $p) {
                if (is_numeric($p['x'])) $xs[] = (float)$p['x'];
            }
        }
        if (!count($xs)) return 0;
        $xs = array_values(array_unique($xs));
        sort($xs);
        $d = INF;
        for ($i = 1; $i < count($xs); $i++) $d = min($d, $xs[$i] - $xs[$i - 1]);
        return $d === INF ? 0 : $d;
    }

    function scatterOnly($idx)
    {
        $any = false;
        foreach ($this->visibleSeries() as $s) {
            if ($s['xAxis'] != $idx) continue;
            if ($s['type'] != 'scatter') return false;
            $any = true;
        }
        return $any;
    }

    // day columns of a heatmap: labels under the middle of each day
    function heatDayTicks($min, $max, $len)
    {
        $day = 86400000;
        $days = max(1, round(($max - $min) / $day));
        $step = max(1, ceil($days / max(2, floor($len / 45))));
        $ticks = array();
        for ($t = $min + $day / 2; $t < $max; $t += $step * $day) $ticks[] = $t;
        return $ticks;
    }

    // ticks of a logarithmic axis in log10 units: whole orders, 1-2-4-6-8 within orders or round values
    function plainLogTicks($min, $max, $len, $pix)
    {
        $interval = ($max - $min) * $pix / max(1, $len);
        $out = array();
        if ($interval >= 0.5) {
            $interval = max(1, round($interval));
            for ($v = floor($min / $interval) * $interval; $v <= ceil($max / $interval) * $interval + 1e-9; $v += $interval) $out[] = $v;
            return $out;
        }
        if ($interval >= 0.08) {
            if ($interval > 0.3) $inter = array(1, 2, 4);
            elseif ($interval > 0.15) $inter = array(1, 2, 4, 6, 8);
            else $inter = array(1, 2, 3, 4, 5, 6, 7, 8, 9);
            $last = null;
            for ($i = floor($min); $i < $max + 1; $i++) {
                foreach ($inter as $m) {
                    $pos = log10(pow(10, $i) * $m);
                    if ($pos > $min && $last !== null) $out[] = $last;
                    if ($last !== null && $last > $max) return $out;
                    $last = $pos;
                }
            }
            return $out;
        }
        // less than an order: round values on the real scale
        $lo = pow(10, $min);
        $hi = pow(10, $max);
        $step = $this->normalizeInterval(($hi - $lo) * $pix / max(1, $len));
        for ($v = floor($lo / $step) * $step, $n = 0; $v <= ceil($hi / $step) * $step + $step * 1e-6 && $n < 100; $v += $step, $n++) {
            if ($v > 0) $out[] = log10(round($v / $step) * $step);
        }
        return $out;
    }

    // round values on a log scale, at least ~40 px apart
    function logTicks($a, $lmin, $lmax, $len)
    {
        $lo = $this->fromLin($a, $lmin);
        $hi = $this->fromLin($a, $lmax);
        $gap = ($lmax - $lmin) / max(2, min(8, floor($len / 40))) * 0.8;
        $picked = array();
        for ($k = 7; $k >= -3; $k--) {
            foreach (array(5, 2, 1) as $m) {
                $step = $m * pow(10, $k);
                if (($hi - $lo) / $step > 300) continue;
                for ($v = ceil($lo / $step) * $step; $v <= $hi; $v += $step) {
                    if (!$this->validOnAxis($a, $v)) continue;
                    $p = $this->toLin($a, (float)sprintf('%.12g', $v));
                    $ok = true;
                    foreach ($picked as $q) {
                        if (abs($q - $p) < $gap) {
                            $ok = false;
                            break;
                        }
                    }
                    if ($ok) $picked[] = $p;
                }
            }
        }
        sort($picked);
        return $picked;
    }

    // several value axes share the grid: the one with fewer ticks gets more (as alignTicks)
    function alignTicks()
    {
        if (count($this->yAxes) < 2 || $this->get($this->o, 'chart.alignTicks', true) === false) return;
        $max = 0;
        foreach ($this->yAxes as $a) {
            // the rows of state bars under lines are not aligned with the lines
            if ($a['cats'] !== null && $this->type != 'xrange') continue;
            if ($a['log'] || $a['cats'] !== null || isset($a['opt']['tickPositions'])) return;
            if (empty($a['empty'])) $max = max($max, count($a['ticks']));
        }
        foreach ($this->yAxes as $i => $a) {
            if (!empty($a['empty']) || $a['cats'] !== null) continue;
            $n = count($a['ticks']);
            if ($n < 2 || $n >= $max) continue;
            $step = $a['ticks'][1] - $a['ticks'][0];
            while (count($a['ticks']) < $max) {
                $a['ticks'][] = $a['ticks'][count($a['ticks']) - 1] + $step;
            }
            $a['lmax'] = max($a['lmax'], end($a['ticks']));
            $a['max'] = $a['lmax'];
            $this->yAxes[$i] = $a;
        }
    }

    function axisLabel($a, $v)
    {
        $opt = $a['opt'];
        if ($a['cats'] !== null) {
            $i = (int)round($v);
            return isset($a['cats'][$i]) ? $this->plain($a['cats'][$i]) : '';
        }
        $value = $a['log'] ? $this->fromLin($a, $v) : $v;
        if ($a['log']) $value = (float)sprintf('%.12g', $value);
        $fmt = $this->get($opt, 'labels.format');
        if ($a['type'] == 'datetime' && $a['unit'] !== null && !$fmt) {
            return $this->timeLabel($a, $value, $a['unit']);
        }
        if ($fmt) return $this->format($fmt, array('value' => $value));
        if ($a['type'] == 'datetime') return $this->dateFormat('%e.%m', $value);
        // numbers of thousands get a short suffix, as on the page
        if (!$a['log'] && count($a['ticks']) > 1 && abs($a['ticks'][1] - $a['ticks'][0]) >= 1000 && abs($value) >= 1000) {
            foreach (array(1e9 => 'G', 1e6 => 'M', 1e3 => 'k') as $mul => $sym) {
                if (abs($value) >= $mul && fmod($value, $mul / 10) == 0) return $this->numberFormat($value / $mul) . $sym;
            }
        }
        return $this->numberFormat($value, -1, abs($value) >= 10000);
    }

    // ---------------------------------------------------------------- cartesian chart

    function drawCartesian($box)
    {
        $bar = ($this->type == 'bar');
        // first guess of the plot to place ticks, then the margins from the labels
        $left = $box[0];
        $right = $box[2];
        $top = $box[1];
        $bottom = $box[3];
        $this->buildAxes($right - $left, $bottom - $top);
        for ($pass = 0; $pass < 2; $pass++) {
            $marg = array('left' => 0, 'right' => 0, 'bottom' => 0, 'top' => 0);
            $own = array();
            $vertAxes = $bar ? $this->xAxes : $this->yAxes;
            $horAxes = $bar ? $this->yAxes : $this->xAxes;
            foreach ($vertAxes as $k => $a) {
                $w = $this->axisLabelWidth($a);
                $tw = $this->axisTitleSize($a);
                $side = $a['opposite'] ? 'right' : 'left';
                $need = $w + ($w > 0 ? 8 : 0) + ($tw > 0 ? $tw + 6 : 0);
                if (isset($a['opt']['offset']) && is_numeric($a['opt']['offset'])) {
                    // an axis of its own pane (state rows under lines) stands at the given offset
                    $vertAxes[$k]['offset'] = (float)$a['opt']['offset'];
                    $own[$side] = max(isset($own[$side]) ? $own[$side] : 0, $vertAxes[$k]['offset'] + $need);
                    continue;
                }
                $vertAxes[$k]['offset'] = $marg[$side];
                $marg[$side] += $need;
            }
            foreach ($own as $side => $need) $marg[$side] = max($marg[$side], $need);
            foreach ($horAxes as $k => $a) {
                $h = $this->axisLabelHeight($a);
                $tw = $this->axisTitleSize($a);
                $side = $a['opposite'] ? 'top' : 'bottom';
                $horAxes[$k]['offset'] = $marg[$side];
                $marg[$side] += $h + ($h > 0 ? 8 : 0) + ($tw > 0 ? $tw + 4 : 0);
            }
            if ($bar) {
                $this->xAxes = $vertAxes;
                $this->yAxes = $horAxes;
            } else {
                $this->yAxes = $vertAxes;
                $this->xAxes = $horAxes;
            }
            $px = $left + $marg['left'];
            $py = $top + $marg['top'];
            $pw = max(20, $right - $marg['right'] - $px);
            $ph = max(20, $bottom - $marg['bottom'] - $py);
            // a label of the last tick of a time axis may stick out to the right
            $this->plot = array($px, $py, $pw, $ph);
            $keepOffsets = array();
            foreach (array('xAxes', 'yAxes') as $list) {
                foreach ($this->$list as $k => $a) $keepOffsets[$list][$k] = $a['offset'];
            }
            $this->buildAxes($pw, $ph);
            foreach (array('xAxes', 'yAxes') as $list) {
                $arr = $this->$list;
                foreach ($arr as $k => $a) {
                    $arr[$k]['offset'] = $keepOffsets[$list][$k];
                }
                $this->$list = $arr;
            }
        }
        list($px, $py, $pw, $ph) = $this->plot;
        foreach ($this->xAxes as $k => $a) {
            $this->xAxes[$k]['start'] = $a['horiz'] ? $px : $py;
            $this->xAxes[$k]['len'] = $a['horiz'] ? $pw : $ph;
        }
        foreach ($this->yAxes as $k => $a) {
            $pane = $a['horiz'] ? array(0, $pw) : $this->paneOf($a['opt'], $ph);
            $this->yAxes[$k]['start'] = ($a['horiz'] ? $px : $py) + $pane[0];
            $this->yAxes[$k]['len'] = $pane[1];
        }
        // plot background and border
        $pbg = $this->get($this->o, 'chart.plotBackgroundColor');
        if ($pbg) $this->fill($px, $py, $pw, $ph, $pbg);
        foreach (array_merge($this->xAxes, $this->yAxes) as $a) $this->drawBands($a);
        foreach (array_merge($this->xAxes, $this->yAxes) as $a) $this->drawGrid($a);
        $this->drawSeriesAll();
        $this->repaintMargins();
        list($px, $py, $pw, $ph) = $this->plot;
        foreach ($this->markerQueue as $m) {
            // points outside the plot (an axis with its own min or max) stay hidden
            if ($m[1] < $px - 1 || $m[1] > $px + $pw + 1 || $m[2] < $py - 1 || $m[2] > $py + $ph + 1) continue;
            $this->drawMarker($m[0], $m[1], $m[2], $m[3], 1);
        }
        $pbw = (float)$this->get($this->o, 'chart.plotBorderWidth', 0);
        if ($pbw > 0) $this->strokeRect($px, $py, $pw, $ph, $pbw, $this->get($this->o, 'chart.plotBorderColor', '#cccccc'));
        foreach (array_merge($this->xAxes, $this->yAxes) as $a) $this->drawPlotLines($a);
        foreach (array_merge($this->xAxes, $this->yAxes) as $a) $this->drawAxis($a);
        $this->drawDataLabels();
    }

    function axisLabelWidth($a)
    {
        if (!empty($a['empty']) || $this->get($a['opt'], 'labels.enabled', true) === false) return 0;
        $st = $this->textStyle($this->get($a['opt'], 'labels.style'), array('fontSize' => '11px'));
        $w = 0;
        foreach ($a['ticks'] as $t) {
            if ($t < $a['lmin'] - 1e-9 || $t > $a['lmax'] + 1e-9) continue;
            $w = max($w, $this->textSize($this->axisLabel($a, $t), $st)[0]);
        }
        return $w;
    }

    function axisLabelHeight($a)
    {
        if (!empty($a['empty']) || $this->get($a['opt'], 'labels.enabled', true) === false) return 0;
        $st = $this->textStyle($this->get($a['opt'], 'labels.style'), array('fontSize' => '11px'));
        return $st['size'] * 1.2 + $this->labelGap($a) - 6;
    }

    // labels of a horizontal axis start below its tick marks
    function labelGap($a)
    {
        $tw = (float)$this->get($a['opt'], 'tickWidth', $a['which'] == 'x' ? 1 : 0);
        $tl = (float)$this->get($a['opt'], 'tickLength', 10);
        return ($tw > 0 && $tl > 6) ? $tl + 3 : 8;
    }

    function axisTitleSize($a)
    {
        if (!empty($a['hidden'])) return 0;
        $t = $this->get($a['opt'], 'title.text');
        if ($t === null || $t === '' || $t === false) return 0;
        $st = $this->textStyle($this->get($a['opt'], 'title.style'), array('fontSize' => '12px'));
        return $st['size'] * 1.2;
    }

    function drawBands($a)
    {
        $bands = $this->get($a['opt'], 'plotBands', array());
        if (!is_array($bands)) return;
        list($px, $py, $pw, $ph) = $this->plot;
        foreach ($bands as $b) {
            if (!isset($b['from']) || !isset($b['to'])) continue;
            if (!$this->validOnAxis($a, $b['from']) && !$this->validOnAxis($a, $b['to'])) continue;
            $f = $this->validOnAxis($a, $b['from']) ? $b['from'] : $a['min'];
            $t = $this->validOnAxis($a, $b['to']) ? $b['to'] : $a['max'];
            $p1 = max($a['start'], min($a['start'] + $a['len'], $this->pos($a, $f)));
            $p2 = max($a['start'], min($a['start'] + $a['len'], $this->pos($a, $t)));
            $color = isset($b['color']) ? $b['color'] : '#e6ebf5';
            if ($a['horiz']) {
                $this->rect(min($p1, $p2), $py, abs($p2 - $p1), $ph, $color);
            } else {
                $this->rect($px, min($p1, $p2), $pw, abs($p2 - $p1), $color);
            }
            $label = $this->get($b, 'label.text');
            if ($label) {
                $st = $this->textStyle($this->get($b, 'label.style'), array('fontSize' => '11px', 'color' => '#666666'));
                if ($a['horiz']) {
                    $this->text(min($p1, $p2) + 4, $py + 4, $this->plain($label), $st, 'left', 'top');
                } else {
                    $this->text($px + 4 + (float)$this->get($b, 'label.x', 0), min($p1, $p2) + 4, $this->plain($label), $st, 'left', 'top');
                }
            }
        }
    }

    function drawGrid($a)
    {
        if (!empty($a['empty'])) return;
        $opt = $a['opt'];
        $gw = (float)$this->get($opt, 'gridLineWidth', $a['which'] == 'y' ? 1 : 0);
        if ($gw <= 0) return;
        $color = $this->get($opt, 'gridLineColor', '#e6e6e6');
        $dash = $this->get($opt, 'gridLineDashStyle');
        list($px, $py, $pw, $ph) = $this->plot;
        $ticks = $a['ticks'];
        if ($a['cats'] !== null && $a['which'] == 'y' && ($this->type == 'xrange' || $this->get($a['opt'], 'top') !== null)) {
            // rows of state bars are separated by the grid
            $ticks = array();
            for ($v = $a['lmin']; $v <= $a['lmax'] + 1e-9; $v += 1) $ticks[] = $v;
        } elseif ($a['cat']) {
            $ticks = array();
            for ($v = $a['lmin']; $v <= $a['lmax'] + 1e-9; $v += 1) $ticks[] = $v;
        }
        foreach ($ticks as $t) {
            if ($t < $a['lmin'] - 1e-9 || $t > $a['lmax'] + 1e-9) continue;
            $p = $this->linPos($a, $t);
            if ($a['horiz']) {
                $this->line(array($p, $py, $p, $py + $ph), $gw, $color, $dash);
            } else {
                $this->line(array($px, $p, $px + $pw, $p), $gw, $color, $dash);
            }
        }
    }

    // pixel of a position already on the linear (log) scale
    function linPos($a, $l)
    {
        $span = ($a['lmax'] - $a['lmin']) ?: 1;
        $r = ($l - $a['lmin']) / $span;
        if ($a['reversed']) $r = 1 - $r;
        if ($a['horiz']) return $a['start'] + $r * $a['len'];
        return $a['start'] + $a['len'] - $r * $a['len'];
    }

    function drawPlotLines($a)
    {
        $lines = $this->get($a['opt'], 'plotLines', array());
        if (!is_array($lines)) return;
        list($px, $py, $pw, $ph) = $this->plot;
        foreach ($lines as $l) {
            if (!isset($l['value']) || !$this->validOnAxis($a, $l['value'])) continue;
            $p = $this->pos($a, $l['value']);
            if ($p < $a['start'] - 0.5 || $p > $a['start'] + $a['len'] + 0.5) continue;
            $color = isset($l['color']) ? $l['color'] : '#999999';
            $w = isset($l['width']) ? (float)$l['width'] : 1;
            $dash = isset($l['dashStyle']) ? $l['dashStyle'] : null;
            if ($a['horiz']) {
                $this->line(array($p, $py, $p, $py + $ph), $w, $color, $dash);
            } else {
                $this->line(array($px, $p, $px + $pw, $p), $w, $color, $dash);
            }
            $label = $this->get($l, 'label.text');
            if ($label) {
                $st = $this->textStyle($this->get($l, 'label.style'), array('fontSize' => '11px', 'color' => '#666666'));
                if ($a['horiz']) {
                    $this->text($p + 4, $py + 4, $this->plain($label), $st, 'left', 'top');
                } elseif ($this->get($l, 'label.align') == 'right') {
                    $this->text($px + $pw + (float)$this->get($l, 'label.x', -4), $p - 3, $this->plain($label), $st, 'right', 'bottom');
                } else {
                    $this->text($px + 4, $p - 3, $this->plain($label), $st, 'left', 'bottom');
                }
            }
        }
    }

    function drawAxis($a)
    {
        $opt = $a['opt'];
        list($px, $py, $pw, $ph) = $this->plot;
        if (!empty($a['empty'])) {
            // an axis without data shows its title only
            if (empty($a['hidden'])) $this->axisTitle($a, false);
            return;
        }
        $lw = (float)$this->get($opt, 'lineWidth', $a['which'] == 'x' ? 1 : 0);
        $lineColor = $this->get($opt, 'lineColor', '#ccd6eb');
        $offset = isset($a['offset']) ? $a['offset'] : 0;
        if ($a['horiz']) {
            $y = $a['opposite'] ? $py - $offset : $py + $ph + $offset;
            if ($lw > 0) $this->line(array($px, $y, $px + $pw, $y), $lw, $lineColor);
        } else {
            $x = $a['opposite'] ? $px + $pw + $offset : $px - $offset;
            $y1 = isset($a['start']) ? $a['start'] : $py;
            if ($lw > 0) $this->line(array($x, $y1, $x, $y1 + (isset($a['start']) ? $a['len'] : $ph)), $lw, $lineColor);
        }
        $tw = (float)$this->get($opt, 'tickWidth', $a['which'] == 'x' ? 1 : 0);
        if ($a['cats'] !== null && $a['which'] == 'y') $tw = 0;
        $tl = (float)$this->get($opt, 'tickLength', 10);
        $tickColor = $this->get($opt, 'tickColor', '#ccd6eb');
        $labelsOn = $this->get($opt, 'labels.enabled', true) !== false;
        $st = $this->textStyle($this->get($opt, 'labels.style'), array('fontSize' => '11px', 'color' => '#666666'));
        $ticks = $a['ticks'];
        // time labels that would run into each other: every second one, then every third ...
        $labelTicks = array();
        foreach ($ticks as $t) {
            if ($t < $a['lmin'] - 1e-9 || $t > $a['lmax'] + 1e-9) continue;
            $labelTicks[] = $t;
        }
        $skip = 1;
        if ($a['horiz'] && $labelsOn && count($labelTicks) > 1) {
            $maxW = 0;
            foreach ($labelTicks as $t) $maxW = max($maxW, $this->textSize($this->axisLabel($a, $t), $st)[0]);
            $space = abs($this->linPos($a, $labelTicks[1]) - $this->linPos($a, $labelTicks[0]));
            if ($space > 0) $skip = max(1, (int)ceil(($maxW + 6) / $space));
        }
        $tickPositions = $labelTicks;
        if ($a['cat'] && $this->get($opt, 'tickmarkPlacement') != 'on') {
            $tickPositions = array();
            for ($v = $a['lmin']; $v <= $a['lmax'] + 1e-9; $v += 1) $tickPositions[] = $v;
        }
        if ($tw > 0) {
            foreach ($tickPositions as $t) {
                $p = $this->linPos($a, $t);
                if ($a['horiz']) {
                    $y = $a['opposite'] ? $py - $offset : $py + $ph + $offset;
                    $this->line(array($p, $y, $p, $a['opposite'] ? $y - $tl : $y + $tl), $tw, $tickColor);
                } else {
                    $x = $a['opposite'] ? $px + $pw + $offset : $px - $offset;
                    $this->line(array($x, $p, $a['opposite'] ? $x + $tl : $x - $tl, $p), $tw, $tickColor);
                }
            }
        }
        if ($labelsOn) {
            foreach ($labelTicks as $n => $t) {
                if ($n % $skip) continue;
                if ($this->get($opt, 'showLastLabel') === false && $n == count($labelTicks) - 1) continue;
                $p = $this->linPos($a, $t);
                $label = $this->axisLabel($a, $t);
                if ($a['horiz']) {
                    $gap = $this->labelGap($a);
                    $y = $a['opposite'] ? $py - $offset - $gap : $py + $ph + $offset + $gap;
                    $this->text($p, $y, $label, $st, 'center', $a['opposite'] ? 'bottom' : 'top');
                } else {
                    $x = $a['opposite'] ? $px + $pw + $offset + 8 : $px - $offset - 8;
                    $this->text($x, $p, $label, $st, $a['opposite'] ? 'left' : 'right', 'middle');
                }
            }
        }
        $this->axisTitle($a, $labelsOn);
    }

    function axisTitle($a, $labelsOn)
    {
        $opt = $a['opt'];
        list($px, $py, $pw, $ph) = $this->plot;
        $offset = isset($a['offset']) ? $a['offset'] : 0;
        $title = $this->get($opt, 'title.text');
        if ($title !== null && $title !== '' && $title !== false) {
            $tst = $this->textStyle($this->get($opt, 'title.style'), array('fontSize' => '12px', 'color' => '#666666'));
            $title = $this->plain($title);
            if ($a['horiz']) {
                $lh = $labelsOn ? $this->axisLabelHeight($a) + 8 : 4;
                $y = $a['opposite'] ? $py - $offset - $lh - 2 : $py + $ph + $offset + $lh + 2;
                $this->text($px + $pw / 2, $y, $title, $tst, 'center', $a['opposite'] ? 'bottom' : 'top');
            } else {
                $lw2 = $labelsOn ? $this->axisLabelWidth($a) + 8 : 4;
                $th = $tst['size'] * 1.2;
                // the middle of the pane of the axis
                $cy = isset($a['start']) ? $a['start'] + $a['len'] / 2 : $py + $ph / 2;
                if ($a['opposite']) {
                    $x = $px + $pw + $offset + $lw2 + 4 + $th * 0.8;
                    $this->text($x, $cy, $title, $tst, 'center', 'baseline', 270);
                } else {
                    $x = $px - $offset - $lw2 - 4 - $th * 0.2;
                    $this->text($x, $cy, $title, $tst, 'center', 'baseline', 90);
                }
            }
        }
    }

    // the plot is not clipped while series are drawn: what went past it is painted over
    function repaintMargins()
    {
        list($px, $py, $pw, $ph) = $this->plot;
        $rects = array(array(0, 0, $this->W, $py), array(0, $py + $ph, $this->W, $this->H - $py - $ph), array(0, $py, $px, $ph), array($px + $pw, $py, $this->W - $px - $pw, $ph));
        foreach ($rects as $r) {
            if ($r[2] <= 0 || $r[3] <= 0) continue;
            $this->paintBackground($r[0], $r[1], $r[2], $r[3]);
        }
    }

    function paintBackground($x, $y, $w, $h)
    {
        $bg = $this->bgGradient;
        if (is_array($bg) && isset($bg['stops'])) {
            // the gradient spans the whole chart: paint its part only
            $g = isset($bg['linearGradient']) ? $bg['linearGradient'] : array('x1' => 0, 'y1' => 0, 'x2' => 0, 'y2' => 1);
            if (isset($g[0])) $g = array('x1' => $g[0], 'y1' => $g[1], 'x2' => $g[2], 'y2' => $g[3]);
            $vx = (isset($g['x2']) ? $g['x2'] : 0) - (isset($g['x1']) ? $g['x1'] : 0);
            $vy = (isset($g['y2']) ? $g['y2'] : 1) - (isset($g['y1']) ? $g['y1'] : 0);
            $len = abs($vx) + abs($vy);
            if ($len <= 0) $len = 1;
            $x1 = $this->P($x);
            $y1 = $this->P($y);
            $x2 = $this->P($x + $w);
            $y2 = $this->P($y + $h);
            $W = $this->W * $this->S;
            $H = $this->H * $this->S;
            $stepX = abs($vx) < 0.001 ? ($x2 - $x1) : 6;
            $stepY = abs($vy) < 0.001 ? ($y2 - $y1) : 2;
            for ($yy = $y1; $yy < $y2; $yy += $stepY) {
                for ($xx = $x1; $xx < $x2; $xx += $stepX) {
                    $r = ($vx * $xx / $W + $vy * $yy / $H) / $len;
                    if ($vx < 0) $r += abs($vx) / $len;
                    if ($vy < 0) $r += abs($vy) / $len;
                    $c = $this->stopColor($bg['stops'], max(0, min(1, $r)));
                    $c[3] = 0;
                    imagefilledrectangle($this->im, $xx, $yy, min($x2, $xx + $stepX) - 1, min($y2, $yy + $stepY) - 1, $this->rgba($c));
                }
            }
            return;
        }
        $c = $this->bg;
        $c[3] = 0;
        $this->rect($x, $y, $w, $h, $c);
    }

    // ---------------------------------------------------------------- series on the plot

    function seriesAxes($s)
    {
        $xa = isset($this->xAxes[$s['xAxis']]) ? $this->xAxes[$s['xAxis']] : $this->xAxes[0];
        $ya = isset($this->yAxes[$s['yAxis']]) ? $this->yAxes[$s['yAxis']] : $this->yAxes[0];
        return array($xa, $ya);
    }

    // x, y of a value pair on the plot (bar charts turn the axes)
    function xy($xa, $ya, $x, $y)
    {
        if ($this->type == 'bar') return array($this->pos($ya, $y), $this->pos($xa, $x));
        return array($this->pos($xa, $x), $this->pos($ya, $y));
    }

    function markersOn($s, $minDist)
    {
        $m = $s['opt']['marker'];
        if (isset($m['enabled'])) return (bool)$m['enabled'];
        if ($s['type'] == 'scatter') return true;
        if (!$this->isLineType($s['type'])) return false;
        $r = isset($m['radius']) ? (float)$m['radius'] : 4;
        $th = isset($m['enabledThreshold']) ? (float)$m['enabledThreshold'] : 2;
        return $minDist > $th * $r;
    }

    function drawMarker($s, $x, $y, $p, $scale)
    {
        $m = $s['opt']['marker'];
        $r = isset($m['radius']) ? (float)$m['radius'] : 4;
        if ($p && isset($p['marker']['radius'])) $r = (float)$p['marker']['radius'];
        if ($p && isset($p['count']) && $p['count'] > 1) $r = min(10, 3 + 1.5 * log($p['count']) / log(2));
        $fill = isset($m['fillColor']) ? $m['fillColor'] : ($p && isset($p['color']) ? $p['color'] : $s['color']);
        $lc = isset($m['lineColor']) ? $m['lineColor'] : '#ffffff';
        $lw = isset($m['lineWidth']) ? (float)$m['lineWidth'] : 0;
        $sym = isset($m['symbol']) ? $m['symbol'] : 'circle';
        $this->marker($x, $y, $sym, $r * $scale, $fill, $lc, $lw);
    }

    function drawSeriesAll()
    {
        // stacks: running sums per x for stacked series of the same type
        $this->stackBase = array();
        $columns = array();
        foreach ($this->visibleSeries() as $s) {
            if ($this->isColumnType($s['type']) || $s['type'] == 'bar') {
                $key = $s['yAxis'];
                if (!isset($columns[$key])) $columns[$key] = array();
                $stack = $this->get($s['opt'], 'stacking');
                $gk = $stack ? 'stack' : 'c' . $s['index'];
                if (!in_array($gk, $columns[$key], true)) $columns[$key][] = $gk;
            }
        }
        $this->columnGroups = $columns;
        $this->dataLabelQueue = array();
        $order = $this->visibleSeries();
        foreach ($order as $s) {
            switch ($s['type']) {
                case 'heatmap':
                    $this->drawHeatmap($s);
                    break;
                case 'xrange':
                    $this->drawXrange($s);
                    break;
                case 'column':
                case 'bar':
                case 'columnrange':
                    $this->drawColumns($s);
                    break;
                default:
                    $this->drawLineSeries($s);
            }
        }
    }

    // a line through points with breaks at missing values; spline and steps as Highcharts draws them
    function pathOf($s, $pts)
    {
        $type = $s['type'];
        $step = $this->get($s['opt'], 'step');
        $paths = array();
        $cur = array();
        foreach ($pts as $p) {
            if ($p === null) {
                if (count($cur)) $paths[] = $cur;
                $cur = array();
                continue;
            }
            $cur[] = $p;
        }
        if (count($cur)) $paths[] = $cur;
        $out = array();
        foreach ($paths as $seg) {
            $line = array();
            $n = count($seg);
            if ($step && $step !== 'false') {
                for ($i = 0; $i < $n; $i++) {
                    if ($i) {
                        $prev = $seg[$i - 1];
                        if ($step === 'right') {
                            $line[] = $prev[0];
                            $line[] = $seg[$i][1];
                        } elseif ($step === 'center') {
                            $mid = ($prev[0] + $seg[$i][0]) / 2;
                            $line[] = $mid;
                            $line[] = $prev[1];
                            $line[] = $mid;
                            $line[] = $seg[$i][1];
                        } else {
                            $line[] = $seg[$i][0];
                            $line[] = $prev[1];
                        }
                    }
                    $line[] = $seg[$i][0];
                    $line[] = $seg[$i][1];
                }
            } elseif (in_array($type, array('spline', 'areaspline', 'areasplinerange'), true) && $n > 2) {
                $line = $this->splinePath($seg);
            } else {
                foreach ($seg as $p) {
                    $line[] = $p[0];
                    $line[] = $p[1];
                }
            }
            $out[] = $line;
        }
        return $out;
    }

    // Highcharts spline: control points at 1/2.5 towards the neighbours, kept within their values
    function splinePath($seg)
    {
        $n = count($seg);
        $ctrl = array();
        $sm = 1.5;
        $den = $sm + 1;
        for ($i = 0; $i < $n; $i++) {
            $x = $seg[$i][0];
            $y = $seg[$i][1];
            if ($i == 0 || $i == $n - 1) {
                $ctrl[$i] = array($x, $y, $x, $y);
                continue;
            }
            $lx = $seg[$i - 1][0];
            $ly = $seg[$i - 1][1];
            $nx = $seg[$i + 1][0];
            $ny = $seg[$i + 1][1];
            $lcx = ($sm * $x + $lx) / $den;
            $lcy = ($sm * $y + $ly) / $den;
            $rcx = ($sm * $x + $nx) / $den;
            $rcy = ($sm * $y + $ny) / $den;
            if ($rcx != $lcx) {
                $corr = (($rcy - $lcy) * ($rcx - $x)) / ($rcx - $lcx) + $y - $rcy;
                $lcy += $corr;
                $rcy += $corr;
            }
            if ($lcy > $ly && $lcy > $y) {
                $lcy = max($ly, $y);
                $rcy = 2 * $y - $lcy;
            } elseif ($lcy < $ly && $lcy < $y) {
                $lcy = min($ly, $y);
                $rcy = 2 * $y - $lcy;
            }
            if ($rcy > $ny && $rcy > $y) {
                $rcy = max($ny, $y);
                $lcy = 2 * $y - $rcy;
            } elseif ($rcy < $ny && $rcy < $y) {
                $rcy = min($ny, $y);
                $lcy = 2 * $y - $rcy;
            }
            $ctrl[$i] = array($lcx, $lcy, $rcx, $rcy);
        }
        $out = array($seg[0][0], $seg[0][1]);
        for ($i = 1; $i < $n; $i++) {
            $x0 = $seg[$i - 1][0];
            $y0 = $seg[$i - 1][1];
            $x3 = $seg[$i][0];
            $y3 = $seg[$i][1];
            $x1 = $ctrl[$i - 1][2];
            $y1 = $ctrl[$i - 1][3];
            $x2 = $ctrl[$i][0];
            $y2 = $ctrl[$i][1];
            $steps = max(2, min(16, (int)ceil(abs($x3 - $x0) / 3)));
            for ($k = 1; $k <= $steps; $k++) {
                $t = $k / $steps;
                $u = 1 - $t;
                $out[] = $u * $u * $u * $x0 + 3 * $u * $u * $t * $x1 + 3 * $u * $t * $t * $x2 + $t * $t * $t * $x3;
                $out[] = $u * $u * $u * $y0 + 3 * $u * $u * $t * $y1 + 3 * $u * $t * $t * $y2 + $t * $t * $t * $y3;
            }
        }
        return $out;
    }

    // many points closer than a pixel: keep the first, min, max and last of each pixel column
    function thin($pts)
    {
        if (count($pts) < 2000) return $pts;
        $out = array();
        $col = null;
        $group = array();
        foreach ($pts as $p) {
            if ($p === null) {
                $out = array_merge($out, $this->thinGroup($group));
                $group = array();
                $out[] = null;
                $col = null;
                continue;
            }
            $c = (int)floor($p[0] * $this->S);
            if ($col !== null && $c != $col) {
                $out = array_merge($out, $this->thinGroup($group));
                $group = array();
            }
            $col = $c;
            $group[] = $p;
        }
        return array_merge($out, $this->thinGroup($group));
    }

    function thinGroup($g)
    {
        $n = count($g);
        if ($n <= 4) return $g;
        $min = $g[0];
        $max = $g[0];
        foreach ($g as $p) {
            if ($p[1] < $min[1]) $min = $p;
            if ($p[1] > $max[1]) $max = $p;
        }
        $mid = ($min[0] <= $max[0]) ? array($min, $max) : array($max, $min);
        return array($g[0], $mid[0], $mid[1], $g[$n - 1]);
    }

    function thresholdPos($ya, $s)
    {
        $th = array_key_exists('threshold', $s['opt']) ? $s['opt']['threshold'] : 0;
        if ($th === null || !$this->validOnAxis($ya, $th)) {
            // no threshold: areas go down to the bottom of the axis
            return $ya['reversed'] ? $ya['start'] : $ya['start'] + $ya['len'];
        }
        return max($ya['start'], min($ya['start'] + $ya['len'], $this->pos($ya, $th)));
    }

    function drawLineSeries($s)
    {
        list($xa, $ya) = $this->seriesAxes($s);
        $type = $s['type'];
        $opt = $s['opt'];
        $range = in_array($type, array('arearange', 'areasplinerange'), true);
        $area = in_array($type, array('area', 'areaspline'), true) || $range;
        $stack = $this->get($opt, 'stacking');
        $pts = array();
        $low = array();
        $bases = array();
        $minDist = INF;
        $lastX = null;
        foreach ($s['points'] as $p) {
            $x = $p['x'];
            if ($range) {
                if ($p['low'] === null || $p['high'] === null || !$this->validOnAxis($ya, $p['low']) || !$this->validOnAxis($ya, $p['high'])) {
                    $pts[] = null;
                    $low[] = null;
                    continue;
                }
                $pts[] = $this->xy($xa, $ya, $x, $p['high']);
                $low[] = $this->xy($xa, $ya, $x, $p['low']);
            } else {
                $y = $p['y'];
                if ($y === null || !$this->validOnAxis($ya, $y)) {
                    $pts[] = null;
                    $bases[] = null;
                    continue;
                }
                if ($stack) {
                    $key = $type . '|' . $s['yAxis'] . '|' . (string)$x . '|' . ($y < 0 ? '-' : '+');
                    $base = isset($this->stackBase[$key]) ? $this->stackBase[$key] : 0;
                    $this->stackBase[$key] = $base + $y;
                    $bases[] = $this->xy($xa, $ya, $x, $base);
                    $y = $base + $y;
                } else {
                    $bases[] = null;
                }
                $pts[] = $this->xy($xa, $ya, $x, $y);
            }
            $cur = $pts[count($pts) - 1];
            if ($lastX !== null) $minDist = min($minDist, abs($cur[0] - $lastX));
            $lastX = $cur[0];
        }
        if (count($pts) == 1 && $pts[0] !== null) $minDist = 100;
        $color = $s['color'];
        $lw = (float)$this->get($opt, 'lineWidth', 2);
        $dash = $this->get($opt, 'dashStyle');
        $zones = $this->get($opt, 'zones');
        $thinPts = $this->thin($pts);
        $paths = $this->pathOf($s, $thinPts);
        if ($area) {
            $fo = $this->get($opt, 'fillOpacity', 0.75);
            $fill = $this->get($opt, 'fillColor');
            if ($range) {
                $lowPaths = $this->pathOf($s, $this->thin($low));
                foreach ($paths as $k => $hp) {
                    if (isset($lowPaths[$k])) $this->fillBetween($hp, $lowPaths[$k], $fill, $color, $fo, $ya);
                }
            } elseif ($stack) {
                // the area lies on the series below it
                $basePaths = $this->pathOf($s, $this->thin($bases));
                foreach ($paths as $k => $hp) {
                    if (isset($basePaths[$k])) $this->fillBetween($hp, $basePaths[$k], $fill, $color, $fo, $ya);
                }
            } else {
                $th = $this->thresholdPos($ya, $s);
                foreach ($paths as $line) {
                    $n = count($line);
                    if ($n < 4) continue;
                    if (is_array($zones) && count($zones) && !$fill) {
                        $poly = array_merge($line, array($line[$n - 2], $th, $line[0], $th));
                        $this->zoneFill($poly, $zones, $ya, $color, $fo);
                    } elseif ($this->type == 'bar') {
                        $this->fillArea(array_merge($line, array($th, $line[$n - 1], $th, $line[1])), $fill, $color, $fo, $ya);
                    } else {
                        $this->fillBetween($line, array($line[0], $th, $line[$n - 2], $th), $fill, $color, $fo, $ya);
                    }
                }
            }
        }
        if ($lw > 0 && ($type != 'scatter' || $this->get($opt, 'lineWidth', 0) > 0)) {
            $all = $paths;
            if ($range) $all = array_merge($all, $this->pathOf($s, $this->thin($low)));
            foreach ($all as $line) {
                if (is_array($zones) && count($zones)) {
                    $this->zoneLine($line, $zones, $ya, $color, $lw, $dash);
                } else {
                    $this->line($line, $lw, $color, $dash);
                }
            }
        }
        if ($this->markersOn($s, $minDist)) {
            foreach ($s['points'] as $i => $p) {
                if (!isset($pts[$i]) || $pts[$i] === null) continue;
                $this->markerQueue[] = array($s, $pts[$i][0], $pts[$i][1], $p);
            }
        }
        $this->queueLabels($s, $pts);
    }

    // area between an upper and a lower line (both left to right), one pixel column at a time
    function fillBetween($upper, $lower, $fill, $color, $fo, $ya)
    {
        $mono = true;
        foreach (array($upper, $lower) as $l) {
            for ($i = 2; $i < count($l); $i += 2) {
                if ($l[$i] < $l[$i - 2] - 0.01) $mono = false;
            }
        }
        if (!$mono || count($upper) < 4 || count($lower) < 4) {
            $poly = $upper;
            for ($i = count($lower) - 2; $i >= 0; $i -= 2) {
                $poly[] = $lower[$i];
                $poly[] = $lower[$i + 1];
            }
            $this->fillArea($poly, $fill, $color, $fo, $ya);
            return;
        }
        $x1 = (int)ceil(max($upper[0], $lower[0]) * $this->S);
        $x2 = (int)floor(min($upper[count($upper) - 2], $lower[count($lower) - 2]) * $this->S);
        $strip = null;
        $solid = null;
        if (is_array($fill) && isset($fill['stops'])) {
            // the gradient spans the box of the area, as in the browser
            $top = INF;
            $bot = -INF;
            foreach (array($upper, $lower) as $l) {
                for ($i = 1; $i < count($l); $i += 2) {
                    $top = min($top, $l[$i]);
                    $bot = max($bot, $l[$i]);
                }
            }
            $y0 = $this->P($top);
            $hh = max(1, $this->P($bot) - $y0 + 1);
            $strip = imagecreatetruecolor(1, $hh);
            imagealphablending($strip, false);
            for ($i = 0; $i < $hh; $i++) {
                $c = $this->stopColor($fill['stops'], $i / $hh);
                imagesetpixel($strip, 0, $i, imagecolorallocatealpha($strip, $c[0], $c[1], $c[2], $c[3]));
            }
        } else {
            $solid = $fill ? $this->rgba($fill) : $this->rgba($color, $fo === null ? 0.75 : (float)$fo);
        }
        $iu = 0;
        $il = 0;
        for ($X = $x1; $X <= $x2; $X++) {
            $x = $X / $this->S;
            $yu = $this->lineAt($upper, $x, $iu);
            $yl = $this->lineAt($lower, $x, $il);
            if ($yu === null || $yl === null) continue;
            $t = (int)round(min($yu, $yl) * $this->S);
            $b = (int)round(max($yu, $yl) * $this->S) - 1;
            if ($b < $t) continue;
            if ($strip) {
                $from = max(0, $t - $y0);
                $to = min($hh - 1, $b - $y0);
                if ($to >= $from) imagecopy($this->im, $strip, $X, $y0 + $from, 0, $from, 1, $to - $from + 1);
            } else {
                imagefilledrectangle($this->im, $X, $t, $X, $b, $solid);
            }
        }
        if ($strip) $this->free($strip);
    }

    // y of a left-to-right polyline at x; $i remembers where the last search ended
    function lineAt($l, $x, &$i)
    {
        $n = count($l);
        while ($i + 3 < $n && $l[$i + 2] < $x) $i += 2;
        if ($i + 3 >= $n) return ($x <= $l[$n - 2] + 0.5) ? $l[$n - 1] : null;
        $xa = $l[$i];
        $xb = $l[$i + 2];
        if ($x < $xa - 0.5) return null;
        if ($xb - $xa < 1e-9) return $l[$i + 3];
        $t = max(0, min(1, ($x - $xa) / ($xb - $xa)));
        return $l[$i + 1] + ($l[$i + 3] - $l[$i + 1]) * $t;
    }

    function fillArea($poly, $fill, $color, $fo, $ya)
    {
        if (is_array($fill) && isset($fill['stops'])) {
            $this->gradientPolygon($poly, $fill['stops'], $ya['start'], $ya['start'] + $ya['len']);
            return;
        }
        if ($fill) {
            $this->polygon($poly, $fill);
            return;
        }
        $this->polygon($poly, $color, $fo === null ? 0.75 : (float)$fo);
    }

    // zones [{value: a}, {value: b, color}] colour the line between their values
    function zoneBands($zones, $ya, $color)
    {
        $bands = array();
        $from = -INF;
        foreach ($zones as $z) {
            $to = isset($z['value']) && is_numeric($z['value']) ? (float)$z['value'] : INF;
            $bands[] = array($from, $to, isset($z['color']) ? $z['color'] : $color);
            $from = $to;
        }
        if ($from !== INF) $bands[] = array($from, INF, $color);
        $out = array();
        foreach ($bands as $b) {
            $p1 = ($b[0] === -INF) ? ($ya['reversed'] ? -1e6 : 1e6) : $this->pos($ya, $b[0]);
            $p2 = ($b[1] === INF) ? ($ya['reversed'] ? 1e6 : -1e6) : $this->pos($ya, $b[1]);
            if (!is_finite($p1) || !is_finite($p2)) continue;
            $out[] = array(min($p1, $p2), max($p1, $p2), $b[2]);
        }
        return $out;
    }

    function zoneLine($line, $zones, $ya, $color, $lw, $dash)
    {
        foreach ($this->zoneBands($zones, $ya, $color) as $b) {
            foreach ($this->clipLineY($line, $b[0], $b[1]) as $part) $this->line($part, $lw, $b[2], $dash);
        }
    }

    function zoneFill($poly, $zones, $ya, $color, $fo)
    {
        foreach ($this->zoneBands($zones, $ya, $color) as $b) {
            $part = $this->clipY($poly, $b[0], $b[1]);
            if (count($part) >= 6) $this->polygon($part, $b[2], $fo === null ? 0.75 : (float)$fo);
        }
    }

    function drawColumns($s)
    {
        list($xa, $ya) = $this->seriesAxes($s);
        $opt = $s['opt'];
        $range = ($s['type'] == 'columnrange');
        $stack = $this->get($opt, 'stacking');
        // width of a column: the closest distance between points shared by the series side by side
        $xs = array();
        foreach ($this->visibleSeries() as $o) {
            if (!$this->isColumnType($o['type'])) continue;
            foreach ($o['points'] as $p) {
                if (is_numeric($p['x'])) $xs[] = (float)$p['x'];
            }
        }
        $xs = array_values(array_unique($xs));
        sort($xs);
        $closest = INF;
        for ($i = 1; $i < count($xs); $i++) $closest = min($closest, $xs[$i] - $xs[$i - 1]);
        if ($xa['cat']) $closest = 1;
        if ($closest === INF) $closest = ($xa['lmax'] - $xa['lmin']) ?: 1;
        $slot = abs($this->pos($xa, $xs ? $xs[0] + $closest : $closest) - $this->pos($xa, $xs ? $xs[0] : 0));
        if (!$slot) $slot = $xa['len'];
        $gp = (float)$this->get($opt, 'groupPadding', 0.2);
        $pp = (float)$this->get($opt, 'pointPadding', 0.1);
        $groups = isset($this->columnGroups[$s['yAxis']]) ? $this->columnGroups[$s['yAxis']] : array('c' . $s['index']);
        if ($this->get($opt, 'grouping') === false) $groups = array('c' . $s['index']);
        $gk = $stack ? 'stack' : 'c' . $s['index'];
        $gi = array_search($gk, $groups, true);
        if ($gi === false) $gi = 0;
        $groupW = $slot * (1 - 2 * $gp);
        $each = $groupW / max(1, count($groups));
        $w = isset($opt['pointWidth']) ? (float)$opt['pointWidth'] : max(1, $each * (1 - 2 * $pp));
        $off = -$groupW / 2 + $each * $gi + ($each - $w) / 2;
        $bw = (float)$this->get($opt, 'borderWidth', 1);
        $bc = $this->get($opt, 'borderColor', '#ffffff');
        if ($this->dark && $bc === '#ffffff') $bc = null;
        if ($slot < 6) $bw = 0;
        $br = (float)$this->get($opt, 'borderRadius', 0);
        $th = $this->thresholdPos($ya, $s);
        $colors = $this->o['colors'];
        $byPoint = $this->get($opt, 'colorByPoint');
        $pts = array();
        foreach ($s['points'] as $n => $p) {
            $x = $p['x'];
            if ($range) {
                if ($p['low'] === null || $p['high'] === null) {
                    $pts[] = null;
                    continue;
                }
                $v1 = $p['low'];
                $v2 = $p['high'];
            } else {
                if ($p['y'] === null || !$this->validOnAxis($ya, $p['y'])) {
                    $pts[] = null;
                    continue;
                }
                $v1 = null;
                $v2 = $p['y'];
                if ($stack) {
                    $key = 'col|' . $s['yAxis'] . '|' . (string)$x . '|' . ($v2 < 0 ? '-' : '+');
                    $base = isset($this->stackBase[$key]) ? $this->stackBase[$key] : 0;
                    $this->stackBase[$key] = $base + $v2;
                    $v1 = $base;
                    $v2 = $base + $v2;
                }
            }
            $c = isset($p['color']) ? $p['color'] : ($byPoint ? $colors[$n % count($colors)] : $s['color']);
            $cx = $this->pos($xa, $x);
            $q1 = ($v1 === null) ? $th : $this->pos($ya, $v1);
            $q2 = $this->pos($ya, $v2);
            if ($this->type == 'bar') {
                $y0 = $cx + $off;
                $this->columnRect(min($q1, $q2), $y0, abs($q2 - $q1), $w, $c, $bw, $bc, $br);
                $pts[] = array(max($q1, $q2) + ($v2 < 0 ? -abs($q2 - $q1) : 0), $cx + $off + $w / 2, $v2 < 0);
            } else {
                $x0 = $cx + $off;
                $hgt = abs($q2 - $q1);
                $this->columnRect($x0, min($q1, $q2), $w, $hgt, $c, $bw, $bc, $br);
                $pts[] = array($x0 + $w / 2, min($q1, $q2), false);
            }
        }
        $this->queueLabels($s, $pts);
    }

    function columnRect($x, $y, $w, $h, $c, $bw, $bc, $br)
    {
        if ($h < 0.3 || $w < 0.3) return;
        if ($br > 0) {
            $this->roundRect($x, $y, $w, $h, $br, $c);
        } else {
            $this->rect($x, $y, $w, max($h, 0.5), $c);
        }
        if ($bw > 0 && $bc && $h > 2 && $w > 2) {
            $this->strokeRect($x, $y, $w, $h, $bw * 0.5, $bc);
        }
    }

    // data labels are drawn last, over all series; overlapping ones are left out
    function queueLabels($s, $pts)
    {
        $dl = $this->get($s['opt'], 'dataLabels', array());
        if (!is_array($dl) || empty($dl['enabled'])) return;
        foreach ($s['points'] as $i => $p) {
            if (!isset($pts[$i]) || $pts[$i] === null) continue;
            $this->dataLabelQueue[] = array($s, $p, $pts[$i], $dl);
        }
    }

    function drawDataLabels()
    {
        list($px, $py, $pw, $ph) = $this->plot;
        foreach ($this->dataLabelQueue as $q) {
            list($s, $p, $at, $dl) = $q;
            $ctx = array('y' => $p['y'], 'x' => $p['x'], 'point' => $p, 'series' => array('name' => $s['name']));
            if (isset($dl['format'])) {
                $text = $this->plain($this->format($dl['format'], $ctx));
            } else {
                $v = in_array($s['type'], array('arearange', 'areasplinerange', 'columnrange'), true) ? $p['high'] : $p['y'];
                $text = $this->numberFormat($v);
            }
            if ($text === '') continue;
            $st = $this->textStyle(isset($dl['style']) ? $dl['style'] : array(), array('fontSize' => '11px', 'fontWeight' => 'bold', 'color' => 'contrast'));
            if (isset($dl['color'])) $st['color'] = $dl['color'];
            list($tw, $th) = $this->textSize($text, $st);
            if ($this->type == 'bar') {
                $x = $at[2] ? $at[0] - 5 - $tw : $at[0] + 5;
                $y = $at[1] - $th / 2;
            } else {
                $x = $at[0] - $tw / 2;
                $y = $at[1] - 6 - $th;
            }
            if ($x < $px - 2 || $x + $tw > $px + $pw + 2 || $y < $py - $th || $y + $th > $py + $ph + 2) {
                if ($this->type != 'bar') continue;
            }
            $box = array($x, $y, $tw, $th);
            if ($this->overlaps($box)) continue;
            $this->labelBoxes[] = $box;
            $this->text($x, $y, $text, $st, 'left', 'top', 0, $this->bg);
        }
    }

    function overlaps($b)
    {
        foreach ($this->labelBoxes as $o) {
            if ($b[0] < $o[0] + $o[2] && $b[0] + $b[2] > $o[0] && $b[1] < $o[1] + $o[3] && $b[1] + $b[3] > $o[1]) return true;
        }
        return false;
    }

    // ---------------------------------------------------------------- heatmap

    function drawHeatmap($s)
    {
        list($xa, $ya) = $this->seriesAxes($s);
        $cs = (float)$this->get($s['opt'], 'colsize', 1);
        $rs = (float)$this->get($s['opt'], 'rowsize', 1);
        $bw = (float)$this->get($s['opt'], 'borderWidth', 0);
        $bc = $this->get($s['opt'], 'borderColor', '#ffffff');
        $dl = $this->get($s['opt'], 'dataLabels', array());
        $labels = is_array($dl) && !empty($dl['enabled']);
        $st = $labels ? $this->textStyle(isset($dl['style']) ? $dl['style'] : array(), array('fontSize' => '10px', 'color' => 'contrast')) : null;
        if ($labels && isset($dl['color']) && is_string($dl['color']) && $dl['color'] !== '') $st['color'] = $dl['color'];
        $decimals = $this->get($s['opt'], 'tooltip.valueDecimals', -1);
        foreach ($s['points'] as $p) {
            if (!isset($p['value']) || $p['value'] === null || $p['x'] === null || $p['y'] === null) continue;
            $x1 = $this->pos($xa, $p['x'] - $cs / 2);
            $x2 = $this->pos($xa, $p['x'] + $cs / 2);
            $y1 = $this->pos($ya, $p['y'] - $rs / 2);
            $y2 = $this->pos($ya, $p['y'] + $rs / 2);
            $c = $this->colorOf($p['value']);
            $this->rect(min($x1, $x2), min($y1, $y2), abs($x2 - $x1), abs($y2 - $y1), $c);
            if ($bw > 0) $this->strokeRect(min($x1, $x2), min($y1, $y2), abs($x2 - $x1), abs($y2 - $y1), $bw / 2, $bc);
            if ($labels) {
                $text = $this->numberFormat($p['value'], is_numeric($decimals) ? (int)$decimals : -1);
                list($tw, $th) = $this->textSize($text, $st);
                if ($tw < abs($x2 - $x1) - 2 && $th * 0.8 < abs($y2 - $y1)) {
                    $this->text(($x1 + $x2) / 2, ($y1 + $y2) / 2, $text, $st, 'center', 'middle', 0, $c);
                }
            }
        }
    }

    // ---------------------------------------------------------------- state bars (xrange)

    function drawXrange($s)
    {
        list($xa, $ya) = $this->seriesAxes($s);
        $opt = $s['opt'];
        $h = (float)$this->get($opt, 'pointWidth', 18);
        $minLen = (float)$this->get($opt, 'minPointLength', 0);
        $br = (float)$this->get($opt, 'borderRadius', 3);
        $names = $this->get($opt, 'chartsStates', array());
        if (!is_array($names)) $names = array();
        $values = array();
        foreach ($s['points'] as $p) {
            $v = isset($p['v']) ? $p['v'] : null;
            if ($v !== null && !in_array($v, $values)) $values[] = $v;
        }
        sort($values);
        $binary = (count($values) == 1 && $values[0] == 1);
        $palette = $this->o['colors'];
        $dl = $this->get($opt, 'dataLabels', array());
        $st = $this->textStyle(isset($dl['style']) ? $dl['style'] : array(), array('fontSize' => '10px', 'color' => 'contrast'));
        if (isset($dl['color']) && is_string($dl['color']) && $dl['color'] !== '') $st['color'] = $dl['color'];
        foreach ($s['points'] as $p) {
            if (!isset($p['x2']) || $p['x'] === null) continue;
            $v = isset($p['v']) ? $p['v'] : null;
            $key = $this->stateKey($names, $v);
            $c = $s['color'];
            if ($key !== null && !empty($names[$key]['color'])) {
                $c = $names[$key]['color'];
            } elseif (!$binary && $v !== null) {
                $n = array_search($v, $values);
                if (count($values) <= min(8, count($palette))) {
                    $c = $palette[$n];
                } else {
                    $r = $n / max(1, count($values) - 1);
                    $c = $r < 0.5 ? $this->tween($this->parseColor('#3060cf'), $this->parseColor('#fffbbc'), $r * 2)
                        : $this->tween($this->parseColor('#fffbbc'), $this->parseColor('#c4463a'), ($r - 0.5) * 2);
                }
            }
            if (isset($p['color'])) $c = $p['color'];
            $x1 = $this->pos($xa, $p['x']);
            $x2 = $this->pos($xa, $p['x2']);
            $w = $x2 - $x1;
            if ($w < $minLen) {
                $x1 -= ($minLen - $w) / 2;
                $w = $minLen;
            }
            $cy = $this->pos($ya, isset($p['y']) ? $p['y'] : 0);
            $this->roundRect($x1, $cy - $h / 2, $w, $h, $br, $c);
            if (!empty($dl['enabled'])) {
                $text = ($key !== null && isset($names[$key]['label']) && $names[$key]['label'] !== '') ? $names[$key]['label'] : ($binary ? null : $this->numberFormat($v));
                if ($text === null || $v === null) continue;
                if ($w < strlen($text) * 7 + 8) continue;
                $this->text($x1 + $w / 2, $cy, $text, $st, 'center', 'middle', 0, $c);
            }
        }
    }

    function stateKey($names, $v)
    {
        if ($v === null) return null;
        foreach ($names as $k => $n) {
            if ((float)$k == (float)$v) return $k;
        }
        return null;
    }

    // ---------------------------------------------------------------- pie

    function pieColors($s)
    {
        $c = $this->get($s['opt'], 'colors');
        if (is_array($c) && count($c)) return $c;
        return $this->o['colors'];
    }

    function drawPie($box)
    {
        $s = null;
        foreach ($this->visibleSeries() as $one) {
            $s = $one;
            break;
        }
        if (!$s) return;
        $opt = $s['opt'];
        $dl = $this->get($opt, 'dataLabels', array());
        $labels = is_array($dl) && !empty($dl['enabled']);
        $cx = ($box[0] + $box[2]) / 2;
        $cy = ($box[1] + $box[3]) / 2;
        $r = min($box[2] - $box[0], $box[3] - $box[1]) / 2 - ($labels ? 30 : 4);
        $r = max(10, $r);
        $inner = $this->get($opt, 'innerSize', 0);
        $ir = 0;
        if (is_string($inner) && substr($inner, -1) == '%') $ir = $r * (float)$inner / 100;
        elseif (is_numeric($inner)) $ir = (float)$inner / 2;
        $total = 0;
        foreach ($s['points'] as $p) {
            if (isset($p['y']) && $p['y'] > 0) $total += $p['y'];
        }
        if ($total <= 0) return;
        $colors = $this->pieColors($s);
        $a = (float)$this->get($opt, 'startAngle', 0);
        $bc = $this->get($opt, 'borderColor', '#ffffff');
        $bw = (float)$this->get($opt, 'borderWidth', 1);
        if ($this->dark && $bc === '#ffffff') $bc = $this->bg;
        $st = $this->textStyle(isset($dl['style']) ? $dl['style'] : array(), array('fontSize' => '11px', 'fontWeight' => 'bold', 'color' => $this->dark ? '#e0e0e3' : '#000000'));
        if ($st['color'] === 'contrast') $st['color'] = $this->dark ? '#e0e0e3' : '#000000';
        $st['outline'] = 'none';
        foreach ($s['points'] as $n => $p) {
            if (!isset($p['y']) || $p['y'] <= 0) continue;
            $sweep = $p['y'] / $total * 360;
            $c = isset($p['color']) ? $p['color'] : $colors[$n % count($colors)];
            $this->sector($cx, $cy, $ir, $r, $a, $a + $sweep, $c);
            if ($bw > 0 && $sweep < 359.9) {
                foreach (array($a) as $edge) {
                    $t = deg2rad($edge);
                    $this->line(array($cx + $ir * sin($t), $cy - $ir * cos($t), $cx + $r * sin($t), $cy - $r * cos($t)), $bw, $bc);
                }
            }
            if ($labels) {
                $mid = deg2rad($a + $sweep / 2);
                $ctx = array('y' => $p['y'], 'point' => array_merge($p, array('percentage' => $p['y'] / $total * 100)), 'percentage' => $p['y'] / $total * 100);
                $text = isset($dl['format']) ? $this->plain($this->format($dl['format'], $ctx)) : (isset($p['name']) ? $this->plain($p['name']) : $this->numberFormat($p['y']));
                $x1 = $cx + ($r + 2) * sin($mid);
                $y1 = $cy - ($r + 2) * cos($mid);
                $x2 = $cx + ($r + 16) * sin($mid);
                $y2 = $cy - ($r + 16) * cos($mid);
                $right = sin($mid) >= 0;
                $x3 = $x2 + ($right ? 8 : -8);
                $this->line(array($x1, $y1, $x2, $y2, $x3, $y2), 1, $c);
                $this->text($x3 + ($right ? 3 : -3), $y2, $text, $st, $right ? 'left' : 'right', 'middle');
            }
            $a += $sweep;
        }
    }

    // ---------------------------------------------------------------- gauges

    function paneGeometry($box)
    {
        $pane = isset($this->o['pane']) && is_array($this->o['pane']) ? $this->o['pane'] : array();
        if ($this->isList($pane)) $pane = isset($pane[0]) ? $pane[0] : array();
        $w = $box[2] - $box[0];
        $h = $box[3] - $box[1];
        $center = isset($pane['center']) && is_array($pane['center']) ? $pane['center'] : array('50%', '50%');
        $cx = $box[0] + $this->pct($center[0], $w);
        $cy = $box[1] + $this->pct($center[1], $h);
        $size = isset($pane['size']) ? $pane['size'] : '85%';
        $d = $this->pct($size, min($w, $h));
        $start = isset($pane['startAngle']) ? (float)$pane['startAngle'] : 0;
        $end = isset($pane['endAngle']) ? (float)$pane['endAngle'] : $start + 360;
        return array($cx, $cy, $d / 2, $start, $end, $pane);
    }

    function pct($v, $of)
    {
        if (is_string($v) && substr($v, -1) == '%') return (float)$v / 100 * $of;
        return (float)$v;
    }

    function drawPaneBackground($cx, $cy, $r, $start, $end, $pane)
    {
        $bgs = isset($pane['background']) ? $pane['background'] : null;
        if ($bgs === null) {
            $bgs = ($this->type == 'gauge') ? array(array()) : array(array('backgroundColor' => '#eeeeee', 'innerRadius' => '60%', 'outerRadius' => '100%', 'shape' => 'arc', 'borderWidth' => 0));
        }
        if (!is_array($bgs)) return;
        if (!$this->isList($bgs)) $bgs = array($bgs);
        // layer defaults of Highcharts: a light gradient with a thin border
        $def = array('backgroundColor' => array('linearGradient' => array('x1' => 0, 'y1' => 0, 'x2' => 0, 'y2' => 1), 'stops' => array(array(0, '#ffffff'), array(1, '#e6e6e6'))),
            'borderWidth' => 1, 'borderColor' => '#cccccc', 'outerRadius' => '105%', 'innerRadius' => '0%', 'shape' => 'circle');
        foreach ($bgs as $bg) {
            if (!is_array($bg)) continue;
            $bg = $this->merge($def, $bg);
            $or = $this->pct($bg['outerRadius'], $r);
            $ir = $this->pct($bg['innerRadius'], $r);
            $fill = $bg['backgroundColor'];
            $arc = ($bg['shape'] == 'arc');
            $a1 = $arc ? $start : 0;
            $a2 = $arc ? $end : 360;
            $pts = $this->sectorPoints($cx, $cy, $ir, $or, $a1, $a2);
            if (is_array($fill) && isset($fill['stops'])) {
                $this->gradientPolygon($pts, $fill['stops'], $cy - $or, $cy + $or);
            } else {
                $c = $this->parseColor($fill);
                if ($c && $c[3] < 127) $this->polygon($pts, $c);
            }
            $bw = (float)$bg['borderWidth'];
            if ($bw > 0) {
                $pts[] = $pts[0];
                $pts[] = $pts[1];
                $this->line($pts, $bw, $bg['borderColor']);
            }
        }
    }

    function sectorPoints($cx, $cy, $r1, $r2, $a1, $a2)
    {
        $steps = max(2, (int)ceil(abs($a2 - $a1) / 2));
        $pts = array();
        for ($i = 0; $i <= $steps; $i++) {
            $a = deg2rad($a1 + ($a2 - $a1) * $i / $steps);
            $pts[] = $cx + $r2 * sin($a);
            $pts[] = $cy - $r2 * cos($a);
        }
        if ($r1 > 0) {
            for ($i = $steps; $i >= 0; $i--) {
                $a = deg2rad($a1 + ($a2 - $a1) * $i / $steps);
                $pts[] = $cx + $r1 * sin($a);
                $pts[] = $cy - $r1 * cos($a);
            }
        } elseif (abs($a2 - $a1) < 360) {
            $pts[] = $cx;
            $pts[] = $cy;
        }
        return $pts;
    }

    function gaugeAxis($idx)
    {
        $opt = isset($this->o['yAxis'][$idx]) ? $this->o['yAxis'][$idx] : $this->o['yAxis'][0];
        $min = isset($opt['min']) && is_numeric($opt['min']) ? (float)$opt['min'] : 0;
        $max = isset($opt['max']) && is_numeric($opt['max']) ? (float)$opt['max'] : 100;
        if ($max == $min) $max = $min + 1;
        return array($opt, $min, $max);
    }

    function drawGauge($box)
    {
        list($cx, $cy, $r, $start, $end, $pane) = $this->paneGeometry($box);
        $this->drawPaneBackground($cx, $cy, $r, $start, $end, $pane);
        $solid = ($this->type == 'solidgauge');
        $drawnAxes = array();
        foreach ($this->visibleSeries() as $s) {
            $ai = $s['yAxis'];
            list($opt, $min, $max) = $this->gaugeAxis($ai);
            $angle = function ($v) use ($min, $max, $start, $end) {
                $r = max(0, min(1, ($v - $min) / ($max - $min)));
                return $start + ($end - $start) * $r;
            };
            $val = null;
            foreach ($s['points'] as $p) {
                if ($p['y'] !== null) $val = $p['y'];
            }
            if ($solid) {
                $ir = $this->pct($this->get($s['opt'], 'innerRadius', $this->get($pane, 'background.innerRadius', '60%')), $r);
                $or = $this->pct($this->get($s['opt'], 'radius', $this->get($pane, 'background.outerRadius', '100%')), $r);
                if ($val !== null) {
                    $stops = isset($opt['stops']) && is_array($opt['stops']) ? $opt['stops'] : null;
                    $rr = max(0, min(1, ($val - $min) / ($max - $min)));
                    $c = $stops ? $this->stopColor($stops, $rr) : $s['color'];
                    $th = $this->get($s['opt'], 'threshold');
                    $from = ($th !== null && is_numeric($th)) ? $angle($th) : $start;
                    $this->sector($cx, $cy, $ir, $or, $from, $angle($val), $c);
                }
                if (!isset($drawnAxes[$ai])) {
                    $drawnAxes[$ai] = true;
                    $this->solidAxis($opt, $cx, $cy, $ir, $or, $start, $end, $min, $max);
                }
                $this->gaugeLabel($s, $val, $cx, $cy, true);
                continue;
            }
            if (!isset($drawnAxes[$ai])) {
                $drawnAxes[$ai] = true;
                $this->gaugeScale($opt, $cx, $cy, $r, $min, $max, $angle);
            }
            if ($val !== null) $this->gaugeDial($s, $cx, $cy, $r, $angle($val));
            $this->gaugeLabel($s, $val, $cx, $cy, false, $r);
        }
    }

    function gaugeScale($opt, $cx, $cy, $r, $min, $max, $angle)
    {
        // value bands along the edge
        $bands = isset($opt['plotBands']) && is_array($opt['plotBands']) ? $opt['plotBands'] : array();
        foreach ($bands as $b) {
            if (!isset($b['from']) || !isset($b['to'])) continue;
            $thick = isset($b['thickness']) ? $this->pct($b['thickness'], $r) : 10;
            $outer = isset($b['outerRadius']) ? $this->pct($b['outerRadius'], $r) : $r;
            $this->sector($cx, $cy, $outer - $thick, $outer, $angle($b['from']), $angle($b['to']), isset($b['color']) ? $b['color'] : '#cccccc');
        }
        $tickColor = $this->get($opt, 'tickColor', $this->dark ? '#bbbbbb' : '#666666');
        $minorColor = $this->get($opt, 'minorTickColor', $this->dark ? '#999999' : '#999999');
        $len = 72 / max(1, $r) * 180 / M_PI;
        $pix = (float)$this->get($opt, 'tickPixelInterval', 72);
        $arcLen = abs($angle($max) - $angle($min)) / 180 * M_PI * $r;
        $ticks = $this->linearTicks($min, $max, max(1, $arcLen), $pix, true, true, isset($opt['tickInterval']) ? (float)$opt['tickInterval'] : null);
        unset($len);
        $minorInt = $this->get($opt, 'minorTickInterval', 'auto');
        if ($minorInt !== null && count($ticks) > 1) {
            $step = is_numeric($minorInt) ? (float)$minorInt : ($ticks[1] - $ticks[0]) / 5;
            if ($step > 0) {
                for ($v = $ticks[0]; $v <= $max + 1e-9; $v += $step) {
                    if ($v < $min - 1e-9) continue;
                    $a = deg2rad($angle($v));
                    $ml = (float)$this->get($opt, 'minorTickLength', 10);
                    $this->line(array($cx + $r * sin($a), $cy - $r * cos($a), $cx + ($r - $ml) * sin($a), $cy - ($r - $ml) * cos($a)), (float)$this->get($opt, 'minorTickWidth', 1), $minorColor);
                }
            }
        }
        $tl = (float)$this->get($opt, 'tickLength', 10);
        $tw = (float)$this->get($opt, 'tickWidth', 2);
        $st = $this->textStyle($this->get($opt, 'labels.style'), array('fontSize' => '11px', 'color' => $this->dark ? '#e0e0e3' : '#666666'));
        $dist = $this->get($opt, 'labels.distance', -20);
        $rot = $this->get($opt, 'labels.rotation');
        $full = abs($angle($max) - $angle($min)) >= 359.9;
        foreach ($ticks as $v) {
            if ($v < $min - 1e-9 || $v > $max + 1e-9) continue;
            if ($full && abs($v - $max) < 1e-9 && $v != $ticks[0]) continue;
            $ang = $angle($v);
            $a = deg2rad($ang);
            if ($tw > 0) $this->line(array($cx + $r * sin($a), $cy - $r * cos($a), $cx + ($r - $tl) * sin($a), $cy - ($r - $tl) * cos($a)), $tw, $tickColor);
            if ($this->get($opt, 'labels.enabled', true) === false) continue;
            $lr = $r + $this->pct($dist, $r) - 4;
            $text = $this->get($opt, 'labels.format') ? $this->format($opt['labels']['format'], array('value' => $v)) : $this->numberFormat($v);
            $tx = $cx + $lr * sin($a);
            $ty = $cy - $lr * cos($a);
            if ($rot === 'auto') {
                // text turned along the arc
                $this->text($tx, $ty, $text, $st, 'center', 'middle', -$ang);
            } else {
                $this->text($tx, $ty, $text, $st, 'center', 'middle');
            }
        }
        $title = $this->get($opt, 'title.text');
        if ($title) {
            $tst = $this->textStyle($this->get($opt, 'title.style'), array('fontSize' => '12px', 'color' => '#666666'));
            $this->text($cx, $cy - $r * 0.45 + (float)$this->get($opt, 'title.y', 0), $this->plain($title), $tst, 'center', 'middle');
        }
    }

    function gaugeDial($s, $cx, $cy, $r, $ang)
    {
        $dial = $this->merge(array('backgroundColor' => '#000000', 'radius' => '80%', 'baseWidth' => 3, 'topWidth' => 1, 'baseLength' => '70%', 'rearLength' => '10%', 'borderWidth' => 0),
            $this->get($s['opt'], 'dial', array()));
        $pivot = $this->merge(array('backgroundColor' => '#000000', 'radius' => 5), $this->get($s['opt'], 'pivot', array()));
        $len = $this->pct($dial['radius'], $r);
        $baseLen = $this->pct($dial['baseLength'], $len);
        $rear = $this->pct($dial['rearLength'], $r);
        $bw = (float)$dial['baseWidth'] / 2;
        $tw = (float)$dial['topWidth'] / 2;
        $a = deg2rad($ang);
        $ux = sin($a);
        $uy = -cos($a);
        $nx = -$uy;
        $ny = $ux;
        $pts = array(
            $cx - $rear * $ux + $bw * $nx, $cy - $rear * $uy + $bw * $ny,
            $cx + $baseLen * $ux + $bw * $nx, $cy + $baseLen * $uy + $bw * $ny,
            $cx + $len * $ux + $tw * $nx, $cy + $len * $uy + $tw * $ny,
            $cx + $len * $ux - $tw * $nx, $cy + $len * $uy - $tw * $ny,
            $cx + $baseLen * $ux - $bw * $nx, $cy + $baseLen * $uy - $bw * $ny,
            $cx - $rear * $ux - $bw * $nx, $cy - $rear * $uy - $bw * $ny,
        );
        $this->polygon($pts, $dial['backgroundColor']);
        $this->circle($cx, $cy, (float)$pivot['radius'], $pivot['backgroundColor']);
    }

    function gaugeLabel($s, $val, $cx, $cy, $solid, $r = 0)
    {
        if ($val === null) return;
        $dl = $this->get($s['opt'], 'dataLabels', array());
        if (!is_array($dl) || (isset($dl['enabled']) && !$dl['enabled'])) return;
        $fmt = isset($dl['format']) ? $dl['format'] : '{y}';
        $y = isset($dl['y']) ? (float)$dl['y'] : ($solid ? 0 : 15);
        $base = $this->textStyle(isset($dl['style']) ? $dl['style'] : array(), array('fontSize' => '11px', 'fontWeight' => 'bold', 'color' => $this->dark ? '#e0e0e3' : '#333333'));
        if ($base['color'] === 'contrast') $base['color'] = $this->dark ? '#e0e0e3' : '#333333';
        $base['outline'] = 'none';
        if ($solid || preg_match('/<span/i', $fmt)) {
            // spans of the label: each with its own size and colour, lines split by <br>
            $html = $this->format($fmt, array('y' => $val, 'point' => array('y' => $val)));
            $lines = preg_split('/<br\s*\/?>/i', $html);
            $yy = $cy + $y;
            $box = array($cx - 20, $yy, 40, 20);
            if ($this->overlaps($box)) return;
            $this->labelBoxes[] = $box;
            foreach ($lines as $line) {
                $st = $base;
                if (preg_match('/font-size:\s*(\d+)px/i', $line, $m)) $st['size'] = (float)$m[1];
                if (preg_match('/color:\s*([#\w(),.\s]+?)\s*[;"]/i', $line, $m)) {
                    $c = trim($m[1]);
                    if ($c == 'black' && $this->dark) $c = '#e0e0e3';
                    $st['color'] = $c;
                }
                if (preg_match('/opacity:\s*([\d.]+)/i', $line, $m)) $st['opacity'] = (float)$m[1];
                $text = $this->plain($line);
                if ($text === '') continue;
                $this->text($cx, $yy, $text, $st, 'center', 'top');
                $yy += $st['size'] * 1.15;
            }
            return;
        }
        $text = $this->plain($this->format($fmt, array('y' => $val, 'point' => array('y' => $val))));
        list($tw, $th) = $this->textSize($text, $base);
        $bx = $cx - $tw / 2 - 4;
        $by = $cy + $y;
        $bw = (float)$this->get($dl, 'borderWidth', 1);
        $inner = $this->get($dl, 'backgroundColor');
        if ($inner) $this->roundRect($bx, $by, $tw + 8, $th + 2, 3, $inner);
        if ($bw > 0) $this->strokeRoundRect($bx, $by, $tw + 8, $th + 2, 3, $bw, $this->get($dl, 'borderColor', '#cccccc'));
        $this->text($cx, $by + 1, $text, $base, 'center', 'top');
    }

    function bgUnder($x, $y)
    {
        $c = imagecolorat($this->im, $this->P($x), $this->P($y));
        return array(($c >> 16) & 255, ($c >> 8) & 255, $c & 255, 0);
    }

    function solidAxis($opt, $cx, $cy, $ir, $or, $start, $end, $min, $max)
    {
        $st = $this->textStyle($this->get($opt, 'labels.style'), array('fontSize' => '11px', 'color' => '#666666'));
        if ($this->get($opt, 'labels.enabled', true) !== false) {
            $ly = (float)$this->get($opt, 'labels.y', 16);
            $mid = ($ir + $or) / 2;
            $arcLen = abs($end - $start) / 180 * M_PI * $or;
            $ticks = $this->linearTicks($min, $max, max(1, $arcLen), (float)$this->get($opt, 'tickPixelInterval', 72), true, false,
                isset($opt['tickInterval']) ? (float)$opt['tickInterval'] : null);
            foreach ($ticks as $v) {
                if ($v < $min - 1e-9 || $v > $max + 1e-9) continue;
                $a = deg2rad($start + ($end - $start) * ($v - $min) / ($max - $min));
                $text = $this->get($opt, 'labels.format') ? $this->format($opt['labels']['format'], array('value' => $v)) : $this->numberFormat($v);
                list($tw, $th) = $this->textSize($text, $st);
                $x = $cx + $mid * sin($a);
                $y = $cy - $mid * cos($a) + $ly - 4;
                $box = array($x - $tw / 2, $y, $tw, $th);
                if ($this->overlaps($box)) continue;
                $this->labelBoxes[] = $box;
                $this->text($x, $y, $text, $st, 'center', 'top');
            }
        }
        $title = $this->get($opt, 'title.text');
        if ($title) {
            $tst = $this->textStyle($this->get($opt, 'title.style'), array('fontSize' => '12px', 'color' => '#666666'));
            $text = $this->plain($title);
            list($tw, $th) = $this->textSize($text, $tst);
            $box = array($cx - $tw / 2, $cy - $or - 4 - $th, $tw, $th);
            if (!$this->overlaps($box)) {
                $this->labelBoxes[] = $box;
                $this->text($cx, $cy - $or - 4, $text, $tst, 'center', 'bottom');
            }
        }
    }

    // ---------------------------------------------------------------- polar (wind rose)

    function drawPolar($box)
    {
        $pane = isset($this->o['pane']) && is_array($this->o['pane']) ? $this->o['pane'] : array();
        $w = $box[2] - $box[0];
        $h = $box[3] - $box[1];
        $cx = $box[0] + $w / 2;
        $cy = $box[1] + $h / 2;
        $r = $this->pct(isset($pane['size']) ? $pane['size'] : '85%', min($w, $h)) / 2;
        $xopt = $this->o['xAxis'][0];
        $yopt = $this->o['yAxis'][0];
        $cats = isset($xopt['categories']) && is_array($xopt['categories']) ? $xopt['categories'] : array();
        $n = 0;
        foreach ($this->series as $s) $n = max($n, count($s['points']));
        if (!count($cats)) $cats = range(0, max(0, $n - 1));
        $n = max(1, count($cats));
        // stacked totals give the scale
        $tot = array();
        foreach ($this->visibleSeries() as $s) {
            foreach ($s['points'] as $i => $p) {
                if ($p['y'] !== null) $tot[$i] = (isset($tot[$i]) ? $tot[$i] : 0) + max(0, $p['y']);
            }
        }
        $max = count($tot) ? max($tot) : 1;
        if ($max <= 0) $max = 1;
        $ticks = $this->linearTicks(0, $max, $r, (float)$this->get($yopt, 'tickPixelInterval', 72), true, false);
        $vmax = max($max, end($ticks));
        $gridColor = $this->get($yopt, 'gridLineColor', '#e6e6e6');
        $axisColor = $this->get($xopt, 'gridLineColor', $gridColor);
        $st = $this->textStyle($this->get($yopt, 'labels.style'), array('fontSize' => '11px', 'color' => '#666666'));
        $xst = $this->textStyle($this->get($xopt, 'labels.style'), array('fontSize' => '11px', 'color' => '#666666'));
        $step = 360 / $n;
        foreach ($ticks as $t) {
            if ($t <= 0) continue;
            $rr = $t / $vmax * $r;
            if ($this->get($yopt, 'gridLineInterpolation') == 'polygon') {
                $pts = array();
                for ($i = 0; $i <= $n; $i++) {
                    $a = deg2rad($i * $step);
                    $pts[] = $cx + $rr * sin($a);
                    $pts[] = $cy - $rr * cos($a);
                }
                $this->line($pts, 1, $gridColor);
            } else {
                $this->arcLine($cx, $cy, $rr, 0, 360, 1, $gridColor);
            }
        }
        $this->arcLine($cx, $cy, $r, 0, 360, (float)$this->get($xopt, 'lineWidth', 1), $this->get($xopt, 'lineColor', '#ccd6eb'));
        for ($i = 0; $i < $n; $i++) {
            $a = deg2rad($i * $step);
            $this->line(array($cx, $cy, $cx + $r * sin($a), $cy - $r * cos($a)), 1, $axisColor);
            $this->text($cx + ($r + 14) * sin($a), $cy - ($r + 14) * cos($a), $this->plain($cats[$i]), $xst, 'center', 'middle');
        }
        $base = array();
        foreach ($this->visibleSeries() as $s) {
            foreach ($s['points'] as $i => $p) {
                if ($p['y'] === null || $p['y'] <= 0) continue;
                $b = isset($base[$i]) ? $base[$i] : 0;
                $r1 = $b / $vmax * $r;
                $r2 = ($b + $p['y']) / $vmax * $r;
                $base[$i] = $b + $p['y'];
                $a = $i * $step;
                $half = $step / 2 * 0.8;
                $this->sector($cx, $cy, $r1, $r2, $a - $half, $a + $half, $s['color']);
            }
        }
        foreach ($ticks as $t) {
            if ($t <= 0) continue;
            $rr = $t / $vmax * $r;
            $text = $this->get($yopt, 'labels.format') ? $this->format($yopt['labels']['format'], array('value' => $t)) : $this->numberFormat($t);
            $this->text($cx + 3, $cy - $rr, $text, $st, 'left', 'bottom');
        }
    }
}
