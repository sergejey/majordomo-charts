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
	'CHARTS_EXPORT_MENU'     => 'Меню экспорта на графике',
	'CHARTS_PRINT'           => 'Печать',
	'CHARTS_VIEW_DATA'       => 'Показать таблицу данных',
	'CHARTS_HIDE_DATA'       => 'Скрыть таблицу данных',
	'CHARTS_IMPORTED'        => 'Импортировано графиков',
	'CHARTS_IMPORT_ERROR'    => 'Не удалось импортировать: файл не является экспортом графиков',
	'CHARTS_IMPORT_NOTE'     => 'Файл экспорта графиков (JSON). Графики добавляются как новые. Внимание: файл может содержать JS-код (Highcharts Setup, дополнительный JS), который выполнится в браузере при показе графика. Импортируйте только файлы из доверенных источников.',
	'CHARTS_AXIS_COLOR'      => 'Цвет осей',
	'CHARTS_TICK_COLOR'      => 'Цвет шкал (делений)',
	'CHARTS_LABEL_COLOR'     => 'Цвет подписей осей',
	'CHARTS_WIDGET_BG'       => 'Фон виджета',
	'CHARTS_PLOT_BG'         => 'Фон области графика',
	'CHARTS_PLOT_BG2'        => 'Градиент фона (нижний цвет)',
	'CHARTS_GRID_COLOR'      => 'Цвет сетки',
	'CHARTS_GRID_WIDTH'      => 'Толщина линий сетки, px',
	'CHARTS_GRID_STEP'       => 'Шаг сетки, px',
	'CHARTS_TOOLTIP_BG'      => 'Фон подсказок',
	'CHARTS_TOOLTIP_TEXT'    => 'Текст подсказок',
);

foreach ($dictionary as $key => $value) {
	if (!defined('LANG_' . $key)) {
		define('LANG_' . $key, $value);
	}
}
