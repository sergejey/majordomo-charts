<?php
/*
	Default language file for charts module
*/

$dictionary = array(
	'CHARTS_SUBTITLE'      => 'Subtitle',
	'CHARTS_WEEKS'         => 'weeks',
	'CHARTS_MONTHS'        => 'months',
	'CHARTS_SHORT_HOURS'   => 'h',
	'CHARTS_SHORT_DAYS'    => 'd',
	'CHARTS_LEGEND'        => 'Legend',
	'CHARTS_LEGEND_TOP'    => 'Top',
	'CHARTS_LEGEND_RIGHT'  => 'Right',
	'CHARTS_GRID'          => 'Grid',
	'CHARTS_GRID_OFF'      => 'No grid',
	'CHARTS_GRID_XY'       => 'Horizontal and vertical',
	'CHARTS_CREDITS'       => 'Highcharts.com label',
	'CHARTS_DIAL'          => 'Dial',
	'CHARTS_DIAL_AUTO'     => 'By theme',
	'CHARTS_LIGHT'         => 'Light',
	'CHARTS_DARK'          => 'Dark',
	'CHARTS_GROUP'         => 'Grouping',
	'CHARTS_GROUP_HOUR'    => 'By hour',
	'CHARTS_GROUP_DAY'     => 'By day',
	'CHARTS_GROUP_MONTH'   => 'By month',
	'CHARTS_GROUP_TYPE'    => 'Group value',
	'CHARTS_AVG'           => 'Average',
	'CHARTS_PREVIEW_NOTE'  => 'The preview updates instantly, without saving. Code changes (Highcharts Setup, extra JS) and property links are shown after saving.',
	'CHARTS_CUSTOM'        => 'custom',
	'CHARTS_LINE_WIDTH'    => 'Line width',
	'CHARTS_MARKERS'       => 'Markers',
	'CHARTS_GRADIENT'      => 'Gradient',
	'CHARTS_GRADIENT_HINT' => 'Area: gradient fill; Solid Gauge: smooth colour transition between zones',
	'CHARTS_DECIMALS'      => 'Decimal places',
	'CHARTS_ZONES'         => 'Colour zones',
	'CHARTS_FROM'          => 'from',
	'CHARTS_TO'            => 'to',
	'CHARTS_RAW'           => 'Extra (yAxis JS)',
	'CHARTS_UNSAVED'         => 'not saved',
	'CHARTS_UPDATING'        => 'updating…',
	'CHARTS_UNSAVED_LEAVE'   => 'Changes are not saved. Leave without saving?',
);

foreach ($dictionary as $key => $value) {
	if (!defined('LANG_' . $key)) {
		define('LANG_' . $key, $value);
	}
}
