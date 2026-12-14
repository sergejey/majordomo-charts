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

        if ($this->data_source == 'charts' || $this->data_source == '') {
            if ($this->view_mode == '' || $this->view_mode == 'search_charts') {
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
        return $res;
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
                            $val = getGlobal($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY']);
                            $val = (float)preg_replace('/[^\d\.\-]/', '', $val);
                            $history[] = array((float)str_replace(',', '.', $val));
                        } elseif (in_array($kind, array('range', 'delta', 'heat', 'states', 'wind', 'scatter'), true)) {
                            $pair = null;
                            if (gr('pair') !== '') {
                                $pair_data = $this->pairSeries($chart, gr('pair'));
                                if ($pair_data) {
                                    $pair = $this->historySource($pair_data['LINKED_OBJECT'], $pair_data['LINKED_PROPERTY']);
                                    if ($pair) $pair['DATA'] = $pair_data;
                                }
                            }
                            $history = $this->kindHistory($kind, $chart_data, $history_table, $pvalue['ID'], $pair, $start_time, $end_time, $group, $diff);
                        } else {

                            if ($group != '') {
                                $history = array();
                                $periods = $this->getPeriods($start_time, $end_time, $group);
                                $total = count($periods);
                                for ($i = 0; $i < $total; $i++) {
                                    $rec = array();
                                    $rec[0] = $periods[$i]['TITLE'];
                                    $start_period_tm = $periods[$i]['START'];
                                    $end_period_tm = $periods[$i]['END'];
                                    if ($group_type == 'max') {
                                        $value = getHistoryMax($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY'], $start_period_tm, $end_period_tm);
                                    } elseif ($group_type == 'min') {
                                        $value = getHistoryMin($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY'], $start_period_tm, $end_period_tm);
                                    } else {
                                        $value = getHistoryAvg($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY'], $start_period_tm, $end_period_tm);
                                    }
                                    $history[] = round((float)str_replace(',', '.', $value), 2);
                                }
                            } else {

                                $data0 = SQLSelectOne("SELECT ID, VALUE, UNIX_TIMESTAMP(ADDED) as UNX, ADDED FROM $history_table WHERE VALUE_ID='" . $pvalue['ID'] . "' AND ADDED<=('" . date('Y-m-d H:i:s', $start_time) . "') ORDER BY ADDED DESC LIMIT 1");
                                if ($data0['ID']) {
                                    $dt = ((int)$start_time + $diff) * 1000;
                                    $data0['VALUE'] = (float)str_replace(',', '.', $data0['VALUE']);
                                    $val = (float)preg_replace('/[^\d\.\-]/', '', $data0['VALUE']);
                                    $history[] = array($dt, $val);
                                }

                                if (isset($chart_data['TYPE']) && $chart_data['TYPE'] == 'area_stack') {
                                    $pre_data = SQLSelect("SELECT ID, VALUE, UNIX_TIMESTAMP(ADDED) as UNX, ADDED FROM $history_table WHERE VALUE_ID='" . $pvalue['ID'] . "' AND ADDED>=('" . date('Y-m-d H:i:s', $start_time) . "') AND ADDED<=('" . date('Y-m-d H:i:s', $end_time) . "') ORDER BY ADDED");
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
                                    $avg = isset($data0['ID']) && $data0['ID'] ? (float)$data0['VALUE'] : 0;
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
                                        if ($i < $total) {
                                            $avg_array[] = (float)str_replace(',', '.', $pre_data[$i]['VALUE']);
                                        }
                                    }

                                } else {
                                    $data = SQLSelect("SELECT ID, VALUE, UNIX_TIMESTAMP(ADDED) as UNX, ADDED FROM $history_table WHERE VALUE_ID='" . $pvalue['ID'] . "' AND ADDED>=('" . date('Y-m-d H:i:s', $start_time) . "') AND ADDED<=('" . date('Y-m-d H:i:s', $end_time) . "') ORDER BY ADDED");
                                }

                                $total = count($data);
                                $only_boolean = true;
                                for ($i = 0; $i < $total; $i++) {
                                    $dt = ((int)$data[$i]['UNX'] + $diff) * 1000;
                                    $data[$i]['VALUE'] = (float)str_replace(',', '.', $data[$i]['VALUE']);
                                    $val = (float)preg_replace('/[^\d\.\-]/', '', $data[$i]['VALUE']);
                                    if ($val != 0 && $val != 1) {
                                        $only_boolean = false;
                                    }
                                    $history[] = array($dt, $val);
                                }

                                if ($_GET['type'] != 'column' && !$end) {
                                    $dt = (time() + $diff) * 1000;
                                    $val = getGlobal($chart_data['LINKED_OBJECT'] . '.' . $chart_data['LINKED_PROPERTY']);
                                    $val = (float)str_replace(',', '.', $val);
                                    $val = (float)preg_replace('/[^\d\.\-]/', '', $val);
                                    $history[] = array($dt, (float)$val);
                                }

                                if (count($history) == 1) {
                                    $history[] = array($dt - 60 * 1000, (float)$val);
                                } else {
                                    if ($only_boolean) {
                                        $new_history = array();
                                        $total = count($history);
                                        for ($i = 0; $i < $total; $i++) {
                                            $new_history[] = $history[$i];
                                            if (isset($history[$i + 1])) {
                                                $new_rec = $history[$i + 1];
                                                $new_rec[0] = $new_rec[0] - 1;
                                                $new_rec[1] = $history[$i][1];
                                                $new_history[] = $new_rec;
                                            }
                                        }
                                        $history = $new_history;
                                        unset($new_history);
                                    }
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
                $properties[$i]['UI'] = $this->uiJson($series_ui);
                if (is_array($preview)) {
                    $properties[$i]['P_STACK'] = (isset($prop['TYPE']) && $prop['TYPE'] == 'area_stack') ? '1' : '0';
                }
            }
            $chart['CHART_UI'] = $this->uiJson($chart_ui);
            $chart['UI_EXPORT'] = $chart_ui['export'];
            if (is_array($preview)) {
                $out['PREVIEW_QS'] = '&p_hd=' . (int)$chart['HISTORY_DEPTH'] . '&p_ht=' . (int)$chart['HISTORY_TYPE'];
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

            if ($total == 2 && !empty($chart['MULTIPLE_AXIS'])) {
                $properties[count($properties) - 1]['OPPOSITE'] = 1;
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
    function kindHistory($kind, $chart_data, $table, $value_id, $pair, $start_time, $end_time, $group, $diff)
    {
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
            $values = $this->bucketValues($points, $intervals, $kind);
            if ($kind == 'delta') {
                foreach ($values as $i => $v) {
                    if ($v === null) $values[$i] = 0;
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
            $values = $this->bucketValues($points, $intervals, $kind);
            foreach ($intervals as $i => $iv) {
                if ($values[$i] === null) continue;
                $x = ($iv[0] + $diff) * 1000;
                $history[] = ($kind == 'range') ? array($x, $values[$i][0], $values[$i][1]) : array($x, $values[$i]);
            }
            return $history;
        }
        $points = $this->withCurrent($this->loadPoints($table, $value_id, $start_time, $end_time), $chart_data, $end_time, $live);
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
                while ($j < $n && $points[$j][0] < $e) {
                    if ($cur !== null) {
                        $acc += $cur * ($points[$j][0] - $t);
                        $w += $points[$j][0] - $t;
                    }
                    $t = $points[$j][0];
                    $cur = $points[$j][1];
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
                $history[] = array(($day + 43200) * 1000, (int)floor(($local - $day) / 3600), round($acc / $w, 2));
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
                $speeds = $this->valuesAt($this->withCurrent($this->loadPoints($pair['TABLE'], $pair['VALUE_ID'], $start_time, $end_time), $pair['DATA'], $end_time, $live), $times);
                $limits = array(1, 3, 5, 8, 11);
                $unit = isset($pair['DATA']['UNIT']) ? trim($pair['DATA']['UNIT']) : '';
            }
            $counts = array_fill(0, count($limits) + 1, array_fill(0, 16, 0));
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
                $counts[$class][((int)floor(($dir + 11.25) / 22.5)) % 16]++;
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
            $xpoints = $this->withCurrent($this->loadPoints($pair['TABLE'], $pair['VALUE_ID'], $start_time, $end_time), $pair['DATA'], $end_time, $live);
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
        $chart['SPECIAL'] = ($chart['HISTORY_DEPTH'] > 0 && in_array($first, array('heatmap', 'xrange', 'windrose', 'xy'), true)) ? $first : '';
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
                    $history[$k] = (object)array('x' => $p[0], 'x2' => $p[1], 'y' => $idx, 'v' => $p[2]);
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
        $chart = SQLSelectOne("SELECT * FROM charts WHERE ID='" . (int)$chart_id . "'");

        if ($chart['ID']) {

            $chart_theme = $chart['THEME'];
            $chart_config = json_decode($chart['HIGHCHARTS_CONFIG']);

            if ($chart_config != false && $chart_config != '') {

                // Размеры
                $chart_config->chart->height = $chart_height;
                $chart_config->chart->width = $chart_width;

                // Исторические данные
                $properties = SQLSelect("SELECT * FROM charts_data WHERE CHART_ID='" . $chart['ID'] . "' ORDER BY PRIORITY DESC, ID");
                $chart_config = $this->imageSeriesData($chart, $properties, $chart_config);

                // Готовый к отправке конфиг графика
                $chart_config = json_encode($chart_config);

                // Тема/стиль оформления
                $resources['files'] = "http://code.highcharts.com/themes/{$chart_theme}.js";

                // Русская локализация
                $options = '{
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
                    $useragents=array("Mozilla/5.0 (X11; Linux x86_64; rv:152.0) Gecko/20100101 Firefox/152.0","Mozilla/5.0 (iPhone; CPU iPhone OS 17_5_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1","Mozilla/5.0 (iPhone; CPU iPhone OS 17_6_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.6 Mobile/15E148 Safari/604.1","Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Mobile Safari/537.36 (compatible; Google-Read-Aloud; +https://support.google.com/webmasters/answer/1061943)");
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

                    $file_name = date('Y-m-d_H-i-s') . '_chart_id' . $chart_id . '.png';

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
        }
        return false;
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
