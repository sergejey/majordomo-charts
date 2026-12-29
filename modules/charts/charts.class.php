<?php
/**
 * Charts
 * @package project
 * @author Wizard <sergejey@gmail.com>
 * @copyright http://majordomo.smartliving.ru/ (c)
 * @version 0.1 (wizard, 15:03:32 [Mar 03, 2016])
 */
//
//
class charts extends module
{
    /**
     * charts
     *
     * Module class constructor
     *
     * @access private
     */
    function __construct()
    {
        $this->name = "charts";
        $this->title = "Charts";
        $this->module_category = "<#LANG_SECTION_OBJECTS#>";
        $this->checkInstalled();
    }

    /**
     * saveParams
     *
     * Saving module parameters
     *
     * @access public
     */
    function saveParams($data = 0)
    {
        $p = array();
        if (isset($this->id)) {
            $p["id"] = $this->id;
        }
        if (isset($this->view_mode)) {
            $p["view_mode"] = $this->view_mode;
        }
        if (isset($this->edit_mode)) {
            $p["edit_mode"] = $this->edit_mode;
        }
        if (isset($this->data_source)) {
            $p["data_source"] = $this->data_source;
        }
        if (isset($this->tab)) {
            $p["tab"] = $this->tab;
        }
        return parent::saveParams($p);
    }

    /**
     * getParams
     *
     * Getting module parameters from query string
     *
     * @access public
     */
    function getParams()
    {
        global $id;
        global $mode;
        global $view_mode;
        global $edit_mode;
        global $data_source;
        global $tab;
        if (isset($id)) {
            $this->id = $id;
        }
        if (isset($mode)) {
            $this->mode = $mode;
        }
        if (isset($view_mode)) {
            $this->view_mode = $view_mode;
        }
        if (isset($edit_mode)) {
            $this->edit_mode = $edit_mode;
        }
        if (isset($data_source)) {
            $this->data_source = $data_source;
        }
        if (isset($tab)) {
            $this->tab = $tab;
        }
    }

    /**
     * Run
     *
     * Description
     *
     * @access public
     */
    function run()
    {
        $out = array();
        if ($this->action == 'admin') {
            $this->admin($out);
        } else {
            $this->usual($out);
        }
        if (isset($this->owner->action)) {
            $out['PARENT_ACTION'] = $this->owner->action;
        }
        if (isset($this->owner->name)) {
            $out['PARENT_NAME'] = $this->owner->name;
        }
        $out['VIEW_MODE'] = $this->view_mode;
        $out['EDIT_MODE'] = $this->edit_mode;
        $out['MODE'] = $this->mode;
        $out['ACTION'] = $this->action;
        $out['DATA_SOURCE'] = $this->data_source;
        $out['TAB'] = $this->tab;
        $this->data = $out;
        $p = new parser(DIR_TEMPLATES . $this->name . "/" . $this->name . ".html", $this->data, $this);
        $this->result = $p->result;
    }

    /**
     * BackEnd
     *
     * Module backend
     *
     * @access public
     */
    function admin(&$out)
    {
        if (isset($this->data_source) && !gr('data_source')) {
            $out['SET_DATASOURCE'] = 1;
        }

        if ($this->view_mode == 'help') {
            // the README of the module is the help page
            include_once(dirname(__FILE__) . '/charts_help.class.php');
            // the description lives in the module folder: the market drops README.md of the archive root on install
            $readme = dirname(__FILE__) . '/README.md';
            $out['HELP_HTML'] = is_file($readme) ? chartsHelp::render(file_get_contents($readme)) : '';
        }

        if ($this->view_mode == 'update_settings') {
            $this->getConfig();
            $this->config['IMAGE_LOCAL_ONLY'] = gr('image_local_only') ? 1 : 0;
            $this->saveConfig();
            $this->redirect("?data_source=charts");
        }

        if ($this->data_source == 'charts' || $this->data_source == '') {
            if ($this->view_mode == '' || $this->view_mode == 'search_charts') {
                $this->getConfig();
                $out['IMAGE_LOCAL_ONLY'] = !empty($this->config['IMAGE_LOCAL_ONLY']) ? 1 : 0;
                $this->search_charts($out);
            }
            if ($this->view_mode == 'edit_charts') {
                $this->edit_charts($out, $this->id);
            }
            if ($this->view_mode == 'delete_charts') {
                $this->delete_charts($this->id);
                $this->redirect("?data_source=charts");
            }
        }

        if ($this->view_mode == 'export_charts') {
            $this->exportCharts(array((int)$this->id));
        }
        if ($this->view_mode == 'import_charts') {
            $imported = 0;
            if (isset($_FILES['charts_file']['tmp_name']) && is_uploaded_file($_FILES['charts_file']['tmp_name'])) {
                $imported = $this->importCharts(json_decode(LoadFile($_FILES['charts_file']['tmp_name']), true));
            }
            $this->redirect("?data_source=charts&" . ($imported ? "imported=" . $imported : "import_error=1"));
        }

        if ($this->view_mode == 'clone_charts') {
            $rec = SQLSelectOne("SELECT * FROM charts WHERE ID='" . $this->id . "'");

            $charts_data = SQLSelect("SELECT * FROM charts_data WHERE CHART_ID='" . $rec['ID'] . "'");

            unset($rec['ID']);
            $rec['TITLE'] = $rec['TITLE'] . ' (copy)';
            $rec['ID'] = SQLInsert('charts', $rec);

            $total = count($charts_data);
            for ($i = 0; $i < $total; $i++) {
                unset($charts_data[$i]['ID']);
                $charts_data[$i]['CHART_ID'] = $rec['ID'];
                SQLInsert('charts_data', $charts_data[$i]);
            }

            $this->redirect("?id=" . $rec['ID'] . "&view_mode=edit_charts");
        }

        if (isset($this->data_source) && !gr('data_source')) {
            $out['SET_DATASOURCE'] = 1;
        }
        if ($this->data_source == 'charts_data') {
            if ($this->view_mode == '' || $this->view_mode == 'search_charts_data') {
                $this->search_charts_data($out);
            }
            if ($this->view_mode == 'edit_charts_data') {
                $this->edit_charts_data($out, $this->id);
            }
        }
    }


    function getDepthByType($depth)
    {
        // accepts "1d", "6h", "2w", "1m", "1y" and words: "day", "3days", "week", "hour", "month", "year"
        $units = array(
            'h' => 60, 'hour' => 60, 'hours' => 60,
            'd' => 1440, 'day' => 1440, 'days' => 1440,
            'w' => 10080, 'week' => 10080, 'weeks' => 10080,
            'm' => 24 * 30 * 60, 'month' => 24 * 30 * 60, 'months' => 24 * 30 * 60,
            'y' => 525600, 'year' => 525600, 'years' => 525600,
        );
        if (preg_match('/^\s*(\d*)\s*([a-z]+)\s*$/i', (string)$depth, $m) && isset($units[strtolower($m[2])])) {
            $value = ($m[1] === '') ? 1 : max(1, (int)$m[1]);
            return array($value, $units[strtolower($m[2])]);
        }
        return array(1, 1440);
    }

    private function isChartValueValid($value)
    {
        if ($value === null) {
            return false;
        }
        if (is_string($value)) {
            $v = trim($value);
            if ($v === '' || strtolower($v) === 'null' || strtolower($v) === 'nan') {
                return false;
            }
        }
        return true;
    }

    private function normalizeChartValue($value)
    {
        // Keep comma decimals, but do not turn "null"/empty into 0.
        if (!$this->isChartValueValid($value)) {
            return null;
        }
        $value = str_replace(',', '.', (string)$value);
        return (float)preg_replace('/[^\d\.\-]/', '', $value);
    }

    function uiColor($v)
    {
        $v = trim((string)$v);
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $v)) {
            return $v;
        }
        return '';
    }

    // #rgb or #rrggbb only, normalized to #rrggbb (keeps charts.TYPE within 255 chars)
    function uiColorRgb($v)
    {
        $v = strtolower(trim((string)$v));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $v, $m)) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : '';
    }

    function uiNumber($v)
    {
        $v = str_replace(',', '.', trim((string)$v));
        if ($v === '' || !is_numeric($v)) {
            return '';
        }
        return (float)$v;
    }

    function uiOption($v, $allowed)
    {
        $v = (string)$v;
        return in_array($v, $allowed, true) ? $v : '';
    }

    // chart level UI options, stored as JSON in charts.TYPE
    function sanitizeChartUi($ui)
    {
        if (!is_array($ui)) {
            $ui = array();
        }
        $res = array();
        $res['credits'] = empty($ui['credits']) ? 0 : 1;
        $res['export'] = empty($ui['export']) ? 0 : 1;
        // hide the chart title and subtitle, axis names, axis scale labels
        $res['notitle'] = empty($ui['notitle']) ? 0 : 1;
        $res['noatitle'] = empty($ui['noatitle']) ? 0 : 1;
        $res['nolabels'] = empty($ui['nolabels']) ? 0 : 1;
        $res['legend'] = $this->uiOption(isset($ui['legend']) ? $ui['legend'] : '', array('off', 'top', 'right'));
        $res['grid'] = $this->uiOption(isset($ui['grid']) ? $ui['grid'] : '', array('off', 'xy'));
        $res['dial'] = $this->uiOption(isset($ui['dial']) ? $ui['dial'] : '', array('light', 'dark'));
        // one font for every text of the chart, chosen from fonts present on devices without downloads
        $res['font'] = $this->uiOption(isset($ui['font']) ? $ui['font'] : '', array('system', 'sans', 'verdana', 'tahoma', 'trebuchet', 'condensed', 'serif', 'mono'));
        $res['group'] = $this->uiOption(isset($ui['group']) ? $ui['group'] : '', array('hour', 'day', 'month'));
        $res['gtype'] = $this->uiOption(isset($ui['gtype']) ? $ui['gtype'] : '', array('min', 'max'));
        $height = isset($ui['height']) ? (int)$ui['height'] : 0;
        $res['height'] = ($height >= 100 && $height <= 2000) ? $height : 0;
        foreach (array('axisc', 'tickc', 'labelc', 'bg', 'pbg', 'pbg2', 'gc', 'ttb', 'ttc') as $k) {
            $res[$k] = $this->uiColorRgb(isset($ui[$k]) ? $ui[$k] : '');
        }
        $gw = isset($ui['gw']) ? (int)$ui['gw'] : 0;
        $res['gw'] = ($gw >= 1 && $gw <= 5) ? $gw : 0;
        $gs = isset($ui['gs']) ? (int)$ui['gs'] : 0;
        $res['gs'] = ($gs >= 20 && $gs <= 400) ? $gs : 0;
        foreach ($this->chartUiSchema() as $k => $spec) {
            $res[$k] = $this->uiBySpec(isset($ui[$k]) ? $ui[$k] : '', $spec);
        }
        return $res;
    }

    // chart options added later share one description: type, allowed values, limits.
    // The editor, saving, the preview and the checks all follow it.
    function chartUiSchema()
    {
        return array(
            // title, spacing, animation, palette, zoom, refresh, period buttons
            'tsz' => array('int', 10, 40),
            'tc' => array('color'),
            'tal' => array('option', array('left', 'right')),
            'sp' => array('int', 1, 40),
            'noanim' => array('bool'),
            // the background of the theme instead of a transparent chart
            'tbg' => array('bool'),
            'pal' => array('option', array('calm', 'bright', 'pastel', 'blue', 'green', 'warm', 'gray')),
            'zoom' => array('option', array('xy', 'none')),
            'refresh' => array('int', 1, 86400),
            'pbtn' => array('bool'),
            'cstack' => array('option', array('normal', 'percent')),
            // legend and tooltip
            'lfs' => array('int', 8, 24),
            'lc' => array('color'),
            'tsplit' => array('option', array('single')),
            'ttbd' => array('color'),
            'tdf' => array('option', array('dt', 'dm', 'time', 'date')),
            'chc' => array('color'),
            // gauge, pie, heatmap, wind rose, state bars
            'garc' => array('option', array('half', 'wide', 'full')),
            'gthick' => array('int', 5, 60),
            'gneedle' => array('color'),
            'donut' => array('int', 10, 90),
            'pdl' => array('option', array('name', 'percent')),
            'hagg' => array('option', array('min', 'max')),
            'hpal' => array('option', array('green', 'gray', 'heat')),
            'hborder' => array('bool'),
            'wsec' => array('option', array('8')),
            'wlim' => array('numlist', 8),
            'xrh' => array('int', 6, 60),
            // export
            'fname' => array('name', 60),
            'exset' => array('option', array('img', 'data')),
            'exw' => array('int', 300, 4000),
            'csvd' => array('option', array('semicolon', 'comma', 'tab')),
        );
    }

    // series options added later, as above
    function seriesUiSchema()
    {
        return array(
            // '1' logarithmic above zero, 'neg' below zero (orders grow downwards), 'sym' both ways
            'log' => array('option', array('1', 'neg', 'sym')),
            // the logarithm counts from this value instead of zero
            'logb' => array('num'),
            'opp' => array('option', array('left', 'right')),
            'atitle' => array('text', 60),
            // an axis of its own even when another series has the same unit
            'aown' => array('bool'),
            'dash' => array('option', array('ShortDash', 'ShortDot', 'Dot', 'Dash', 'LongDash', 'DashDot')),
            'fop' => array('int0', 0, 100),
            'msz' => array('int', 1, 12),
            'msym' => array('option', array('circle', 'square', 'diamond', 'triangle', 'triangle-down')),
            // '1' shows values on the chart, 'off' hides those a type shows by default
            'dl' => array('option', array('1', 'off')),
            'interp' => array('option', array('linear', 'smooth', 'stepBefore', 'stepAfter')),
            'hide' => array('bool'),
            'gap' => array('int', 1, 10080),
            'states' => array('mtext', 400),
            // input filters, applied to every value read from the history in this order:
            // sign change, factor, offset, absolute value
            'finv' => array('bool'),
            'fmul' => array('num'),
            'fadd' => array('num'),
            'fabs' => array('bool'),
        );
    }

    // editor fields of the chart options above, in groups; a group with "need" is shown
    // only when the chart has a series of that kind, "mode" limits it to history or realtime charts
    function chartUiFields()
    {
        return array(
            array('title' => 'CHARTS_GROUP_LOOK', 'fields' => array(
                array('tsz', 'number', 'CHARTS_TITLE_SIZE', 'unit' => 'px'),
                array('tc', 'color', 'CHARTS_TITLE_COLOR', 'default' => '#333333'),
                array('tal', 'select', 'CHARTS_TITLE_ALIGN', 'empty' => 'CHARTS_ALIGN_CENTER', 'options' => array('left' => 'CHARTS_ALIGN_LEFT', 'right' => 'CHARTS_ALIGN_RIGHT')),
                array('sp', 'number', 'CHARTS_SPACING', 'unit' => 'px'),
                array('pal', 'select', 'CHARTS_PALETTE', 'empty' => 'CHARTS_BY_THEME', 'options' => array('calm' => 'CHARTS_PAL_CALM', 'bright' => 'CHARTS_PAL_BRIGHT', 'pastel' => 'CHARTS_PAL_PASTEL', 'blue' => 'CHARTS_PAL_BLUE', 'green' => 'CHARTS_PAL_GREEN', 'warm' => 'CHARTS_PAL_WARM', 'gray' => 'CHARTS_PAL_GRAY')),
                array('tbg', 'check', 'CHARTS_THEME_BG'),
                array('noanim', 'check', 'CHARTS_NO_ANIMATION'),
                array('refresh', 'number', 'CHARTS_REFRESH', 'unit' => 'CHARTS_SECONDS'),
                array('zoom', 'select', 'CHARTS_ZOOM', 'mode' => 'history', 'empty' => 'CHARTS_ZOOM_X', 'options' => array('xy' => 'CHARTS_ZOOM_XY', 'none' => 'CHARTS_ZOOM_NONE')),
                array('pbtn', 'check', 'CHARTS_PERIOD_BUTTONS', 'mode' => 'history'),
                array('cstack', 'select', 'CHARTS_COLUMN_STACK', 'mode' => 'history', 'empty' => 'CHARTS_STACK_OFF', 'options' => array('normal' => 'CHARTS_STACK_NORMAL', 'percent' => 'CHARTS_STACK_PERCENT')),
            )),
            array('title' => 'CHARTS_GROUP_LEGEND', 'fields' => array(
                array('lfs', 'number', 'CHARTS_LEGEND_SIZE', 'unit' => 'px'),
                array('lc', 'color', 'CHARTS_LEGEND_COLOR', 'default' => '#333333'),
                array('tsplit', 'select', 'CHARTS_TOOLTIP_MODE', 'mode' => 'history', 'empty' => 'CHARTS_TOOLTIP_SHARED', 'options' => array('single' => 'CHARTS_TOOLTIP_SINGLE')),
                array('tdf', 'select', 'CHARTS_TOOLTIP_DATE', 'mode' => 'history', 'empty' => 'CHARTS_AUTO', 'options' => array('dt' => '31.12.2026 23:59', 'dm' => '31.12 23:59', 'time' => '23:59', 'date' => '31.12.2026')),
                array('ttbd', 'color', 'CHARTS_TOOLTIP_BORDER', 'default' => '#999999'),
                array('chc', 'color', 'CHARTS_CROSSHAIR_COLOR', 'mode' => 'history', 'default' => '#cccccc'),
            )),
            array('title' => 'CHARTS_GROUP_GAUGE', 'need' => 'gauge', 'mode' => 'realtime', 'fields' => array(
                array('garc', 'select', 'CHARTS_ARC', 'empty' => 'CHARTS_DEFAULT_ARC', 'options' => array('half' => 'CHARTS_ARC_HALF', 'wide' => 'CHARTS_ARC_WIDE', 'full' => 'CHARTS_ARC_FULL')),
                array('gthick', 'number', 'CHARTS_ARC_THICKNESS', 'unit' => '%'),
                array('gneedle', 'color', 'CHARTS_NEEDLE_COLOR', 'default' => '#000000'),
            )),
            array('title' => 'CHARTS_GROUP_PIE', 'need' => 'pie', 'mode' => 'realtime', 'fields' => array(
                array('donut', 'number', 'CHARTS_DONUT', 'unit' => '%'),
                array('pdl', 'select', 'CHARTS_PIE_LABELS', 'empty' => 'CHARTS_PIE_LABELS_OFF', 'options' => array('name' => 'CHARTS_PIE_LABELS_NAME', 'percent' => 'CHARTS_PIE_LABELS_PERCENT')),
            )),
            array('title' => 'CHARTS_GROUP_HEAT', 'need' => 'heatmap', 'mode' => 'history', 'fields' => array(
                array('hagg', 'select', 'CHARTS_HEAT_VALUE', 'empty' => 'CHARTS_AVG', 'options' => array('min' => 'MIN_VALUE', 'max' => 'MAX_VALUE')),
                array('hpal', 'select', 'CHARTS_PALETTE', 'empty' => 'CHARTS_HEAT_PAL_DEFAULT', 'options' => array('green' => 'CHARTS_PAL_GREEN', 'gray' => 'CHARTS_PAL_GRAY', 'heat' => 'CHARTS_PAL_WARM')),
                array('hborder', 'check', 'CHARTS_HEAT_BORDER'),
            )),
            array('title' => 'CHARTS_GROUP_WIND', 'need' => 'windrose', 'mode' => 'history', 'fields' => array(
                array('wsec', 'select', 'CHARTS_WIND_SECTORS', 'empty' => '16', 'options' => array('8' => '8')),
                array('wlim', 'text', 'CHARTS_WIND_LIMITS', 'placeholder' => '1, 3, 5, 8, 11'),
            )),
            array('title' => 'CHARTS_GROUP_STATES', 'need' => 'xrange', 'mode' => 'history', 'fields' => array(
                array('xrh', 'number', 'CHARTS_ROW_HEIGHT', 'unit' => 'px'),
            )),
            array('title' => 'CHARTS_GROUP_EXPORT', 'fields' => array(
                array('fname', 'text', 'CHARTS_FILE_NAME', 'placeholder' => 'chart'),
                array('exset', 'select', 'CHARTS_EXPORT_ITEMS', 'empty' => 'CHARTS_EXPORT_ALL', 'options' => array('img' => 'CHARTS_EXPORT_IMG', 'data' => 'CHARTS_EXPORT_DATA')),
                array('exw', 'number', 'CHARTS_EXPORT_WIDTH', 'unit' => 'px'),
                array('csvd', 'select', 'CHARTS_CSV_FORMAT', 'empty' => 'CHARTS_AUTO', 'options' => array('semicolon' => 'CHARTS_CSV_SEMICOLON', 'comma' => 'CHARTS_CSV_COMMA', 'tab' => 'CHARTS_CSV_TAB')),
            )),
        );
    }

    // editor fields of the series options; "types" are the series types a field applies to
    function seriesUiFields()
    {
        $axis = 'spline spline_min line step column delta area area_stack arearange columnrange scatter';
        $lines = 'spline spline_min line step area area_stack arearange';
        $points = 'spline line step area area_stack arearange scatter xy';
        $values = 'spline spline_min line step column delta area area_stack arearange columnrange heatmap scatter xy gauge solidgauge pie bar';
        return array(
            array('finv', 'check', 'CHARTS_FILTER_INVERT', 'types' => $values),
            array('fmul', 'number', 'CHARTS_FILTER_FACTOR', 'types' => $values, 'step' => 'any', 'placeholder' => '1'),
            array('fadd', 'number', 'CHARTS_FILTER_OFFSET', 'types' => $values, 'step' => 'any', 'placeholder' => '0'),
            array('fabs', 'check', 'CHARTS_FILTER_ABS', 'types' => $values),
            array('atitle', 'text', 'CHARTS_AXIS_TITLE', 'types' => $axis),
            array('aown', 'check', 'CHARTS_AXIS_OWN', 'types' => $axis),
            array('opp', 'select', 'CHARTS_AXIS_SIDE', 'types' => $axis, 'empty' => 'CHARTS_AUTO', 'options' => array('left' => 'CHARTS_ALIGN_LEFT', 'right' => 'CHARTS_ALIGN_RIGHT')),
            array('log', 'select', 'CHARTS_LOG_SCALE', 'types' => $axis . ' xy', 'empty' => 'NO', 'options' => array('1' => 'CHARTS_LOG_POSITIVE', 'neg' => 'CHARTS_LOG_NEGATIVE', 'sym' => 'CHARTS_LOG_SIGNED')),
            array('logb', 'number', 'CHARTS_LOG_BASE', 'types' => $axis . ' xy', 'step' => 'any', 'placeholder' => '0'),
            array('dash', 'select', 'CHARTS_DASH', 'types' => $lines, 'empty' => 'CHARTS_DASH_SOLID', 'options' => array('ShortDash' => '- - - -', 'ShortDot' => '· · · ·', 'Dot' => '•  •  •', 'Dash' => '— — —', 'LongDash' => '—— ——', 'DashDot' => '— · — ·')),
            array('fop', 'number', 'CHARTS_FILL_OPACITY', 'types' => 'area area_stack arearange', 'unit' => '%'),
            array('msz', 'number', 'CHARTS_MARKER_SIZE', 'types' => $points, 'unit' => 'px'),
            array('msym', 'select', 'CHARTS_MARKER_SYMBOL', 'types' => $points, 'empty' => 'CHARTS_AUTO', 'options' => array('circle' => '●', 'square' => '■', 'diamond' => '◆', 'triangle' => '▲', 'triangle-down' => '▼')),
            array('gap', 'number', 'CHARTS_GAP', 'types' => 'spline spline_min line step area area_stack column', 'unit' => 'CHARTS_SHORT_MINUTES'),
            array('interp', 'select', 'CHARTS_INTERP', 'types' => $lines, 'empty' => 'CHARTS_AUTO', 'options' => array('linear' => 'CHARTS_INTERP_LINEAR', 'smooth' => 'CHARTS_INTERP_SMOOTH', 'stepBefore' => 'CHARTS_INTERP_STEP_BEFORE', 'stepAfter' => 'CHARTS_INTERP_STEP_AFTER')),
            array('dl', 'select', 'CHARTS_DATA_LABELS', 'types' => 'spline spline_min line step column delta area area_stack arearange columnrange heatmap xrange gauge solidgauge bar', 'empty' => 'CHARTS_AUTO', 'options' => array('1' => 'SHOW', 'off' => 'HIDE')),
            array('hide', 'check', 'CHARTS_HIDDEN', 'types' => 'spline spline_min line step column delta area area_stack arearange columnrange scatter xrange'),
            array('states', 'textarea', 'CHARTS_STATE_NAMES', 'types' => 'xrange', 'placeholder' => 'CHARTS_STATE_NAMES_EXAMPLE'),
        );
    }

    // buttons that switch the history period of a shown chart; the saved period is one of them
    function periodButtons($depth, $type)
    {
        $list = array(array(1, 60), array(6, 60), array(1, 1440), array(7, 1440), array(30, 1440));
        $own = $depth * $type;
        $found = false;
        foreach ($list as $item) {
            if ($item[0] * $item[1] == $own) $found = true;
        }
        if (!$found) $list[] = array((int)$depth, (int)$type);
        usort($list, function ($a, $b) {
            return $a[0] * $a[1] - $b[0] * $b[1];
        });
        $res = array();
        foreach ($list as $item) {
            $minutes = $item[0] * $item[1];
            if ($minutes % 1440 == 0) {
                $title = ($minutes / 1440) . $this->uiLang('CHARTS_SHORT_DAYS');
            } elseif ($minutes % 60 == 0) {
                $title = ($minutes / 60) . $this->uiLang('CHARTS_SHORT_HOURS');
            } else {
                $title = $minutes . $this->uiLang('CHARTS_SHORT_MINUTES');
            }
            $res[] = array('HD' => $item[0], 'HT' => $item[1], 'TITLE' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'), 'ACTIVE' => ($minutes == $own) ? 1 : 0);
        }
        return $res;
    }

    // series types each option applies to, as the editor shows them (charts_edit_data.html and seriesUiFields)
    function seriesUiTypes()
    {
        $value = 'spline spline_min line step column delta area area_stack arearange columnrange heatmap scatter xy gauge solidgauge';
        $axis = 'spline spline_min line step column delta area area_stack arearange columnrange scatter';
        $types = array(
            'color' => 'spline spline_min line step column delta area area_stack arearange columnrange heatmap xrange scatter xy solidgauge',
            'width' => 'spline spline_min line step area area_stack arearange',
            'markers' => 'spline line step area area_stack arearange',
            'decimals' => $value . ' pie',
            'min' => $value,
            'max' => $value,
            'zones' => $value,
            'gradient' => 'area area_stack arearange solidgauge',
            'lines' => $axis,
            'bands' => $axis,
        );
        foreach ($this->seriesUiFields() as $field) {
            $types[$field[0]] = $field['types'];
        }
        return $types;
    }

    // options kept from another type of the series stay stored but are not applied:
    // a log scale set for a line would break state bars or a heatmap
    function seriesUiForType($ui, $type)
    {
        if ((string)$type === '') return $ui;
        $empty = $this->sanitizeSeriesUi(array());
        foreach ($this->seriesUiTypes() as $k => $types) {
            if (array_key_exists($k, $ui) && !in_array($type, explode(' ', $types), true)) {
                $ui[$k] = $empty[$k];
            }
        }
        return $ui;
    }

    function uiLang($key)
    {
        return defined('LANG_' . $key) ? constant('LANG_' . $key) : $key;
    }

    // one editor control; the value is escaped for HTML and for the template engine
    function uiControl($field, $value, $name, $data)
    {
        $esc = function ($v) {
            return str_replace(array('[', ']'), array('&#91;', '&#93;'), htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'));
        };
        $kind = $field[1];
        $attr = ' name="' . $esc($name) . '" ' . $data;
        if ($kind == 'check') {
            return '<label class="charts-ui-inline"><input type="checkbox" value="1"' . $attr . ($value ? ' checked' : '') . '> ' . $esc($this->uiLang($field[2])) . '</label>';
        }
        if ($kind == 'select') {
            $html = '<select class="form-control"' . $attr . '><option value="">' . $esc($this->uiLang(isset($field['empty']) ? $field['empty'] : 'DEFAULT')) . '</option>';
            foreach ($field['options'] as $v => $label) {
                $html .= '<option value="' . $esc($v) . '"' . ((string)$value === (string)$v ? ' selected' : '') . '>' . $esc($this->uiLang($label)) . '</option>';
            }
            return $html . '</select>';
        }
        if ($kind == 'color') {
            $on = ($value !== '' && $value !== 0);
            $color = $on ? $value : $field['default'];
            $check = $name . '_on';
            return '<div class="charts-ui-color"><label class="form-control charts-ui-check" title="' . $esc($this->uiLang('CHARTS_CUSTOM')) . '"><input type="checkbox" name="' . $esc($check) . '" value="1"' . ($on ? ' checked' : '') . '></label>' .
                '<input type="color" class="form-control"' . $attr . ' value="' . $esc($color) . '" onInput="this.form.elements[\'' . $esc($check) . '\'].checked=true;"></div>';
        }
        $placeholder = isset($field['placeholder']) ? ' placeholder="' . $esc($this->uiLang($field['placeholder'])) . '"' : ' placeholder="' . $esc($this->uiLang('DEFAULT')) . '"';
        if ($kind == 'textarea') {
            return '<textarea class="form-control" rows="3"' . $attr . $placeholder . '>' . $esc($value) . '</textarea>';
        }
        if ($kind == 'number') {
            if ($value === 0) $value = '';
            $step = isset($field['step']) ? ' step="' . $esc($field['step']) . '"' : '';
            $html = '<input type="number" class="form-control"' . $attr . $step . ' value="' . $esc($value) . '"' . $placeholder . '>';
            if (isset($field['unit'])) {
                $unit = $this->uiLang($field['unit']);
                if (strpos($unit, '|') !== false) {
                    // plural forms: the "many" form reads right after a number field
                    $forms = explode('|', $unit);
                    $unit = end($forms);
                }
                // own flex row: input-group markup differs between Bootstrap 3 and 5 themes
                $html = '<div class="charts-ui-unit">' . $html . '<span>' . $esc($unit) . '</span></div>';
            }
            return $html;
        }
        return '<input type="text" class="form-control"' . $attr . ' value="' . $esc($value) . '"' . $placeholder . '>';
    }

    // chart option groups for the editor template; $has lists the special kinds the chart has
    function chartUiGroupsOut($ui, $has)
    {
        $groups = array();
        foreach ($this->chartUiFields() as $group) {
            if (isset($group['need']) && empty($has[$group['need']])) continue;
            $fields = array();
            foreach ($group['fields'] as $field) {
                $fields[] = array(
                    'LABEL' => htmlspecialchars($this->uiLang($field[2]), ENT_QUOTES, 'UTF-8'),
                    'CHECK' => ($field[1] == 'check') ? 1 : 0,
                    'MODE' => isset($field['mode']) ? $field['mode'] : '',
                    'CONTROL' => $this->uiControl($field, isset($ui[$field[0]]) ? $ui[$field[0]] : '', 'ui_' . $field[0], 'data-cui="' . $field[0] . '"'),
                );
            }
            $groups[] = array(
                'TITLE' => htmlspecialchars($this->uiLang($group['title']), ENT_QUOTES, 'UTF-8'),
                'MODE' => isset($group['mode']) ? $group['mode'] : '',
                'FIELDS' => $fields,
            );
        }
        return $groups;
    }

    // series option fields for one series panel
    function seriesUiFieldsOut($ui, $pid)
    {
        $fields = array();
        foreach ($this->seriesUiFields() as $field) {
            $fields[] = array(
                'LABEL' => htmlspecialchars($this->uiLang($field[2]), ENT_QUOTES, 'UTF-8'),
                'CHECK' => ($field[1] == 'check') ? 1 : 0,
                'WIDE' => ($field[1] == 'textarea') ? 1 : 0,
                'TYPES' => $field['types'],
                'CONTROL' => $this->uiControl($field, isset($ui[$field[0]]) ? $ui[$field[0]] : '', 'ui_' . $field[0] . $pid, 'data-sui="' . $field[0] . '"'),
            );
        }
        return $fields;
    }

    // chart options of the later schema as posted by the editor
    function chartUiPosted()
    {
        $ui = array();
        foreach ($this->chartUiSchema() as $k => $spec) {
            if ($spec[0] == 'color') {
                $ui[$k] = gr('ui_' . $k . '_on') ? gr('ui_' . $k) : '';
            } else {
                $ui[$k] = gr('ui_' . $k);
            }
        }
        return $ui;
    }

    // series options of the later schema, reference lines and bands as posted for series $pid
    function seriesUiPosted($pid)
    {
        $ui = array();
        foreach ($this->seriesUiSchema() as $k => $spec) {
            $ui[$k] = gr('ui_' . $k . $pid);
        }
        foreach (array('lines' => array('value', 'color', 'label'), 'bands' => array('from', 'to', 'color', 'label')) as $list => $keys) {
            $ui[$list] = array();
            $on = gr('ui_' . $list . '_on' . $pid);
            if (!is_array($on)) continue;
            foreach ($on as $n) {
                $item = array();
                foreach ($keys as $key) {
                    $values = gr('ui_' . $list . '_' . $key . $pid);
                    $item[$key] = (is_array($values) && isset($values[$n])) ? $values[$n] : '';
                }
                $ui[$list][] = $item;
            }
        }
        return $ui;
    }

    // rows of reference lines and bands for the editor, three of each, filled from $ui
    function seriesLinesOut($ui, $pid)
    {
        $esc = function ($v) {
            return str_replace(array('[', ']'), array('&#91;', '&#93;'), htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'));
        };
        $out = array();
        foreach (array('lines' => '#e53935', 'bands' => '#43a047') as $list => $color) {
            $rows = array();
            for ($n = 0; $n < 3; $n++) {
                $item = isset($ui[$list][$n]) ? $ui[$list][$n] : array();
                $rows[] = array(
                    'N' => $n,
                    'PID' => $pid,
                    'ON' => $item ? 1 : 0,
                    'VALUE' => $esc(isset($item['value']) ? $item['value'] : ''),
                    'FROM' => $esc(isset($item['from']) ? $item['from'] : ''),
                    'TO' => $esc(isset($item['to']) ? $item['to'] : ''),
                    'COLOR' => $esc((isset($item['color']) && $item['color'] !== '') ? $item['color'] : $color),
                    'LABEL' => $esc(isset($item['label']) ? $item['label'] : ''),
                );
            }
            $out[strtoupper($list)] = $rows;
        }
        return $out;
    }

    // one value checked by its description; the empty value means "as by default"
    function uiBySpec($v, $spec)
    {
        if (is_array($v) || is_object($v)) $v = '';
        switch ($spec[0]) {
            case 'bool':
                return empty($v) ? 0 : 1;
            case 'option':
                return $this->uiOption($v, $spec[1]);
            case 'int':
                $v = trim((string)$v);
                if ($v === '' || !is_numeric($v)) return 0;
                $n = (int)$v;
                return ($n >= $spec[1] && $n <= $spec[2]) ? $n : 0;
            case 'num':
                return $this->uiNumber($v);
            case 'int0':
                // zero is a real value here, so the default is the empty string
                $v = trim((string)$v);
                if ($v === '' || !is_numeric($v)) return '';
                return max($spec[1], min($spec[2], (int)$v));
            case 'color':
                return $this->uiColorRgb($v);
            case 'text':
            case 'mtext':
                $v = (string)$v;
                $v = ($spec[0] == 'mtext') ? str_replace("\r", '', $v) : preg_replace('/\s+/u', ' ', $v);
                // control chars and markup brackets (Highcharts reads tags in texts)
                $v = preg_replace('/[\x00-\x09\x0B-\x1F\x7F<>]/u', '', $v);
                if (!is_string($v)) return '';
                if (preg_match('/^.{0,' . (int)$spec[1] . '}/us', $v, $m)) $v = $m[0];
                return trim($v);
            case 'numlist':
                // ascending positive numbers: "1,3,5,8,11"
                $list = array();
                foreach (preg_split('/[\s;,]+/', str_replace(',', ' ', (string)$v)) as $item) {
                    if ($item === '' || !is_numeric($item)) continue;
                    $n = (float)$item;
                    if ($n > 0 && (!$list || $n > end($list))) $list[] = $n;
                }
                return $list ? implode(',', array_slice($list, 0, $spec[1])) : '';
            case 'name':
                $v = preg_replace('/[^\p{L}\p{N}_\-]+/u', '-', trim((string)$v));
                $v = trim((string)$v, '-');
                if (preg_match('/^.{0,' . (int)$spec[1] . '}/us', $v, $m)) $v = $m[0];
                return $v;
        }
        return '';
    }

    // store only options that differ from defaults
    function chartUiStore($ui)
    {
        $ui = $this->sanitizeChartUi($ui);
        foreach ($ui as $k => $v) {
            if ($v === '' || $v === 0) unset($ui[$k]);
        }
        return $ui ? json_encode($ui) : '{}';
    }

    // chart options live in charts.UI_OPTIONS; charts.TYPE holds them in installs saved before that column
    function chartUiValue($chart)
    {
        if (!empty($chart['UI_OPTIONS'])) {
            return $chart['UI_OPTIONS'];
        }
        if (isset($chart['TYPE']) && substr(trim((string)$chart['TYPE']), 0, 1) == '{') {
            return $chart['TYPE'];
        }
        return '';
    }

    // the column is added by dbInstall on module install; files copied over an install need it here
    function ensureUiColumn()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        $fields = SQLGetFields('charts');
        if (is_array($fields)) {
            foreach ($fields as $field) {
                if ($field['Field'] == 'UI_OPTIONS') {
                    return;
                }
            }
        }
        SQLExec("ALTER TABLE charts ADD `UI_OPTIONS` text");
    }

    function parseChartUi($value)
    {
        $ui = json_decode((string)$value, true);
        return $this->sanitizeChartUi(is_array($ui) ? $ui : array());
    }

    // series level UI options, stored as "mjdui":{...} at the end of charts_data.SETTINGS
    function sanitizeSeriesUi($ui)
    {
        if (!is_array($ui)) {
            $ui = array();
        }
        $res = array();
        $res['color'] = $this->uiColor(isset($ui['color']) ? $ui['color'] : '');
        $res['width'] = isset($ui['width']) ? max(0, min(10, (int)$ui['width'])) : 0;
        $res['markers'] = $this->uiOption(isset($ui['markers']) ? $ui['markers'] : '', array('on', 'off'));
        $res['gradient'] = empty($ui['gradient']) ? 0 : 1;
        $res['decimals'] = (isset($ui['decimals']) && $ui['decimals'] !== '') ? max(0, min(6, (int)$ui['decimals'])) : '';
        $res['min'] = $this->uiNumber(isset($ui['min']) ? $ui['min'] : '');
        $res['max'] = $this->uiNumber(isset($ui['max']) ? $ui['max'] : '');
        $res['zones'] = array();
        if (isset($ui['zones']) && is_array($ui['zones'])) {
            foreach (array_slice($ui['zones'], 0, 5) as $zone) {
                if (!is_array($zone)) continue;
                $z = array(
                    'from' => $this->uiNumber(isset($zone['from']) ? $zone['from'] : ''),
                    'to' => $this->uiNumber(isset($zone['to']) ? $zone['to'] : ''),
                    'color' => $this->uiColor(isset($zone['color']) ? $zone['color'] : ''),
                );
                if ($z['color'] != '' && ($z['from'] !== '' || $z['to'] !== '')) {
                    $res['zones'][] = $z;
                }
            }
        }
        foreach ($this->seriesUiSchema() as $k => $spec) {
            $res[$k] = $this->uiBySpec(isset($ui[$k]) ? $ui[$k] : '', $spec);
        }
        // reference lines (a value) and background bands (from - to) on the axis of the series
        $res['lines'] = array();
        if (isset($ui['lines']) && is_array($ui['lines'])) {
            foreach (array_slice($ui['lines'], 0, 3) as $line) {
                if (!is_array($line)) continue;
                $l = array(
                    'value' => $this->uiNumber(isset($line['value']) ? $line['value'] : ''),
                    'color' => $this->uiColor(isset($line['color']) ? $line['color'] : ''),
                    'label' => $this->uiBySpec(isset($line['label']) ? $line['label'] : '', array('text', 40)),
                );
                if ($l['value'] !== '') $res['lines'][] = $l;
            }
        }
        $res['bands'] = array();
        if (isset($ui['bands']) && is_array($ui['bands'])) {
            foreach (array_slice($ui['bands'], 0, 3) as $band) {
                if (!is_array($band)) continue;
                $b = array(
                    'from' => $this->uiNumber(isset($band['from']) ? $band['from'] : ''),
                    'to' => $this->uiNumber(isset($band['to']) ? $band['to'] : ''),
                    'color' => $this->uiColor(isset($band['color']) ? $band['color'] : ''),
                    'label' => $this->uiBySpec(isset($band['label']) ? $band['label'] : '', array('text', 40)),
                );
                if ($b['from'] !== '' && $b['to'] !== '') $res['bands'][] = $b;
            }
        }
        return $res;
    }

    function splitSeriesSettings($settings)
    {
        $settings = (string)$settings;
        $ui = array();
        if (preg_match('/(^|,)\s*"mjdui"\s*:\s*(\{.*\})\s*$/s', $settings, $m)) {
            $decoded = json_decode($m[2], true);
            if (is_array($decoded)) {
                $ui = $decoded;
                $settings = rtrim(substr($settings, 0, strlen($settings) - strlen($m[0])));
            }
        }
        return array(trim($settings), $this->sanitizeSeriesUi($ui));
    }

    function joinSeriesSettings($raw, $ui)
    {
        $raw = trim((string)$raw);
        $ui = $this->sanitizeSeriesUi($ui);
        $empty = $this->sanitizeSeriesUi(array());
        if ($ui == $empty) {
            return $raw;
        }
        // only options that differ from defaults are kept (missing ones read as defaults)
        foreach ($ui as $k => $v) {
            if (array_key_exists($k, $empty) && $v === $empty[$k]) unset($ui[$k]);
        }
        $json = '"mjdui":' . json_encode($ui, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return $raw === '' ? $json : rtrim($raw, " \t\r\n,") . ",\n" . $json;
    }

    function uiJson($ui)
    {
        return json_encode($ui, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    function uiText($v)
    {
        return trim(str_replace(array('\\', "'", '"', '<', '>', "\r", "\n"), '', (string)$v));
    }

    function getThemes()
    {
        $themes = array();
        $path = ROOT . '3rdparty/highcharts/themes';
        $files = is_dir($path) ? scandir($path) : array();
        foreach ($files as $f) {
            if (!preg_match('/^(.+)\.js$/', $f, $m) || substr($m[1], -4) == '.src') {
                continue;
            }
            $themes[] = $m[1];
        }
        return $themes;
    }

    // unsaved values from the editor, used only to render the preview
    function applyPreview(&$chart, &$properties, $preview)
    {
        if (!is_array($preview)) {
            return;
        }
        if (isset($preview['c']) && is_array($preview['c'])) {
            $c = $preview['c'];
            if (isset($c['title'])) $chart['TITLE'] = $this->uiText($c['title']);
            if (isset($c['subtitle'])) $chart['SUBTITLE'] = $this->uiText($c['subtitle']);
            if (isset($c['theme']) && ($c['theme'] === '' || in_array($c['theme'], $this->getThemes(), true))) {
                $chart['THEME'] = $c['theme'];
            }
            if (isset($c['hd'])) $chart['HISTORY_DEPTH'] = max(0, (int)$c['hd']);
            if (isset($c['ht']) && in_array((int)$c['ht'], array(1, 60, 1440, 10080, 44640))) {
                $chart['HISTORY_TYPE'] = (int)$c['ht'];
            }
            if (isset($c['ui'])) $chart['UI_OPTIONS'] = $this->chartUiStore($c['ui']);
        }
        if (isset($preview['s']) && is_array($preview['s'])) {
            $types = $this->seriesTypes();
            foreach ($properties as $i => $prop) {
                if (!isset($preview['s'][$prop['ID']]) || !is_array($preview['s'][$prop['ID']])) continue;
                $s = $preview['s'][$prop['ID']];
                if (isset($s['title'])) $properties[$i]['TITLE'] = $this->uiText($s['title']);
                if (isset($s['unit'])) $properties[$i]['UNIT'] = $this->uiText($s['unit']);
                if (isset($s['type']) && in_array($s['type'], $types, true)) $properties[$i]['TYPE'] = $s['type'];
                if (isset($s['ui'])) {
                    list($raw, $old_ui) = $this->splitSeriesSettings($prop['SETTINGS']);
                    $properties[$i]['SETTINGS'] = $this->joinSeriesSettings($raw, $s['ui']);
                }
            }
        }
    }

    /**
     * FrontEnd
     *
     * Module frontend
     *
     * @access public
     */
    function usual(&$out)
    {

        $period = gr('period');
        $out['PERIOD'] = $period;

        $end = gr('end');
        $out['END'] = $end;
        $out['END_ENCODED'] = urlencode($end);

        $group = gr('group');
        $out['GROUP'] = $group;

        $group_type = gr('group_type');
        if (!$group_type) {
            $group_type = 'avg';
        }
        $out['GROUP_TYPE'] = $group_type;

        $id = gr('id');
        $out['ID'] = $id;


        if (!isset($this->id) && $id) {
            $this->id = $id;
        } elseif (isset($this->id)) {
            $id = $this->id;
        }

        if (gr('enable_fullscreen')) {
            $this->enable_fullscreen = 1;
        } else {
            $this->enable_fullscreen = 0;
        }
        $out['ENABLE_FULLSCREEN'] = (int)$this->enable_fullscreen;
        $out['UNIQ_ID'] = 'chart_' . rand(0, 99999);

        if ($id == 'config') {
            $chart = array();
            $chart['ID'] = 'config';
            $chart_data = array();
            if (gr('prop_id')) {
                $property = gr('prop_id');
            } elseif (gr('property')) {
                $property = gr('property');
            } else {
                $property = '';
            }
            if ($property != '') {
                $tmp = explode('.', $property);
                $chart_data['LINKED_OBJECT'] = $tmp[0];
                $chart_data['LINKED_PROPERTY'] = $tmp[1];
            }
            list($chart['HISTORY_DEPTH'], $chart['HISTORY_TYPE']) = $this->getDepthByType($period);
        } elseif ($id) {
            $chart = SQLSelectOne("SELECT * FROM charts WHERE ID='" . (int)$id . "'");
            if (!$chart['ID']) {
                $result['ERROR'] = 1;
                $result['ERROR_DATA'] = "Invalid chart id";
                echo json_encode($result);
                return;
            }
        }

        $preview = gr('preview') ? json_decode(gr('preview'), true) : null;
        $no_properties = array();
        $this->applyPreview($chart, $no_properties, $preview);
        if (gr('p_hd') !== '') {
            $this->applyPreview($chart, $no_properties, array('c' => array('hd' => gr('p_hd'), 'ht' => gr('p_ht'))));
        }

        $chart_ui = $this->parseChartUi(isset($chart) ? $this->chartUiValue($chart) : '');
        // the preview sends its unsaved options that change the data itself
        $p_ui = gr('p_ui') ? json_decode(gr('p_ui'), true) : null;
        if (is_array($p_ui)) {
            $schema = $this->chartUiSchema();
            foreach (array('hagg', 'wsec', 'wlim') as $k) {
                $chart_ui[$k] = $this->uiBySpec(isset($p_ui[$k]) ? $p_ui[$k] : '', $schema[$k]);
            }
        }
        if ($group == '' && $chart_ui['group'] != '') {
            $group = $chart_ui['group'];
            $out['GROUP'] = $group;
        }
        if (!gr('group_type') && $chart_ui['gtype'] != '') {
            $group_type = $chart_ui['gtype'];
            $out['GROUP_TYPE'] = $group_type;
        }
        if (!isset($this->height) && !gr('height') && $chart_ui['height']) {
            $this->height = $chart_ui['height'];
        }

        $history_depth = $chart['HISTORY_DEPTH'];
        $history_type = $chart['HISTORY_TYPE'];
        $real_depth = $history_depth * $history_type * 60;

        if (preg_match('/(\d+)\/(\d+)\/(\d+)/', $end, $m)) {
            $end_time = mktime(23, 59, 59, $m[2], $m[3], $m[1]);
        } else {
            $end_time = time();
        }
        $start_time = strtotime(date('Y-m-d H:00:00', $end_time)) - $real_depth;

        $tm1 = strtotime(date('Y-m-d H:i:s'));
        $tm2 = strtotime(gmdate('Y-m-d H:i:s'));
        $diff = $tm1 - $tm2;


        if ($this->ajax) {

            $result = array();

            /*** add by skysilver ***/
            $op = gr('op');
            if ($op == 'saveJSON') {
                $config = file_get_contents('php://input');
                if ($config = json_decode($config)) {
                    $chart = SQLSelectOne("SELECT * FROM charts WHERE ID='" . (int)$config->id . "'");
                    if ($chart['ID']) {
                        $chart['HIGHCHARTS_CONFIG'] = json_encode($config->config);
                        SQLUpdate('charts', $chart);
                    }
                }
                exit ('OK');
            }

            $prop_id = gr('prop_id');

            if (is_numeric($chart['ID'])) {
                global $multi_data;
                if ($multi_data) {
                    $chart_data = SQLSelect("SELECT * FROM charts_data WHERE CHART_ID='" . (int)$chart['ID'] . "'");
                    $total = count($chart_data);
                    $result['RESULT'] = 'OK';
                    $result['HISTORY'] = array();
                    for ($i = 0; $i < $total; $i++) {
                        $rec = array();
                        $value = getGlobal($chart_data[$i]['LINKED_OBJECT'] . '.' . $chart_data[$i]['LINKED_PROPERTY']);
                        $flt = $this->seriesFilters($chart_data[$i]);
                        if ($flt['on']) $value = $this->filterValue($this->historyNumber($value), $flt);
                        $rec['y'] = (float)$value;
                        $rec['name'] = $chart_data[$i]['TITLE'] . ' (' . $value . ' ' . $chart_data[$i]['UNIT'] . ')';
                        $rec['title'] = $chart_data[$i]['TITLE'];
                        $rec['unit'] = $chart_data[$i]['UNIT'];
                        $result['HISTORY'][] = $rec;
                    }
                    echo json_encode($result);
                    exit;
                } else {
                    $chart_data = SQLSelectOne("SELECT * FROM charts_data WHERE ID='" . (int)$prop_id . "' AND CHART_ID='" . (int)$chart['ID'] . "'");
                    // preview: input filters not saved yet
                    $p_flt = gr('p_flt') ? json_decode(gr('p_flt'), true) : null;
                    if (is_array($p_flt) && isset($chart_data['ID'])) {
                        $chart_data['FLT'] = $p_flt;
                    }
                    // preview: stacking follows the unsaved series type
                    if (gr('p_stack') !== '' && isset($chart_data['TYPE'])) {
                        if (gr('p_stack')) {
                            $chart_data['TYPE'] = 'area_stack';
                        } elseif ($chart_data['TYPE'] == 'area_stack') {
                            $chart_data['TYPE'] = 'area';
                        }
                    }
                }

            }

            if ($chart_data['LINKED_OBJECT']) {
                $obj = getObject($chart_data['LINKED_OBJECT']);
                if (is_object($obj)) {
                    $prop_id = $obj->getPropertyByName($chart_data['LINKED_PROPERTY'], $obj->class_id, $obj->id);
                    $pvalue = SQLSelectOne("SELECT * FROM pvalues WHERE PROPERTY_ID='" . $prop_id . "' AND OBJECT_ID='" . $obj->id . "'");
                    $history = array();
                    if ($pvalue['ID']) {

                        if (defined('SEPARATE_HISTORY_STORAGE') && SEPARATE_HISTORY_STORAGE == 1) {
                            $history_table = createHistoryTable($pvalue['ID']);
                        } else {
                            $history_table = 'phistory';
                        }

                        $kind = gr('kind');
                        if ($real_depth == 0) {
                            $curRaw = getGlobal($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY']);
                            if ($this->isChartValueValid($curRaw)) {
                                $history[] = array($this->filterValue($this->normalizeChartValue($curRaw), $this->seriesFilters($chart_data)));
                            }
                        } elseif (in_array($kind, array('range', 'delta', 'heat', 'states', 'wind', 'scatter'), true)) {
                            $pair = null;
                            if (gr('pair') !== '') {
                                $pair_data = $this->pairSeries($chart, gr('pair'));
                                if ($pair_data) {
                                    $pair = $this->historySource($pair_data['LINKED_OBJECT'], $pair_data['LINKED_PROPERTY']);
                                    if ($pair) $pair['DATA'] = $pair_data;
                                }
                            }
                            $history = $this->kindHistory($kind, $chart_data, $history_table, $pvalue['ID'], $pair, $start_time, $end_time, $group, $diff, $chart_ui);
                        } else {

                            $flt = $this->seriesFilters($chart_data);
                            if ($group != '') {
                                $history = array();
                                // min and max swap places when the filters turn values over
                                $agg_type = $group_type;
                                if ($flt['flip'] && $agg_type == 'max') {
                                    $agg_type = 'min';
                                } elseif ($flt['flip'] && $agg_type == 'min') {
                                    $agg_type = 'max';
                                }
                                $periods = $this->getPeriods($start_time, $end_time, $group);
                                $total = count($periods);
                                for ($i = 0; $i < $total; $i++) {
                                    $rec = array();
                                    $rec[0] = $periods[$i]['TITLE'];
                                    $start_period_tm = $periods[$i]['START'];
                                    $end_period_tm = $periods[$i]['END'];
                                    if ($agg_type == 'max') {
                                        $value = getHistoryMax($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY'], $start_period_tm, $end_period_tm);
                                    } elseif ($agg_type == 'min') {
                                        $value = getHistoryMin($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY'], $start_period_tm, $end_period_tm);
                                    } else {
                                        $value = getHistoryAvg($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY'], $start_period_tm, $end_period_tm);
                                    }
                                    $history[] = round($this->filterValue((float)str_replace(',', '.', $value), $flt), 2);
                                }
                            } else {

                                $data0 = SQLSelectOne("SELECT ID, VALUE, UNIX_TIMESTAMP(ADDED) as UNX, ADDED FROM $history_table WHERE VALUE_ID='" . $pvalue['ID'] . "' AND ADDED<=('" . date('Y-m-d H:i:s', $start_time) . "') ORDER BY ADDED DESC, ID DESC LIMIT 1");
                                if ($data0['ID'] && $this->isChartValueValid($data0['VALUE'])) {
                                    $dt = ((int)$start_time + $diff) * 1000;
                                    $val = $this->filterValue($this->normalizeChartValue($data0['VALUE']), $flt);
                                    $history[] = array($dt, $val);
                                }

                                if (isset($chart_data['TYPE']) && $chart_data['TYPE'] == 'area_stack') {
                                    $pre_data = SQLSelect("SELECT ID, VALUE, UNIX_TIMESTAMP(ADDED) as UNX, ADDED FROM $history_table WHERE VALUE_ID='" . $pvalue['ID'] . "' AND ADDED>=('" . date('Y-m-d H:i:s', $start_time) . "') AND ADDED<=('" . date('Y-m-d H:i:s', $end_time) . "') ORDER BY ADDED, ID");
                                    // the interval follows the length of the period (at most 150 of them),
                                    // not its unit: a one-day period counted in days gave a single average
                                    $range = 604800;
                                    foreach (array(300, 900, 1800, 3600, 10800, 21600, 43200, 86400, 604800) as $candidate) {
                                        if (($end_time - $start_time) / $candidate <= 150) {
                                            $range = $candidate;
                                            break;
                                        }
                                    }

                                    // buckets start after the data0 point to keep the series sorted,
                                    // aligned to local time like the other chart times
                                    $start_time = (floor(($start_time + $diff) / $range) + 1) * $range - $diff;
                                    $current_time = $start_time;
                                    $avg_array = array();
                                    $data = array();
                                    $total = count($pre_data);
                                    // empty buckets keep the last known value
                                    $avg = (isset($data0['ID']) && $data0['ID'] && $this->isChartValueValid($data0['VALUE'])) ? $this->filterValue($this->normalizeChartValue($data0['VALUE']), $flt) : 0;
                                    for ($i = 0; $i <= $total; $i++) {
                                        // one extra pass flushes buckets up to the end of the period
                                        $data_time = ($i < $total) ? $pre_data[$i]['UNX'] : max($end_time, $current_time) + $range;
                                        while ($data_time >= $current_time + $range) {
                                            if (count($avg_array) > 0) {
                                                $avg = round(array_sum($avg_array) / count($avg_array), 2);
                                            }
                                            if ($current_time <= $end_time) {
                                                $data[] = array('UNX' => $current_time, 'VALUE' => $avg);
                                            }
                                            $current_time += $range;
                                            $avg_array = array();
                                        }
                                        if ($i < $total && $this->isChartValueValid($pre_data[$i]['VALUE'])) {
                                            $avg_array[] = $this->filterValue($this->normalizeChartValue($pre_data[$i]['VALUE']), $flt);
                                        }
                                    }

                                } else {
                                    $data = SQLSelect("SELECT ID, VALUE, UNIX_TIMESTAMP(ADDED) as UNX, ADDED FROM $history_table WHERE VALUE_ID='" . $pvalue['ID'] . "' AND ADDED>=('" . date('Y-m-d H:i:s', $start_time) . "') AND ADDED<=('" . date('Y-m-d H:i:s', $end_time) . "') ORDER BY ADDED, ID");
                                }

                                $total = count($data);
                                $only_boolean = true;
                                for ($i = 0; $i < $total; $i++) {
                                    if (!$this->isChartValueValid($data[$i]['VALUE'])) {
                                        continue;
                                    }
                                    $dt = ((int)$data[$i]['UNX'] + $diff) * 1000;
                                    $val = $this->normalizeChartValue($data[$i]['VALUE']);
                                    if ($val != 0 && $val != 1) {
                                        $only_boolean = false;
                                    }
                                    // stacked areas are already filtered when averaged
                                    $history[] = array($dt, (isset($chart_data['TYPE']) && $chart_data['TYPE'] == 'area_stack') ? $val : $this->filterValue($val, $flt));
                                }

                                if ((!isset($_GET['type']) || $_GET['type'] != 'column') && !$end) {
                                    $curRaw = getGlobal($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY']);
                                    if ($this->isChartValueValid($curRaw)) {
                                        $dt = (time() + $diff) * 1000;
                                        $history[] = array($dt, $this->filterValue($this->normalizeChartValue($curRaw), $flt));
                                    }
                                }

                                // Normalise points: strictly increasing timestamps, latest point wins on duplicates.
                                $clean_history = array();
                                $total = count($history);
                                for ($i = 0; $i < $total; $i++) {
                                    $pt = $history[$i];
                                    if (!is_array($pt) || count($pt) < 2) {
                                        continue;
                                    }
                                    $cnt = count($clean_history);
                                    if ($cnt > 0 && $pt[0] <= $clean_history[$cnt - 1][0]) {
                                        if ($pt[0] == $clean_history[$cnt - 1][0]) {
                                            $clean_history[$cnt - 1][1] = $pt[1];
                                        }
                                        continue;
                                    }
                                    $clean_history[] = $pt;
                                }
                                $history = $clean_history;
                                unset($clean_history);

                                if (count($history) == 1) {
                                    $point = $history[0];
                                    $history = array(array($point[0] - 60 * 1000, $point[1]), $point);
                                } elseif (count($history) > 1 && $only_boolean) {
                                    $new_history = array();
                                    $total = count($history);
                                    for ($i = 0; $i < $total; $i++) {
                                        $new_history[] = $history[$i];
                                        if (isset($history[$i + 1])) {
                                            $next = $history[$i + 1];
                                            if ($next[0] > $history[$i][0] && $next[1] != $history[$i][1]) {
                                                $step = $next;
                                                $step[0] = $next[0] - 1;
                                                $step[1] = $history[$i][1];
                                                if ($step[0] > $history[$i][0]) {
                                                    $new_history[] = $step;
                                                }
                                            }
                                        }
                                    }
                                    $history = $new_history;
                                    unset($new_history);
                                }

                            }


                        }


                    }
                }
                $result['HISTORY'] = $history;
            }


            $result['RESULT'] = 'OK';
            echo json_encode($result);
            exit;
        }


        if ($this->id) {

            if (gr('from_list')) {
                $out['FROM_LIST'] = 1;
            }

            if ($this->id == 'config') {
                $prop = array();
                if ($_GET['chart_type'] != '') {
                    $prop['TYPE'] = $_GET['chart_type'];
                } else {
                    $prop['TYPE'] = 'spline_min';
                }
                global $property;
                global $properties;
                if (!is_array($properties)) {
                    $properties = array($property);
                }
                if (count($properties) > 1) {
                    $out['MULTIPLE_CHARTS'] = 1;
                }
                $res_properties = array();
                $legend = gr('legend');
                $i = 0;
                foreach ($properties as $property) {
                    $tmp = explode('.', $property);
                    $prop['ID'] = $property . '.' . $period;
                    if (is_array($legend)) {
                        $prop['TITLE'] = $legend[$i] ? htmlspecialchars($legend[$i]) : $property;
                    } else {
                        $prop['TITLE'] = $legend ? htmlspecialchars($legend) : $property;
                    }
                    $prop['LINKED_OBJECT'] = $tmp[0];
                    $prop['LINKED_PROPERTY'] = $tmp[1];
                    $res_properties[] = $prop;
                    $i++;
                }
                $properties = $res_properties;
            } else {
                $properties = SQLSelect("SELECT * FROM charts_data WHERE CHART_ID='" . $chart['ID'] . "' ORDER BY PRIORITY DESC, ID");
                $this->applyPreview($chart, $properties, $preview);
            }

            foreach ($properties as $i => $prop) {
                list($raw, $series_ui) = $this->splitSeriesSettings(isset($prop['SETTINGS']) ? $prop['SETTINGS'] : '');
                $properties[$i]['SETTINGS'] = $raw;
                $properties[$i]['UI'] = $this->uiJson($this->seriesUiForType($series_ui, isset($prop['TYPE']) ? $prop['TYPE'] : ''));
                $properties[$i]['AXIS_OWN'] = !empty($series_ui['aown']) ? 1 : 0;
                if (is_array($preview)) {
                    $properties[$i]['P_STACK'] = (isset($prop['TYPE']) && $prop['TYPE'] == 'area_stack') ? '1' : '0';
                    // the data request of the preview carries the unsaved input filters
                    $properties[$i]['P_FLT'] = rawurlencode(json_encode(array('finv' => $series_ui['finv'], 'fmul' => $series_ui['fmul'], 'fadd' => $series_ui['fadd'], 'fabs' => $series_ui['fabs'])));
                }
            }
            $chart['CHART_UI'] = $this->uiJson($chart_ui);
            $chart['UI_EXPORT'] = $chart_ui['export'];
            if (is_array($preview)) {
                $out['PREVIEW_QS'] = '&p_hd=' . (int)$chart['HISTORY_DEPTH'] . '&p_ht=' . (int)$chart['HISTORY_TYPE'] .
                    '&p_ui=' . rawurlencode(json_encode(array('hagg' => $chart_ui['hagg'], 'wsec' => $chart_ui['wsec'], 'wlim' => $chart_ui['wlim'])));
            }
            if (gr('edit_save') && !is_array($preview)) {
                $out['SAVE_CONFIG'] = 1;
            }

            if ($group != '') {
                $periods = $this->getPeriods($start_time, $end_time, $group);
                $total = count($periods);
                for ($i = 0; $i < $total; $i++) {
                    $out['GROUP_CATEGORIES'] .= "'" . $periods[$i]['TITLE'] . "',";
                }
            }


            if (isset($this->width)) {
                $chart['WIDTH'] = $this->width;
            } else {
                $chart['WIDTH'] = '100%';
            }

            if (gr('height')) {
                $this->height = gr('height');
            }

            if (isset($this->height)) {
                $chart['HEIGHT'] = $this->height;
            } else {
                $chart['HEIGHT'] = '100%';
            }

            if (!preg_match('/px$/', $chart['WIDTH']) && !preg_match('/\%$/', $chart['WIDTH'])) {
                $chart['HEIGHT'] .= 'px';
            }

            if (!preg_match('/px$/', $chart['HEIGHT']) && !preg_match('/\%$/', $chart['HEIGHT'])) {
                $chart['HEIGHT'] .= 'px';
            }

            if (isset($this->interval)) {
                $chart['INTERVAL'] = (int)$this->interval;
                if (!$chart['INTERVAL']) {
                    $chart['INTERVAL'] = 15 * 60;
                }
            } elseif (!empty($chart_ui['refresh'])) {
                // the update interval of the chart; the "interval" parameter of the widget stays first
                $chart['INTERVAL'] = (int)$chart_ui['refresh'];
            } else {
                if ($chart['HISTORY_DEPTH'] > 0) {
                    $chart['INTERVAL'] = 15 * 60;
                } else {
                    $chart['INTERVAL'] = 2;
                }
            }

            $total = count($properties);
            $chart['FIRST_TYPE'] =isset($properties[0]['TYPE']) ? $properties[0]['TYPE'] : '';
            $chart['FIRST_UNIT'] = isset($properties[0]['UNIT']) ? $properties[0]['UNIT'] : '';
            if ($chart['FIRST_TYPE'] == 'area_stack') {
                $chart['FIRST_TYPE'] = 'area';
            }
            if ($chart['FIRST_TYPE'] == 'spline_min') {
                $chart['FIRST_TYPE'] = 'spline';
            }
            if ($chart['FIRST_TYPE'] == 'step') {
                $chart['FIRST_TYPE'] = 'line';
            }
            if ($chart['FIRST_TYPE'] == 'delta') {
                $chart['FIRST_TYPE'] = 'column';
            }
            // heatmap, xrange, windrose and scatter shape the whole chart, chosen by the first series
            $chart['SPECIAL'] = '';
            if ($chart['HISTORY_DEPTH'] > 0 && in_array($chart['FIRST_TYPE'], array('heatmap', 'xrange', 'windrose', 'xy'), true)) {
                $chart['SPECIAL'] = $chart['FIRST_TYPE'];
            }
            if ($chart['SPECIAL'] == 'xrange') {
                // keep a row for every series, even one without data in the period
                $chart['STATES_MAX'] = count($properties) - 1;
            }
            if ($chart['SPECIAL'] == 'heatmap') {
                // the x axis covers the whole period, one column per local day
                $first_day = floor(($this->sessionTime($start_time, $diff) + $diff) / 86400);
                $last_day = floor(($this->sessionTime(min($end_time, time()), $diff) + $diff) / 86400);
                $chart['HEAT_MIN'] = $first_day * 86400 * 1000;
                $chart['HEAT_MAX'] = ($last_day + 1) * 86400 * 1000;
                // values fit inside the cells while there are only a few days
                $chart['HEAT_LABELS'] = ($last_day - $first_day < 7) ? 1 : 0;
            }

            $prop_name = $properties[0]['LINKED_PROPERTY'];
            $unit = isset($properties[0]['UNIT']) ? $properties[0]['UNIT'] : '';
            $chart['FIRST_UNIT'] = $unit;
            // state bars after a line get rows of their own under the lines (not in grouped charts)
            $chart['STATES_MIX'] = (isset($out['GROUP']) && $out['GROUP'] != '') ? 0 : 1;
            $chart['STATE_ROWS'] = 0;

            for ($i = 0; $i < $total; $i++) {
                $properties[$i]['NUM'] = $i;
                if (isset($properties[$i]['UNIT']) && ($properties[$i]['UNIT'] != $unit || $unit == '')) {
                    $prop_name = $properties[$i]['LINKED_PROPERTY'];
                    $unit = $properties[$i]['UNIT'];
                    $chart['MULTIPLE_AXIS'] = 1;
                }

                if ($properties[$i]['TYPE'] == 'area_stack') {
                    $properties[$i]['TYPE'] = 'area';
                    $chart['STACK'] = 1;
                }

                if ($properties[$i]['TYPE'] == 'spline_min') {
                    $properties[$i]['TYPE'] = 'spline';
                    $properties[$i]['NO_MARKERS'] = 1;
                }
                $this->seriesLayout($chart, $properties, $i);
            }
            $properties[count($properties) - 1]['LAST'] = 1;
            // series of one unit share an axis; an empty unit or "own axis" keeps one of its own
            $axis_of_unit = array();
            $axes = 0;
            $states_axis = -1;
            for ($i = 0; $i < $total; $i++) {
                $properties[$i]['STATES_AXIS'] = 0;
                $properties[$i]['PANE_H'] = '';
                if ($chart['SPECIAL'] == '' && $properties[$i]['KIND'] == 'states') {
                    // all state rows are categories of one axis, the first of them holds it
                    if ($states_axis < 0) {
                        $states_axis = $i;
                        $properties[$i]['STATES_AXIS'] = 1;
                    }
                    $properties[$i]['AXIS'] = $states_axis;
                    $properties[$i]['AXIS_HIDDEN'] = ($states_axis == $i) ? 0 : 1;
                    $properties[$i]['AXIS_SHARED'] = 0;
                    continue;
                }
                $u = isset($properties[$i]['UNIT']) ? (string)$properties[$i]['UNIT'] : '';
                if (!empty($properties[$i]['AXIS_OWN']) && $total > 1) $chart['MULTIPLE_AXIS'] = 1;
                if ($u !== '' && empty($properties[$i]['AXIS_OWN']) && isset($axis_of_unit[$u])) {
                    $properties[$i]['AXIS'] = $axis_of_unit[$u];
                    $properties[$i]['AXIS_HIDDEN'] = 1;
                    // a shared axis is not named after one of its series and has no series colour
                    $properties[$axis_of_unit[$u]]['AXIS_SHARED'] = 1;
                } else {
                    $properties[$i]['AXIS'] = $i;
                    $properties[$i]['AXIS_HIDDEN'] = 0;
                    $properties[$i]['AXIS_SHARED'] = 0;
                    if ($u !== '' && empty($properties[$i]['AXIS_OWN'])) $axis_of_unit[$u] = $i;
                    $axes++;
                }
            }
            if ($states_axis >= 0 && $chart['SPECIAL'] == '') {
                // the rows of state bars are not counted: several axes only for lines of different units
                $chart['MULTIPLE_AXIS'] = ($axes > 1) ? 1 : 0;
            }
            if ($chart['SPECIAL'] != '') {
                // these charts are not split into group categories
                $out['GROUP'] = '';
                $out['GROUP_CATEGORIES'] = '';
                $chart['MULTIPLE_AXIS'] = 0;
            }
            foreach ($properties as $prop) {
                if ($prop['KIND'] == 'heat') $chart['NEED_HEATMAP'] = 1;
                if ($prop['KIND'] == 'states') $chart['NEED_XRANGE'] = 1;
            }

            // period buttons over a history chart: the plain kind only (groups and whole-chart types have their own axis)
            if (!empty($chart_ui['pbtn']) && $chart['HISTORY_DEPTH'] > 0 && $chart['SPECIAL'] == '' && (!isset($out['GROUP']) || $out['GROUP'] == '')) {
                $chart['PBTN'] = 1;
                $chart['PBTN_LIST'] = $this->periodButtons($chart['HISTORY_DEPTH'], $chart['HISTORY_TYPE']);
            }
            if ($axes == 2 && !empty($chart['MULTIPLE_AXIS'])) {
                for ($i = $total - 1; $i > 0; $i--) {
                    if (empty($properties[$i]['AXIS_HIDDEN'])) {
                        $properties[$i]['OPPOSITE'] = 1;
                        break;
                    }
                }
            }
            if ($states_axis >= 0) {
                // lines on top, state rows in the lower part of the plot
                $rows = $chart['STATE_ROWS'];
                $states_h = min(50, 8 + 8 * $rows);
                $lines_h = 96 - $states_h;
                $names = array();
                for ($i = 0; $i < $total; $i++) {
                    if ($properties[$i]['KIND'] == 'states' && $chart['SPECIAL'] == '') {
                        $names[] = $properties[$i]['TITLE'];
                    } else {
                        $properties[$i]['PANE_H'] = (string)$lines_h;
                    }
                }
                $properties[$states_axis]['STATES_NAMES'] = $names;
                $properties[$states_axis]['STATES_TOP'] = (string)($lines_h + 4);
                $properties[$states_axis]['STATES_H'] = (string)$states_h;
                $properties[$states_axis]['STATES_LAST'] = (string)($rows - 1);
            }
            for ($i = 0; $i < $total; $i++) {
                // the axis of a series is set when there are several axes or the series is a state row
                $properties[$i]['YAXIS'] = (!empty($chart['MULTIPLE_AXIS']) || $properties[$i]['STATES_AXIS'] || ($properties[$i]['KIND'] == 'states' && $chart['SPECIAL'] == '')) ? (string)$properties[$i]['AXIS'] : '';
            }
            if (isset($out['GROUP'])) $chart['GROUP'] = $out['GROUP'];
            if (isset($out['GROUP_CATEGORIES'])) $chart['GROUP_CATEGORIES'] = $out['GROUP_CATEGORIES'];

            outHash($chart, $out);

            if (isset($out['MULTIPLE_CHARTS']) && $out['MULTIPLE_CHARTS']) {
                $total = count($properties);
                $charts = array();
                for ($i = 0; $i < $total; $i++) {
                    $new_chart = $chart;
                    if ($new_chart['HEIGHT'] == '100%') {
                        $new_chart['HEIGHT'] = (round(100 / $total) - 5) . '%';
                    }
                    $properties[$i]['NUM'] = 0;
                    $properties[$i]['LAST'] = 1;
                    if ($properties[$i]['SIDX'] !== '') {
                        $properties[$i]['SIDX'] = '0';
                    }
                    $properties[$i]['OPPOSITE'] = 0;
                    $properties[$i]['AXIS'] = 0;
                    $properties[$i]['AXIS_HIDDEN'] = 0;
                    $properties[$i]['YAXIS'] = '';
                    $properties[$i]['PANE_H'] = '';
                    if (!empty($properties[$i]['STATES_AXIS']) || ($properties[$i]['KIND'] == 'states' && $chart['SPECIAL'] == '')) {
                        $properties[$i]['TYPE'] = 'spline';
                        $properties[$i]['KIND'] = '';
                        $properties[$i]['ROW'] = '';
                        $properties[$i]['STATES_AXIS'] = 0;
                    }
                    $new_chart['PROPERTIES'] = array($properties[$i]);
                    $new_chart['UNIQ_ID'] = 'chart_' . rand(0, 99999);
                    //$new_chart['HEIGHT']='200px';
                    unset($new_chart['MULTIPLE_AXIS']);
                    $charts[] = $new_chart;
                }
            } else {
                $chart['PROPERTIES'] = $properties;
                $chart['UNIQ_ID'] = 'chart_' . rand(0, 99999);
                $charts = array($chart);
            }

            $out['CHARTS'] = $this->escapeForTemplates($charts);

        } else {
            $charts = SQLSelect("SELECT * FROM charts ORDER BY TITLE");
            foreach ($charts as $k => $c) {
                $charts[$k]['TITLE_HTML'] = htmlspecialchars($c['TITLE'], ENT_QUOTES, 'UTF-8');
                $charts[$k]['SUBTITLE_HTML'] = htmlspecialchars((string)$c['SUBTITLE'], ENT_QUOTES, 'UTF-8');
            }
            $out['CHARTS'] = $charts;
        }

    }

    // text placed inside a quoted JavaScript string in a template: quotes, backslashes, line breaks,
    // "<", ">" and "&" are escaped, so a title or unit like O'Brien or </script> cannot break the page
    function jsText($text)
    {
        $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE;
        $json = json_encode((string)$text, $flags);
        if ($json === false) {
            // invalid UTF-8: keep the valid part
            $json = json_encode((string)@iconv('UTF-8', 'UTF-8//IGNORE', (string)$text), $flags);
        }
        if ($json === false) return '';
        // json_encode leaves U+2028 and U+2029 as they are with JSON_UNESCAPED_UNICODE: old JS engines end a line there
        return str_replace(array("\xe2\x80\xa8", "\xe2\x80\xa9"), array('\\u2028', '\\u2029'), substr($json, 1, -1));
    }

    // copies of titles, units and ids escaped for the places where the templates put them
    function escapeForTemplates($charts)
    {
        foreach ($charts as $k => $chart) {
            foreach (array('TITLE', 'SUBTITLE', 'SCATTER_X_TITLE', 'SCATTER_X_UNIT', 'SCATTER_Y_TITLE', 'SCATTER_Y_UNIT') as $key) {
                $charts[$k][$key . '_JS'] = $this->jsText(isset($chart[$key]) ? $chart[$key] : '');
            }
            if (!isset($chart['PROPERTIES']) || !is_array($chart['PROPERTIES'])) continue;
            foreach ($chart['PROPERTIES'] as $i => $prop) {
                $charts[$k]['PROPERTIES'][$i]['TITLE_JS'] = $this->jsText(isset($prop['TITLE']) ? $prop['TITLE'] : '');
                $charts[$k]['PROPERTIES'][$i]['UNIT_JS'] = $this->jsText(isset($prop['UNIT']) ? $prop['UNIT'] : '');
                // ids of the id=config mode come from the address: they go into a URL inside a JS string
                $charts[$k]['PROPERTIES'][$i]['ID_URL'] = rawurlencode(isset($prop['ID']) ? $prop['ID'] : '');
                $charts[$k]['PROPERTIES'][$i]['PAIR_URL'] = rawurlencode(isset($prop['PAIR']) ? $prop['PAIR'] : '');
                // y of the state bars: the row under the lines, or the series index on a chart of bars
                $charts[$k]['PROPERTIES'][$i]['YROW'] = (isset($prop['ROW']) && $prop['ROW'] !== '') ? $prop['ROW'] : (isset($prop['SIDX']) ? $prop['SIDX'] : '');
                if (isset($prop['STATES_NAMES']) && is_array($prop['STATES_NAMES'])) {
                    $names = array();
                    foreach ($prop['STATES_NAMES'] as $name) $names[] = "'" . $this->jsText($name) . "'";
                    $charts[$k]['PROPERTIES'][$i]['STATES_CATS'] = implode(', ', $names);
                }
            }
        }
        return $charts;
    }

    // every series type the editor offers
    function seriesTypes()
    {
        return array('spline', 'spline_min', 'line', 'step', 'column', 'delta', 'area', 'area_stack', 'arearange', 'columnrange',
            'heatmap', 'xrange', 'windrose', 'scatter', 'xy', 'gauge', 'solidgauge', 'pie', 'bar');
    }

    // how one series is drawn and which data it asks for
    function seriesLayout(&$chart, &$properties, $i)
    {
        $prop = &$properties[$i];
        $prop['KIND'] = '';
        // row of a state bar placed after a line
        $prop['ROW'] = '';
        // series index as text: the template compares it with ""
        $prop['SIDX'] = (string)$i;
        $prop['PAIR'] = '';
        $prop['STEP'] = '';
        $special = isset($chart['SPECIAL']) ? $chart['SPECIAL'] : '';
        if ($special == 'heatmap' || $special == 'windrose') {
            // only the first series is drawn; windrose takes speed from the second one
            $prop['SIDX'] = ($i == 0) ? '0' : '';
            $prop['KIND'] = ($special == 'heatmap') ? 'heat' : 'wind';
            if ($special == 'windrose' && $i == 0 && isset($properties[1]['ID'])) {
                $prop['PAIR'] = $properties[1]['ID'];
            }
            return;
        }
        if ($special == 'xrange') {
            $prop['KIND'] = 'states';
            return;
        }
        if ($special == 'xy') {
            // the first series gives X values for all others
            if ($i == 0) {
                $prop['SIDX'] = '';
                $chart['SCATTER_X_TITLE'] = $prop['TITLE'];
                $chart['SCATTER_X_UNIT'] = isset($prop['UNIT']) ? $prop['UNIT'] : '';
            } else {
                $prop['SIDX'] = (string)($i - 1);
                $prop['KIND'] = 'scatter';
                $prop['PAIR'] = $properties[0]['ID'];
                if ($i == 1) {
                    $chart['SCATTER_Y_TITLE'] = $prop['TITLE'];
                    $chart['SCATTER_Y_UNIT'] = isset($prop['UNIT']) ? $prop['UNIT'] : '';
                }
            }
            return;
        }
        if ($prop['TYPE'] == 'step') {
            $prop['TYPE'] = 'line';
            $prop['STEP'] = 1;
        } elseif ($prop['TYPE'] == 'delta') {
            $prop['TYPE'] = 'column';
            $prop['KIND'] = 'delta';
        } elseif ($prop['TYPE'] == 'arearange' || $prop['TYPE'] == 'columnrange') {
            $prop['KIND'] = 'range';
        } elseif ($prop['TYPE'] == 'xrange' && !empty($chart['STATES_MIX']) && $chart['HISTORY_DEPTH'] > 0) {
            // state bars after a line keep their type: a row under the lines
            $prop['KIND'] = 'states';
            $row = isset($chart['STATE_ROWS']) ? (int)$chart['STATE_ROWS'] : 0;
            $prop['ROW'] = (string)$row;
            $chart['STATE_ROWS'] = $row + 1;
        } elseif (in_array($prop['TYPE'], array('heatmap', 'xrange', 'windrose', 'xy'), true)) {
            // whole-chart types placed after the first series are drawn as a plain line
            $prop['TYPE'] = 'spline';
        }
    }

    // a second series used by windrose (speed) and scatter (X values)
    function pairSeries($chart, $pair)
    {
        if (isset($chart['ID']) && is_numeric($chart['ID'])) {
            $rec = SQLSelectOne("SELECT * FROM charts_data WHERE ID='" . (int)$pair . "' AND CHART_ID='" . (int)$chart['ID'] . "'");
            return isset($rec['ID']) ? $rec : null;
        }
        $tmp = explode('.', $pair);
        if (count($tmp) < 2) return null;
        return array('TITLE' => $tmp[0] . '.' . $tmp[1], 'UNIT' => '', 'LINKED_OBJECT' => $tmp[0], 'LINKED_PROPERTY' => $tmp[1]);
    }

    // history table and value id of an object property
    function historySource($object, $property)
    {
        $obj = getObject($object);
        if (!is_object($obj)) return null;
        $prop_id = $obj->getPropertyByName($property, $obj->class_id, $obj->id);
        $pvalue = SQLSelectOne("SELECT ID FROM pvalues WHERE PROPERTY_ID='" . $prop_id . "' AND OBJECT_ID='" . $obj->id . "'");
        if (!isset($pvalue['ID']) || !$pvalue['ID']) return null;
        if (defined('SEPARATE_HISTORY_STORAGE') && SEPARATE_HISTORY_STORAGE == 1) {
            $table = createHistoryTable($pvalue['ID']);
        } else {
            $table = 'phistory';
        }
        return array('TABLE' => $table, 'VALUE_ID' => $pvalue['ID']);
    }

    function historyNumber($value)
    {
        return (float)preg_replace('/[^\d\.\-]/', '', str_replace(',', '.', (string)$value));
    }

    // input filters of a series (options finv, fmul, fadd, fabs); the preview passes its unsaved ones in FLT
    function seriesFilters($data)
    {
        if (isset($data['FLT']) && is_array($data['FLT'])) {
            $ui = $this->sanitizeSeriesUi($data['FLT']);
        } else {
            list(, $ui) = $this->splitSeriesSettings(isset($data['SETTINGS']) ? $data['SETTINGS'] : '');
        }
        $ui = $this->seriesUiForType($ui, isset($data['TYPE']) ? $data['TYPE'] : '');
        $f = array(
            'inv' => !empty($ui['finv']),
            'mul' => (isset($ui['fmul']) && $ui['fmul'] !== '' && is_numeric($ui['fmul'])) ? (float)$ui['fmul'] : 1.0,
            'add' => (isset($ui['fadd']) && $ui['fadd'] !== '' && is_numeric($ui['fadd'])) ? (float)$ui['fadd'] : 0.0,
            'abs' => !empty($ui['fabs']),
        );
        $f['on'] = $f['inv'] || $f['mul'] != 1 || $f['add'] != 0 || $f['abs'];
        // a negative factor turns the lowest value into the highest one
        $f['flip'] = !$f['abs'] && (($f['mul'] < 0) xor $f['inv']);
        return $f;
    }

    // a counter is read as it is: its differences get the sign and the factor; an offset cancels out in them
    function deltaFilters($data)
    {
        $f = $this->seriesFilters($data);
        $f['add'] = 0.0;
        $f['on'] = $f['inv'] || $f['mul'] != 1 || $f['abs'];
        return $f;
    }

    function filterValue($v, $f)
    {
        if (!$f['on'] || $v === null) return $v;
        $v = (float)$v;
        if ($f['inv']) $v = -$v;
        $v = $v * $f['mul'] + $f['add'];
        if ($f['abs']) $v = abs($v);
        // no float noise such as 0.021300000000000003 in the data
        return round($v, 10);
    }

    function filterPoints($points, $data)
    {
        $f = $this->seriesFilters($data);
        if (!$f['on']) return $points;
        foreach ($points as $k => $p) {
            $points[$k][1] = $this->filterValue($p[1], $f);
        }
        return $points;
    }

    // value changes in the period; the value in effect at the start is placed at the start.
    // Bounds use FROM_UNIXTIME so they share the session clock with UNIX_TIMESTAMP(ADDED).
    function loadPoints($table, $value_id, $start_time, $end_time)
    {
        $points = array();
        $rec = SQLSelectOne("SELECT VALUE, UNIX_TIMESTAMP(ADDED) AS UNX FROM $table WHERE VALUE_ID='" . (int)$value_id . "' AND ADDED<=FROM_UNIXTIME(" . (int)$start_time . ") ORDER BY ADDED DESC LIMIT 1");
        if (isset($rec['UNX'])) {
            $points[] = array((int)$start_time, $this->historyNumber($rec['VALUE']));
        }
        $rows = SQLSelect("SELECT VALUE, UNIX_TIMESTAMP(ADDED) AS UNX FROM $table WHERE VALUE_ID='" . (int)$value_id . "' AND ADDED>FROM_UNIXTIME(" . (int)$start_time . ") AND ADDED<=FROM_UNIXTIME(" . (int)$end_time . ") ORDER BY ADDED");
        foreach ($rows as $row) {
            $points[] = array((int)$row['UNX'], $this->historyNumber($row['VALUE']));
        }
        return $points;
    }

    // equal intervals aligned to local time, the smallest size giving at most $limit of them
    function bucketIntervals($start_time, $end_time, $diff, $sizes, $limit)
    {
        $span = max(1, $end_time - $start_time);
        $size = end($sizes);
        foreach ($sizes as $candidate) {
            if ($span / $candidate <= $limit) {
                $size = $candidate;
                break;
            }
        }
        // weeks start on Monday (the epoch was a Thursday)
        $shift = ($size == 604800) ? 3 * 86400 : 0;
        $t = floor(($start_time + $diff - $shift) / $size) * $size + $shift - $diff;
        $intervals = array();
        while ($t < $end_time) {
            $intervals[] = array($t, $t + $size);
            $t += $size;
        }
        return $intervals;
    }

    // min and max, or consumption of a growing counter, per interval
    function bucketValues($points, $intervals, $mode)
    {
        $n = count($points);
        $j = 0;
        $carry = null;
        $out = array();
        foreach ($intervals as $iv) {
            // for consumption a change exactly on the border is counted in the interval it opens
            while ($j < $n && ($points[$j][0] < $iv[0] || ($mode == 'range' && $points[$j][0] == $iv[0]))) {
                $carry = $points[$j][1];
                $j++;
            }
            if ($mode == 'range') {
                $vals = ($carry === null) ? array() : array($carry);
                while ($j < $n && $points[$j][0] < $iv[1]) {
                    $vals[] = $points[$j][1];
                    $carry = $points[$j][1];
                    $j++;
                }
                $out[] = $vals ? array(round(min($vals), 4), round(max($vals), 4)) : null;
            } else {
                $prev = $carry;
                $sum = 0;
                while ($j < $n && $points[$j][0] < $iv[1]) {
                    $v = $points[$j][1];
                    if ($prev !== null) {
                        $d = $v - $prev;
                        if ($d < 0 && $v < $prev / 2) {
                            // the counter was reset
                            $d = $v;
                        }
                        $sum += $d;
                    }
                    $prev = $v;
                    $carry = $v;
                    $j++;
                }
                $out[] = ($prev === null) ? null : round($sum, 4);
            }
        }
        return $out;
    }

    // value of a step function at each of the given sorted times
    function valuesAt($points, $times)
    {
        $n = count($points);
        $j = 0;
        $cur = null;
        $out = array();
        foreach ($times as $t) {
            while ($j < $n && $points[$j][0] <= $t) {
                $cur = $points[$j][1];
                $j++;
            }
            $out[] = $cur;
        }
        return $out;
    }

    // UNIX_TIMESTAMP(ADDED) uses the session time zone, a fixed offset ($diff) set by the core,
    // while ADDED holds local time. A real moment is moved to that clock through its local time.
    function sessionTime($t, $diff)
    {
        return $t + (int)date('Z', $t) - $diff;
    }

    // the current property value closes the history, as for plain lines: it may not be in the history yet
    function withCurrent($points, $data, $end_time, $live)
    {
        if (!$live || !isset($data['LINKED_OBJECT']) || $data['LINKED_OBJECT'] == '' || $data['LINKED_PROPERTY'] == '') {
            return $points;
        }
        $value = getGlobal($data['LINKED_OBJECT'] . '.' . $data['LINKED_PROPERTY']);
        if ($value === '' || $value === null) {
            return $points;
        }
        $n = count($points);
        if ($n && $points[$n - 1][0] >= $end_time) {
            $points[$n - 1][1] = $this->historyNumber($value);
        } else {
            $points[] = array((int)$end_time, $this->historyNumber($value));
        }
        return $points;
    }

    // history prepared for range, consumption, heatmap, state, windrose and scatter series
    function kindHistory($kind, $chart_data, $table, $value_id, $pair, $start_time, $end_time, $group, $diff, $opts = array())
    {
        $agg = isset($opts['hagg']) ? $opts['hagg'] : '';
        // the period reaches the present moment, so the current value applies
        $live = ($end_time >= time() - 60);
        $end_time = min($end_time, time());
        if ($group != '' && ($kind == 'range' || $kind == 'delta')) {
            $periods = $this->getPeriods($start_time, $end_time, $group);
            if (!$periods) return array();
            $intervals = array();
            foreach ($periods as $period) {
                $intervals[] = array($this->sessionTime($period['START'], $diff), $this->sessionTime($period['END'], $diff));
            }
            $end_time = $this->sessionTime($end_time, $diff);
            // one second earlier so a change right at the first border is counted
            $points = $this->withCurrent($this->loadPoints($table, $value_id, $intervals[0][0] - 1, $end_time), $chart_data, $end_time, $live);
            if ($kind != 'delta') $points = $this->filterPoints($points, $chart_data);
            $values = $this->bucketValues($points, $intervals, $kind);
            if ($kind == 'delta') {
                $flt = $this->deltaFilters($chart_data);
                foreach ($values as $i => $v) {
                    $values[$i] = ($v === null) ? 0 : $this->filterValue($v, $flt);
                }
            }
            return $values;
        }
        $start_time = $this->sessionTime($start_time, $diff);
        $end_time = $this->sessionTime($end_time, $diff);
        $history = array();
        if ($kind == 'range' || $kind == 'delta') {
            if ($kind == 'range') {
                $intervals = $this->bucketIntervals($start_time, $end_time, $diff, array(300, 900, 1800, 3600, 10800, 21600, 43200, 86400, 604800), 100);
            } else {
                $intervals = $this->bucketIntervals($start_time, $end_time, $diff, array(300, 900, 3600, 86400, 604800), 60);
            }
            $points = $this->withCurrent($this->loadPoints($table, $value_id, min($start_time, $intervals ? $intervals[0][0] : $start_time) - 1, $end_time), $chart_data, $end_time, $live);
            if ($kind != 'delta') $points = $this->filterPoints($points, $chart_data);
            $values = $this->bucketValues($points, $intervals, $kind);
            $flt = $this->deltaFilters($chart_data);
            foreach ($intervals as $i => $iv) {
                if ($values[$i] === null) continue;
                if ($kind == 'delta') $values[$i] = $this->filterValue($values[$i], $flt);
                $x = ($iv[0] + $diff) * 1000;
                $history[] = ($kind == 'range') ? array($x, $values[$i][0], $values[$i][1]) : array($x, $values[$i]);
            }
            return $history;
        }
        $points = $this->filterPoints($this->withCurrent($this->loadPoints($table, $value_id, $start_time, $end_time), $chart_data, $end_time, $live), ($kind == 'states') ? array() : $chart_data);
        if ($kind == 'heat') {
            // time-weighted hourly averages: x is the middle of the local day, y the hour
            $intervals = $this->bucketIntervals($start_time, $end_time, $diff, array(3600), PHP_INT_MAX);
            $n = count($points);
            $j = 0;
            $cur = null;
            foreach ($intervals as $iv) {
                $s = max($iv[0], $start_time);
                $e = min($iv[1], $end_time);
                while ($j < $n && $points[$j][0] <= $s) {
                    $cur = $points[$j][1];
                    $j++;
                }
                $acc = 0;
                $w = 0;
                $t = $s;
                // lowest and highest value held during the hour
                $lo = $cur;
                $hi = $cur;
                while ($j < $n && $points[$j][0] < $e) {
                    if ($cur !== null) {
                        $acc += $cur * ($points[$j][0] - $t);
                        $w += $points[$j][0] - $t;
                    }
                    $t = $points[$j][0];
                    $cur = $points[$j][1];
                    $lo = ($lo === null) ? $cur : min($lo, $cur);
                    $hi = ($hi === null) ? $cur : max($hi, $cur);
                    $j++;
                }
                if ($cur !== null && $e > $t) {
                    $acc += $cur * ($e - $t);
                    $w += $e - $t;
                }
                if ($w <= 0) continue;
                $local = $iv[0] + $diff;
                $wall = gmdate('Y-m-d H:i:s', $local);
                if (date('Y-m-d H:i:s', strtotime($wall)) != $wall) {
                    // this local hour was skipped by a daylight saving change
                    continue;
                }
                $day = floor($local / 86400) * 86400;
                $value = ($agg == 'min') ? $lo : (($agg == 'max') ? $hi : $acc / $w);
                $history[] = array(($day + 43200) * 1000, (int)floor(($local - $day) / 3600), round($value, 2));
            }
            return $history;
        }
        if ($kind == 'states') {
            // runs of one value: [from, to, value]; for on/off series only the "on" runs
            $binary = true;
            foreach ($points as $p) {
                if ($p[1] != 0 && $p[1] != 1) {
                    $binary = false;
                    break;
                }
            }
            $cur = null;
            $from = 0;
            foreach ($points as $p) {
                if ($cur !== null && $p[1] == $cur) continue;
                if ($cur !== null && ($cur != 0 || !$binary)) {
                    $history[] = array(($from + $diff) * 1000, ($p[0] + $diff) * 1000, $cur);
                }
                $cur = $p[1];
                $from = $p[0];
            }
            if ($cur !== null && ($cur != 0 || !$binary) && $end_time > $from) {
                $history[] = array(($from + $diff) * 1000, ($end_time + $diff) * 1000, $cur);
            }
            return $history;
        }
        if ($kind == 'wind') {
            // share of time per direction sector, split into speed classes when a speed series is set
            $step = max(60, (int)ceil(($end_time - $start_time) / 1500));
            $times = array();
            for ($t = $start_time; $t <= $end_time; $t += $step) {
                $times[] = $t;
            }
            $dirs = $this->valuesAt($points, $times);
            $limits = array();
            $speeds = array();
            $unit = '';
            if ($pair) {
                $speeds = $this->valuesAt($this->filterPoints($this->withCurrent($this->loadPoints($pair['TABLE'], $pair['VALUE_ID'], $start_time, $end_time), $pair['DATA'], $end_time, $live), $pair['DATA']), $times);
                $limits = (isset($opts['wlim']) && $opts['wlim'] !== '') ? array_map('floatval', explode(',', $opts['wlim'])) : array(1, 3, 5, 8, 11);
                $unit = isset($pair['DATA']['UNIT']) ? trim($pair['DATA']['UNIT']) : '';
            }
            $sectors = (isset($opts['wsec']) && $opts['wsec'] == '8') ? 8 : 16;
            $width = 360 / $sectors;
            $counts = array_fill(0, count($limits) + 1, array_fill(0, $sectors, 0));
            $total = 0;
            foreach ($times as $k => $t) {
                if ($dirs[$k] === null) continue;
                $class = 0;
                if ($pair) {
                    if ($speeds[$k] === null) continue;
                    while ($class < count($limits) && $speeds[$k] >= $limits[$class]) {
                        $class++;
                    }
                }
                $dir = fmod(fmod($dirs[$k], 360) + 360, 360);
                $counts[$class][((int)floor(($dir + $width / 2) / $width)) % $sectors]++;
                $total++;
            }
            if (!$total) return array();
            foreach ($counts as $class => $row) {
                if ($pair) {
                    if ($class == 0) {
                        $label = '< ' . $limits[0];
                    } elseif ($class == count($limits)) {
                        $label = '≥ ' . $limits[$class - 1];
                    } else {
                        $label = $limits[$class - 1] . '–' . $limits[$class];
                    }
                    $label .= ($unit != '') ? ' ' . $unit : '';
                } else {
                    $label = $chart_data['TITLE'];
                }
                $line = array($label);
                foreach ($row as $count) {
                    $line[] = round($count * 100 / $total, 2);
                }
                $history[] = $line;
            }
            return $history;
        }
        if ($kind == 'scatter') {
            // pairs (X, this value) at every moment either of them changed
            if (!$pair) return array();
            $xpoints = $this->filterPoints($this->withCurrent($this->loadPoints($pair['TABLE'], $pair['VALUE_ID'], $start_time, $end_time), $pair['DATA'], $end_time, $live), $pair['DATA']);
            $times = array();
            foreach ($points as $p) $times[$p[0]] = 1;
            foreach ($xpoints as $p) $times[$p[0]] = 1;
            $times = array_keys($times);
            sort($times);
            $xs = $this->valuesAt($xpoints, $times);
            $ys = $this->valuesAt($points, $times);
            $index = array();
            foreach ($times as $k => $t) {
                if ($xs[$k] === null || $ys[$k] === null) continue;
                $key = $xs[$k] . '|' . $ys[$k];
                if (isset($index[$key])) {
                    $history[$index[$key]][2]++;
                } else {
                    $index[$key] = count($history);
                    $history[] = array($xs[$k], $ys[$k], 1);
                }
            }
            $count = count($history);
            if ($count > 2000) {
                $sample = array();
                for ($k = 0; $k < 2000; $k++) {
                    $sample[] = $history[(int)floor($k * $count / 2000)];
                }
                $history = $sample;
            }
            return $history;
        }
        return $history;
    }

    function getPeriods($start_time, $end_time, $group)
    {
        if ($group == 'month') {
            $start_tm = strtotime(date('Y-m-01 00:00:00', $start_time));
            $end_tm = strtotime(date('Y-m-t 23:59:59', $end_time));
        } elseif ($group == 'day') {
            $start_tm = strtotime(date('Y-m-d 00:00:00', $start_time));
            $end_tm = strtotime(date('Y-m-d 23:59:59', $end_time));
        } else {
            $start_tm = $start_time;
            $end_tm = $end_time;
        }
        if ($group == 'month') {
            $period = 26 * 24 * 60 * 60;
        } elseif ($group == 'hour') {
            $period = 60 * 60;
        } else {
            $period = 24 * 60 * 60;
        }
        $periods = array();
        while ($start_tm < $end_tm) {
            $old_month = date('m', $start_tm);
            $rec = array();


            if ($group == 'month') {
                $rec['END'] = strtotime(date('Y-m-t 23:59:59', $start_tm));
                $rec['START'] = strtotime(date('Y-m-01 00:00:00', $start_tm));
            } elseif ($group == 'hour') {
                $rec['START'] = $start_tm;
                $rec['END'] = $start_tm + $period;
            } else {
                // a calendar day: 23 or 25 hours when clocks change
                $rec['START'] = $start_tm;
                $rec['END'] = strtotime('+1 day', $start_tm);
            }
            $rec['START_TEXT'] = date('Y-m-d H:i:s', $rec['START']);
            $rec['END_TEXT'] = date('Y-m-d H:i:s', $rec['END']);

            if ($group == 'day') {
                $rec['TITLE'] = date('d.m', $start_tm);
            } elseif ($group == 'month') {
                $rec['TITLE'] = date('m,Y', $start_tm);
            } elseif ($group == 'hour') {
                $rec['TITLE'] = date('H', $start_tm);
            } else {
                $rec['TITLE'] = date('Y-m-d', $start_tm);
            }


            $periods[] = $rec;
            if ($group == 'month' || $group == 'hour') {
                $start_tm += $period;
            } else {
                $start_tm = $rec['END'];
            }
            if ($group == 'month' && date('m', $start_tm) == $old_month) {
                $start_tm += $period;
            }
        }
        return $periods;
    }

    /**
     * charts search
     *
     * @access public
     */
    function exportCharts($ids)
    {
        $result = array('CHARTS' => array());
        foreach ($ids as $id) {
            $chart = SQLSelectOne("SELECT * FROM charts WHERE ID=" . (int)$id);
            if (!isset($chart['ID'])) continue;
            $rec = array();
            foreach (array('TITLE', 'SUBTITLE', 'THEME', 'HISTORY_DEPTH', 'HISTORY_TYPE', 'HIGHCHARTS_SETUP') as $k) {
                $rec[$k] = $chart[$k];
            }
            $rec['UI'] = $this->parseChartUi($this->chartUiValue($chart));
            $rec['DATA'] = array();
            $data = SQLSelect("SELECT * FROM charts_data WHERE CHART_ID=" . (int)$chart['ID'] . " ORDER BY PRIORITY DESC, ID");
            foreach ($data as $item) {
                $series = array();
                foreach (array('TITLE', 'TYPE', 'UNIT', 'LINKED_OBJECT', 'LINKED_PROPERTY', 'PRIORITY') as $k) {
                    $series[$k] = $item[$k];
                }
                list($series['SETTINGS'], $series['UI']) = $this->splitSeriesSettings($item['SETTINGS']);
                $rec['DATA'][] = $series;
            }
            $result['CHARTS'][] = $rec;
        }
        $name = count($result['CHARTS']) == 1 ? 'chart_' . $result['CHARTS'][0]['TITLE'] : 'charts';
        $name = preg_replace('/[^\w\-]+/u', '_', $name) . '_' . date('Y_m_d__H_i') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    function importCharts($data)
    {
        if (!is_array($data) || !isset($data['CHARTS']) || !is_array($data['CHARTS'])) {
            return 0;
        }
        $series_types = $this->seriesTypes();
        $themes = $this->getThemes();
        $this->ensureUiColumn();
        $total = 0;
        foreach ($data['CHARTS'] as $item) {
            if (!is_array($item) || !isset($item['TITLE']) || trim((string)$item['TITLE']) === '') continue;
            $rec = array();
            $rec['TITLE'] = mb_substr(trim((string)$item['TITLE']), 0, 100);
            $rec['SUBTITLE'] = mb_substr(isset($item['SUBTITLE']) ? (string)$item['SUBTITLE'] : '', 0, 255);
            $rec['THEME'] = (isset($item['THEME']) && in_array($item['THEME'], $themes, true)) ? $item['THEME'] : '';
            $rec['HISTORY_DEPTH'] = isset($item['HISTORY_DEPTH']) ? max(0, (int)$item['HISTORY_DEPTH']) : 0;
            $rec['HISTORY_TYPE'] = (isset($item['HISTORY_TYPE']) && in_array((int)$item['HISTORY_TYPE'], array(1, 60, 1440, 10080, 44640))) ? (int)$item['HISTORY_TYPE'] : 1;
            $rec['HIGHCHARTS_SETUP'] = isset($item['HIGHCHARTS_SETUP']) ? (string)$item['HIGHCHARTS_SETUP'] : '';
            $rec['UI_OPTIONS'] = $this->chartUiStore(isset($item['UI']) ? $item['UI'] : array());
            $rec['ID'] = SQLInsert('charts', $rec);
            $series_list = (isset($item['DATA']) && is_array($item['DATA'])) ? $item['DATA'] : array();
            foreach ($series_list as $series) {
                if (!is_array($series)) continue;
                $srec = array('CHART_ID' => $rec['ID']);
                $srec['TITLE'] = mb_substr(isset($series['TITLE']) ? (string)$series['TITLE'] : '', 0, 100);
                $srec['TYPE'] = (isset($series['TYPE']) && in_array($series['TYPE'], $series_types, true)) ? $series['TYPE'] : ($rec['HISTORY_DEPTH'] ? 'spline' : 'gauge');
                $srec['UNIT'] = mb_substr(isset($series['UNIT']) ? (string)$series['UNIT'] : '', 0, 50);
                $srec['LINKED_OBJECT'] = mb_substr(isset($series['LINKED_OBJECT']) ? (string)$series['LINKED_OBJECT'] : '', 0, 100);
                $srec['LINKED_PROPERTY'] = mb_substr(isset($series['LINKED_PROPERTY']) ? (string)$series['LINKED_PROPERTY'] : '', 0, 100);
                $srec['PRIORITY'] = isset($series['PRIORITY']) ? (int)$series['PRIORITY'] : 0;
                $srec['SETTINGS'] = $this->joinSeriesSettings(isset($series['SETTINGS']) ? (string)$series['SETTINGS'] : '', isset($series['UI']) ? $series['UI'] : array());
                SQLInsert('charts_data', $srec);
            }
            $total++;
        }
        return $total;
    }

    function search_charts(&$out)
    {
        require(DIR_MODULES . $this->name . '/charts_search.inc.php');
    }

    /**
     * charts edit/add
     *
     * @access public
     */
    function edit_charts(&$out, $id)
    {
        require(DIR_MODULES . $this->name . '/charts_edit.inc.php');
    }

    /**
     * charts delete record
     *
     * @access public
     */
    function delete_charts($id)
    {
        $rec = SQLSelectOne("SELECT * FROM charts WHERE ID='$id'");
        SQLExec("DELETE FROM charts_data WHERE CHART_ID='" . $rec['ID'] . "'");
        // some action for related tables
        SQLExec("DELETE FROM charts WHERE ID='" . $rec['ID'] . "'");
    }

    /**
     * charts_data search
     *
     * @access public
     */
    function search_charts_data(&$out)
    {
        require(DIR_MODULES . $this->name . '/charts_data_search.inc.php');
    }

    /**
     * charts_data edit/add
     *
     * @access public
     */
    function edit_charts_data(&$out, $id)
    {
        require(DIR_MODULES . $this->name . '/charts_data_edit.inc.php');
    }

    function propertySetHandle($object, $property, $value)
    {
        $table = 'charts_data';
        $properties = SQLSelect("SELECT ID FROM $table WHERE LINKED_OBJECT LIKE '" . DBSafe($object) . "' AND LINKED_PROPERTY LIKE '" . DBSafe($property) . "'");
        $total = count($properties);
        if ($total) {
            for ($i = 0; $i < $total; $i++) {
                //to-do
            }
        }
    }

    /*** add by skysilver ***
     * Экспорт графика в PNG-изображение, используя API сервиса Highcharts.
     * Каталог сохранения файлов по умолчанию ./cms/cached/
     *
     * @param int $chart_id Уникальный идентификатор графика в модуле.
     * @param int $chart_height Высота изображения (пикселей). Опционально.
     * @param int $chart_width Ширина изображения (пикселей). Максимум 2000. Опционально.
     * @param string $path Полный путь к файлу изображения, включая имя файла и расширение. Опционально.
     * @return string|bool           Возращает относительный путь к файлу или false при ошибках.
     */

    // series data for a server-side image, laid out as on the page (new types ask for prepared data)
    function imageSeriesData($chart, $properties, $chart_config)
    {
        $first = isset($properties[0]['TYPE']) ? $properties[0]['TYPE'] : '';
        // pie and bars of current values: one series, a point per property (as requestMultiData)
        if (!$chart['HISTORY_DEPTH'] && in_array($first, array('pie', 'bar'), true) && isset($chart_config->series[0]) && is_object($chart_config->series[0])) {
            $data = json_decode(getURL(BASE_URL . '/ajax/charts.html?id=' . $chart['ID'] . '&multi_data=1', 0));
            if (is_object($data) && isset($data->RESULT) && $data->RESULT == 'OK' && is_array($data->HISTORY) && count($data->HISTORY)) {
                $points = $data->HISTORY;
                if ($first == 'bar') {
                    foreach ($points as $k => $p) {
                        $points[$k] = (object)array('name' => isset($p->title) ? $p->title : '', 'y' => isset($p->y) ? $p->y : null, 'unit' => isset($p->unit) ? $p->unit : '');
                    }
                }
                $chart_config->series[0]->data = $points;
            }
            return $chart_config;
        }
        $chart['SPECIAL'] = ($chart['HISTORY_DEPTH'] > 0 && in_array($first, array('heatmap', 'xrange', 'windrose', 'xy'), true)) ? $first : '';
        $chart_ui = $this->parseChartUi($this->chartUiValue($chart));
        $chart['STATES_MIX'] = ($chart_ui['group'] == '') ? 1 : 0;
        $chart['STATE_ROWS'] = 0;
        $layout = $properties;
        foreach ($layout as $i => $prop) {
            $this->seriesLayout($chart, $layout, $i);
        }
        foreach ($layout as $prop) {
            if ($prop['SIDX'] === '') continue;
            $idx = (int)$prop['SIDX'];
            if (!isset($chart_config->series[$idx]) || !is_object($chart_config->series[$idx])) continue;
            $url = BASE_URL . '/ajax/charts.html?id=' . $chart['ID'] . '&prop_id=' . $prop['ID'];
            if ($prop['KIND'] != '') {
                $url .= '&type=' . urlencode($prop['TYPE']) . '&kind=' . $prop['KIND'];
                if ($prop['PAIR'] !== '') {
                    $url .= '&pair=' . urlencode($prop['PAIR']);
                }
            }
            $data = json_decode(getURL($url, 0));
            if (!is_object($data) || !isset($data->RESULT) || $data->RESULT != 'OK' || !is_array($data->HISTORY) || !count($data->HISTORY)) continue;
            $history = $data->HISTORY;
            if ($prop['KIND'] == 'wind') {
                // one stacked series per speed class
                $series = array();
                foreach ($history as $row) {
                    $series[] = (object)array('name' => $row[0], 'data' => array_slice($row, 1));
                }
                $chart_config->series = $series;
                continue;
            }
            if ($prop['KIND'] == 'states') {
                foreach ($history as $k => $p) {
                    $history[$k] = (object)array('x' => $p[0], 'x2' => $p[1], 'y' => ($prop['ROW'] !== '') ? (int)$prop['ROW'] : $idx, 'v' => $p[2]);
                }
            } elseif ($prop['KIND'] == 'scatter') {
                foreach ($history as $k => $p) {
                    $history[$k] = (object)array('x' => $p[0], 'y' => $p[1], 'count' => isset($p[2]) ? $p[2] : 1);
                }
            }
            $chart_config->series[$idx]->data = $history;
        }
        return $chart_config;
    }

    function getImage($chart_id, $chart_height = 300, $chart_width = 800, $path = false)
    {
        $result = $this->getImageData($chart_id, $chart_height, $chart_width);
        if ($result === false) {
            return false;
        }
        $file_name = date('Y-m-d_H-i-s') . '_chart_id' . (int)$chart_id . '.png';
        if ($path === false) {
            $file_link = 'cms/cached/' . $file_name;
            $path = ROOT . $file_link;
        } else {
            $file_link = str_replace(ROOT, '', $path);
        }
        SaveFile($path, $result);
        // a link from the site root, as before
        return '/' . $file_link;
    }

    // PNG of a saved chart as a string (false on failure), drawn by the Highcharts export server
    function getImageData($chart_id, $chart_height = 300, $chart_width = 800)
    {
        $chart = SQLSelectOne("SELECT * FROM charts WHERE ID='" . (int)$chart_id . "'");
        if (empty($chart['ID'])) {
            return false;
        }
        $chart_config = json_decode($chart['HIGHCHARTS_CONFIG']);
        if (!is_object($chart_config)) {
            return false;
        }
        $chart_config->chart = isset($chart_config->chart) && is_object($chart_config->chart) ? $chart_config->chart : new stdClass();
        $chart_config->chart->height = (int)$chart_height;
        $chart_config->chart->width = (int)$chart_width;
        // no export menu on a picture
        $chart_config->exporting = (object)array('enabled' => false);

        $properties = SQLSelect("SELECT * FROM charts_data WHERE CHART_ID='" . $chart['ID'] . "' ORDER BY PRIORITY DESC, ID");
        $chart_config = $this->imageSeriesData($chart, $properties, $chart_config);

        // drawn here with GD; by default the export server is asked first and this picture is the fallback,
        // the module setting "local only" never sends anything out
        $this->getConfig();
        $localOnly = !empty($this->config['IMAGE_LOCAL_ONLY']);
        if (!$localOnly) {
            $png = $this->imageFromServer(json_decode(json_encode($chart_config)));
            if ($png !== false) {
                return $png;
            }
        }
        include_once(dirname(__FILE__) . '/charts_image.class.php');
        $image = new chartsImage($chart_config, $chart_width, $chart_height, (array)$this->imageLang());
        $png = $image->render();
        if ($png) {
            return $png;
        }
        DebMes('Chart ' . $chart['ID'] . ' picture: ' . $image->error, 'charts');
        return false;
    }

    // PNG from export.highcharts.com, or false (no internet, blocked, no answer)
    function imageFromServer($chart_config)
    {
        // theme and language the page used, saved together with the chart (see saveConfig)
        $global = isset($chart_config->chartsGlobal) && is_object($chart_config->chartsGlobal) ? $chart_config->chartsGlobal : new stdClass();
        unset($chart_config->chartsGlobal);
        $options = (isset($global->theme) && is_object($global->theme)) ? $global->theme : new stdClass();
        $options->lang = (isset($global->lang) && is_object($global->lang)) ? $global->lang : $this->imageLang();
        // the export server runs a newer Highcharts whose default times are 12-hour: keep the page formats
        $formats = (object)array('millisecond' => '%H:%M:%S.%L', 'second' => '%H:%M:%S', 'minute' => '%H:%M', 'hour' => '%H:%M');
        foreach (array('xAxis', 'tooltip') as $k) {
            if (!isset($options->$k) || !is_object($options->$k)) $options->$k = new stdClass();
            $own = isset($options->$k->dateTimeLabelFormats) && is_object($options->$k->dateTimeLabelFormats) ? $options->$k->dateTimeLabelFormats : new stdClass();
            $options->$k->dateTimeLabelFormats = (object)array_merge((array)$formats, (array)$own);
        }
        // a transparent chart (no theme) would come out black in PNG
        $bg = isset($chart_config->chart->backgroundColor) ? $chart_config->chart->backgroundColor : (isset($options->chart->backgroundColor) ? $options->chart->backgroundColor : null);
        if ($bg === null || $bg === '' || $bg === 'transparent' || $bg === 'none') {
            $chart_config->chart->backgroundColor = '#ffffff';
        }

        $data = array(
            'options' => json_encode($chart_config),
            'filename' => 'chart',
            'type' => 'image/png',
            'globalOptions' => json_encode($options),
            'async' => false
        );
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            $useragent=$_SERVER['HTTP_USER_AGENT'];
        } else {
            $useragents=array("Mozilla/5.0 (X11; Linux x86_64; rv:152.0) Gecko/20100101 Firefox/152.0","Mozilla/5.0 (iPhone; CPU iPhone OS 17_5_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1","Mozilla/5.0 (iPhone; CPU iPhone OS 17_6_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.6 Mobile/15E148 Safari/604.1","Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Mobile Safari/537.36 (compatible; Google-Read-Aloud; +https://support.google.com/webmasters/answer/1061943)");
            $useragent=$useragents[rand(0,count($useragents)-1)];
        }
        if (!function_exists('curl_init')) {
            return false;
        }
        $ch = curl_init('https://export.highcharts.com/');
        // a blocked or unreachable server must not hold the picture for long: the local one follows
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_USERAGENT, $useragent);
        curl_setopt($ch, CURLOPT_REFERER, 'https://www.google.com');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        $result = curl_exec($ch);
        // curl_close() does nothing since PHP 8 and is deprecated in 8.5
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }

        if (!is_string($result) || $result === '' || !@getimagesizefromstring($result)) {
            return false;
        }
        return $result;
    }

    // date names for pictures of charts saved before the page kept them, from the language files
    function imageLang()
    {
        if (defined('SETTINGS_SITE_LANGUAGE') && file_exists(ROOT . 'languages/charts_' . SETTINGS_SITE_LANGUAGE . '.php')) {
            include_once(ROOT . 'languages/charts_' . SETTINGS_SITE_LANGUAGE . '.php');
        }
        if (file_exists(ROOT . 'languages/charts_default.php')) {
            include_once(ROOT . 'languages/charts_default.php');
        }
        $lang = array();
        foreach (array('months' => 'CHARTS_MONTH_NAMES', 'shortMonths' => 'CHARTS_SHORT_MONTHS', 'weekdays' => 'CHARTS_WEEKDAYS', 'shortWeekdays' => 'CHARTS_SHORT_WEEKDAYS') as $k => $c) {
            if (defined('LANG_' . $c)) $lang[$k] = explode(',', constant('LANG_' . $c));
        }
        foreach (array('decimalPoint' => 'CHARTS_DECIMAL_POINT', 'thousandsSep' => 'CHARTS_THOUSANDS_SEP') as $k => $c) {
            if (defined('LANG_' . $c)) $lang[$k] = constant('LANG_' . $c);
        }
        return (object)$lang;
    }

//add directman66
    function getImageFromObj($obj, $theme = 'gray', $type = 'area', $days = 7, $chart_height = 300, $chart_width = 800, $path = false)
    {

        $conf =

            '{
  "chart": {
    "renderTo": "container_1",
    "type": "spline",
    "zoomType": "x",
    "events": {}
  },
  "title": {
    "text": "' . $obj . '"
  },
  "xAxis": {
    "type": "datetime",
    "dateTimeLabelFormats": {
      "month": "%e. %b",
      "year": "%b"
    }
  },
  "yAxis": [
    {
      "labels": {
        "format": "{value} ",
        "style": {
          "color": "#2b908f"
        }
      },
      "title": {
        "text": "",
        "style": {
          "color": "#2b908f"
        }
      },
      "index": 0
    }
  ],
  "plotOptions": {
    "spline": {
      "marker": {
        "enabled": true
      }
    },
    "area": {},
    "series": {
      "fillOpacity": 0.25
    }
  },
  "tooltip": {
    "shared": true
  },
  "series": [
    {
      "name": "' . $obj . '",
      "type": "' . $type . '",
      "tooltip": {
        "valueSuffix": " "
      },
      "yAxis": 0,
      "data": [],
      "_colorIndex": 0,
      "_symbolIndex": 0,
      "marker": {
        "enabled": false
      }
    }
  ]}
  ';


        $chart_config = json_decode($conf);

        {
            // Размеры
            $chart_config->chart->height = $chart_height;
            $chart_config->chart->width = $chart_width;

            // Исторические данные

            if ($days) {
                $days = ' and UNIX_TIMESTAMP(ADDED)>=UNIX_TIMESTAMP()-' . (86400 * $days);
            }


            $chart_hist = '{"RESULT":"OK","HISTORY":[';
            $sql = "SELECT  UNIX_TIMESTAMP(ADDED) dt, round(phistory.value,2) value FROM objects, pvalues,phistory where objects.ID=pvalues.OBJECT_ID and pvalues.PROPERTY_NAME='$obj' and phistory.VALUE_ID=pvalues.ID $days   order by added ";
            $res = SQLSelect($sql);
            $count = count($res);
            for ($i = 0; $i < $count; $i++) {
                $chart_hist .= '[' . $res[$i]['dt'] . '000' . ',' . $res[$i]['value'] . '],';
            }
            $chart_hist = substr($chart_hist, 0, -1) . ']}';


            $data = json_decode($chart_hist);
            if ($data->RESULT == 'OK' && count($data->HISTORY) > 0) {
                $chart_config->series[0]->data = $data->HISTORY;
            }

            // Готовый к отправке конфиг графика
            $chart_config = json_encode($chart_config);

            // Тема/стиль оформления
            $resources['files'] = "http://code.highcharts.com/themes/" . $theme . ".js";

            // Русская локализация
            $timezone = 0 - date('Z') / 60;
            $options = '{
                        "time": { "timezoneOffset": "' . $timezone . '"},
                        "lang":{"loading":"Загрузка...",
                        "months":["Январь","Февраль","Март","Апрель","Май","Июнь","Июль","Август","Сентябрь","Октябрь","Ноябрь","Декабрь"],
                        "shortMonths":["Янв","Фев","Март","Апр","Май","Июнь","Июль","Авг","Сент","Окт","Нояб","Дек"],
                        "weekdays":["Воскресенье","Понедельник","Вторник","Среда","Четверг","Пятница","Суббота"],
                        "shortWeekdays":["Вс","Пн","Вт","Ср","Чт","Пт","Сб"],
                        "exportButtonTitle":"Экспорт","printButtonTitle":"Печать","rangeSelectorFrom":"С","rangeSelectorTo":"По","rangeSelectorZoom":"Период",
                        "downloadPNG":"Скачать PNG","downloadJPEG":"Скачать JPEG","downloadPDF":"Скачать PDF","downloadSVG":"Скачать SVG",
                        "printChart":"Напечатать график","resetZoom":"Сбросить зум","resetZoomTitle":"Сбросить зум",
                        "thousandsSep":" ","decimalPoint":"."}}';

            // Сервис API Highcharts
            $url = 'https://export.highcharts.com/';

            $ch = curl_init($url);

            $data = array('options' => $chart_config,
                'filename' => 'chart',
                'type' => 'image/png',
                'globalOptions' => $options,
                //'resources' => json_encode($resources),
                'async' => false
            );

                if (isset($_SERVER['HTTP_USER_AGENT'])) {
                    $useragent=$_SERVER['HTTP_USER_AGENT'];
                } else {
                    $useragents=array("Mozilla/5.0 (X11; Linux x86_64; rv:152.0) Gecko/20100101 Firefox/152.0","Mozilla/5.0 (iPhone; CPU iPhone OS 17_5_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1","Mozilla/5.0 (iPhone; CPU iPhone OS 17_6_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.6 Mobile/15E148 Safari/604.1");
                    $useragent=$useragents[rand(0,count($useragents)-1)];
                }
            curl_setopt($ch, CURLOPT_USERAGENT, $useragent);
            curl_setopt($ch, CURLOPT_REFERER, 'https://www.google.com');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            // Отправляем POST-запрос на сервер экспорта Highcharts
            $result = curl_exec($ch);

            curl_close($ch);

            // Если получили результат, то сохраняем в файл.
            if (getimagesizefromstring($result) && strlen($result) > 0) {

                $file_name = 'ch_' . $obj . '_' . date('Y-m-d_H-i-s') . '.png';

                if ($path === false) {
                    $file_link = 'cms/cached/' . $file_name;
                    $path = ROOT . $file_link;
                } else {
                    $file_link = str_replace(ROOT, '', $path);
                }

                SaveFile($path, $result);

                // Возвращаем относительную ссылку на файл
                return '/' . $file_link;
            }
        }

        return false;
    }


    /**
     * Install
     *
     * Module installation routine
     *
     * @access private
     */
    function install($data = '')
    {
        //
        //@include_once(ROOT.'languages/'.$this->name.'_'.SETTINGS_SITE_LANGUAGE.'.php');
        //@include_once(ROOT.'languages/'.$this->name.'_default'.'.php');
        parent::install();
        //SQLExec("UPDATE project_modules SET TITLE='" . LANG_GENERAL_GRAPHICS . "' WHERE NAME='" . $this->name . "'");
    }

    /**
     * Uninstall
     *
     * Module uninstall routine
     *
     * @access public
     */
    function uninstall()
    {
        SQLExec('DROP TABLE IF EXISTS charts');
        SQLExec('DROP TABLE IF EXISTS charts_data');
        parent::uninstall();
    }

    /**
     * dbInstall
     *
     * Database installation routine
     *
     * @access private
     */
    function dbInstall($data)
    {
        /*
        charts -
        charts_data -
        */
        $data = <<<EOD
 charts: ID int(10) unsigned NOT NULL auto_increment
 charts: TITLE varchar(100) NOT NULL DEFAULT ''
 charts: SUBTITLE varchar(255) NOT NULL DEFAULT ''
 charts: TYPE varchar(255) NOT NULL DEFAULT ''
 charts: THEME varchar(255) NOT NULL DEFAULT ''
 charts: HISTORY_DEPTH int(10) NOT NULL DEFAULT '0'
 charts: HISTORY_TYPE int(3) NOT NULL DEFAULT '1'
 charts: HIGHCHARTS_SETUP text
 charts: HIGHCHARTS_CONFIG text
 charts: UI_OPTIONS text
 charts_data: ID int(10) unsigned NOT NULL auto_increment
 charts_data: TITLE varchar(100) NOT NULL DEFAULT ''
 charts_data: VALUE varchar(255) NOT NULL DEFAULT ''
 charts_data: TYPE varchar(50) NOT NULL DEFAULT ''
 charts_data: UNIT varchar(50) NOT NULL DEFAULT ''
 charts_data: CHART_ID int(10) NOT NULL DEFAULT '0'
 charts_data: LINKED_OBJECT varchar(100) NOT NULL DEFAULT ''
 charts_data: LINKED_PROPERTY varchar(100) NOT NULL DEFAULT ''
 charts_data: SETTINGS text
 charts_data: PRIORITY int(10) NOT NULL DEFAULT '0'
EOD;
        parent::dbInstall($data);
    }
// --------------------------------------------------------------------
}
/*
*
* TW9kdWxlIGNyZWF0ZWQgTWFyIDAzLCAyMDE2IHVzaW5nIFNlcmdlIEouIHdpemFyZCAoQWN0aXZlVW5pdCBJbmMgd3d3LmFjdGl2ZXVuaXQuY29tKQ==
*
*/
