<?php
/*
	Russian language file for charts module
*/

$dictionary = array(
	'CHARTS_SUBTITLE'      => 'Подзаголовок',
	'CHARTS_WEEKS'         => 'недели',
	'CHARTS_MONTHS'        => 'месяцы',
	'CHARTS_SHORT_HOURS'   => 'ч',
	'CHARTS_SHORT_DAYS'    => 'дн',
	'CHARTS_LEGEND'        => 'Легенда',
	'CHARTS_LEGEND_TOP'    => 'Сверху',
	'CHARTS_LEGEND_RIGHT'  => 'Справа',
	'CHARTS_GRID'          => 'Сетка',
	'CHARTS_GRID_OFF'      => 'Без сетки',
	'CHARTS_GRID_XY'       => 'Горизонтальная и вертикальная',
	'CHARTS_CREDITS'       => 'Подпись Highcharts.com',
	'CHARTS_DIAL'          => 'Циферблат',
	'CHARTS_DIAL_AUTO'     => 'По теме',
	'CHARTS_LIGHT'         => 'Светлый',
	'CHARTS_DARK'          => 'Тёмный',
	'CHARTS_GROUP'         => 'Группировка',
	'CHARTS_GROUP_HOUR'    => 'По часам',
	'CHARTS_GROUP_DAY'     => 'По дням',
	'CHARTS_GROUP_MONTH'   => 'По месяцам',
	'CHARTS_GROUP_TYPE'    => 'Значение в группе',
	'CHARTS_AVG'           => 'Среднее',
	'CHARTS_PREVIEW_NOTE'  => 'Предпросмотр обновляется сразу, без сохранения. Изменения кода (Highcharts Setup, дополнительный JS) и привязки к свойствам видны после сохранения.',
	'CHARTS_CUSTOM'        => 'свой',
	'CHARTS_LINE_WIDTH'    => 'Толщина линии',
	'CHARTS_MARKERS'       => 'Маркеры',
	'CHARTS_GRADIENT'      => 'Градиент',
	'CHARTS_GRADIENT_HINT' => 'Area — градиентная заливка, Solid Gauge — плавный переход цвета между зонами',
	'CHARTS_DECIMALS'      => 'Знаков после запятой',
	'CHARTS_ZONES'         => 'Цветовые зоны',
	'CHARTS_FROM'          => 'от',
	'CHARTS_TO'            => 'до',
	'CHARTS_RAW'           => 'Дополнительно (JS для yAxis)',
	'CHARTS_UNSAVED'         => 'не сохранено',
	'CHARTS_UPDATING'        => 'обновление…',
	'CHARTS_UNSAVED_LEAVE'   => 'Изменения не сохранены. Перейти без сохранения?',
);

foreach ($dictionary as $key => $value) {
	if (!defined('LANG_' . $key)) {
		define('LANG_' . $key, $value);
	}
}
