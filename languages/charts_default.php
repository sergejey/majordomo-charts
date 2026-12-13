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
	'CHARTS_EXPORT_MENU'     => 'Export menu on chart',
	'CHARTS_PRINT'           => 'Print',
	'CHARTS_VIEW_DATA'       => 'View data table',
	'CHARTS_HIDE_DATA'       => 'Hide data table',
	'CHARTS_IMPORTED'        => 'Charts imported',
	'CHARTS_IMPORT_ERROR'    => 'Import failed: the file is not a charts export',
	'CHARTS_IMPORT_NOTE'     => 'Charts export file (JSON). Charts are added as new ones. Warning: the file may contain JS code (Highcharts Setup, extra JS) that runs in the browser when the chart is shown. Import only files from trusted sources.',
	'CHARTS_AXIS_COLOR'      => 'Axis colour',
	'CHARTS_TICK_COLOR'      => 'Scale (tick) colour',
	'CHARTS_LABEL_COLOR'     => 'Axis label colour',
	'CHARTS_WIDGET_BG'       => 'Widget background',
	'CHARTS_PLOT_BG'         => 'Plot area background',
	'CHARTS_PLOT_BG2'        => 'Background gradient (bottom colour)',
	'CHARTS_GRID_COLOR'      => 'Grid colour',
	'CHARTS_GRID_WIDTH'      => 'Grid line width, px',
	'CHARTS_GRID_STEP'       => 'Grid step, px',
	'CHARTS_TOOLTIP_BG'      => 'Tooltip background',
	'CHARTS_TOOLTIP_TEXT'    => 'Tooltip text',
);

foreach ($dictionary as $key => $value) {
	if (!defined('LANG_' . $key)) {
		define('LANG_' . $key, $value);
	}
}
