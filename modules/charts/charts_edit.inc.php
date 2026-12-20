<?php
/*
* @version 0.1 (wizard)
*/
  if ($this->owner->name=='panel') {
   $out['CONTROLPANEL']=1;
  }
  $table_name='charts';
  $rec=SQLSelectOne("SELECT * FROM $table_name WHERE ID='$id'");
  if ($this->mode=='update') {
   $ok=1;
  // step: default
  if ($this->tab=='') {
  //updating '<%LANG_TITLE%>' (varchar, required)
   global $title;
   $rec['TITLE']=$title;
   if ($rec['TITLE']=='') {
    $out['ERR_TITLE']=1;
    $ok=0;
   }

   global $history_depth;
   $rec['HISTORY_DEPTH']=(int)$history_depth;

   global $history_type;
   $rec['HISTORY_TYPE']=(int)$history_type;

  //updating 'SUBTITLE' (varchar)
   global $subtitle;
   $rec['SUBTITLE']=$subtitle;
   // keep stored options when an older edit template does not post them
   if (isset($_REQUEST['ui_legend'])) {
   $this->ensureUiColumn();
   if (isset($rec['TYPE']) && substr(trim((string)$rec['TYPE']), 0, 1) == '{') {
    $rec['TYPE']='';
   }
   $rec['UI_OPTIONS']=$this->chartUiStore(array(
    'credits'=>gr('ui_credits'),
    'export'=>gr('ui_export'),
    'notitle'=>gr('ui_notitle'),
    'noatitle'=>gr('ui_noatitle'),
    'nolabels'=>gr('ui_nolabels'),
    'legend'=>gr('ui_legend'),
    'grid'=>gr('ui_grid'),
    'dial'=>gr('ui_dial'),
    'font'=>gr('ui_font'),
    'group'=>gr('ui_group'),
    'gtype'=>gr('ui_gtype'),
    'height'=>gr('ui_height'),
    'axisc'=>gr('ui_axisc_on') ? gr('ui_axisc') : '',
    'tickc'=>gr('ui_tickc_on') ? gr('ui_tickc') : '',
    'labelc'=>gr('ui_labelc_on') ? gr('ui_labelc') : '',
    'bg'=>gr('ui_bg_on') ? gr('ui_bg') : '',
    'pbg'=>gr('ui_pbg_on') ? gr('ui_pbg') : '',
    'pbg2'=>gr('ui_pbg2_on') ? gr('ui_pbg2') : '',
    'gc'=>gr('ui_gc_on') ? gr('ui_gc') : '',
    'gw'=>gr('ui_gw'),
    'gs'=>gr('ui_gs'),
    'ttb'=>gr('ui_ttb_on') ? gr('ui_ttb') : '',
    'ttc'=>gr('ui_ttc_on') ? gr('ui_ttc') : '',
   )+$this->chartUiPosted());
   }

   global $theme;
   $rec['THEME']=$theme.'';

   global $highcharts_setup;
   $rec['HIGHCHARTS_SETUP']=$highcharts_setup.'';


  }
  // step: data
  if ($this->tab=='data') {
  }
  //UPDATING RECORD
   if ($ok) {
    if ($rec['ID']) {
     SQLUpdate($table_name, $rec); // update
    } else {
     $new_rec=1;
     $rec['ID']=SQLInsert($table_name, $rec); // adding new record
    }
    $out['OK']=1;
   } else {
    $out['ERR']=1;
   }
  }
  // step: default
  if ($this->tab=='') {
  }
  // step: data
  if ($this->tab=='data') {
  }
  if ($this->tab=='data') {
   //dataset2
   $new_id=0;
   if ($this->mode=='update') {
    global $title_new;
        if ($title_new) {
         $prop=array('TITLE'=>$title_new,'CHART_ID'=>$rec['ID'], 'SETTINGS'=>'', 'LINKED_OBJECT'=>'', 'LINKED_PROPERTY'=>'');
         $new_id=SQLInsert('charts_data',$prop);
        }
   }
   global $delete_id;
   if ($delete_id) {
    SQLExec("DELETE FROM charts_data WHERE ID='".(int)$delete_id."'");
   }
   $properties=SQLSelect("SELECT * FROM charts_data WHERE CHART_ID='".$rec['ID']."' ORDER BY PRIORITY DESC, ID");
   $total=count($properties);
   for($i=0;$i<$total;$i++) {
    if ($properties[$i]['ID']==$new_id) continue;
    if ($this->mode=='update') {
      global ${'title'.$properties[$i]['ID']};
      $properties[$i]['TITLE']=trim(${'title'.$properties[$i]['ID']});
      global ${'linked_object'.$properties[$i]['ID']};
      $properties[$i]['LINKED_OBJECT']=trim(${'linked_object'.$properties[$i]['ID']});
      global ${'linked_property'.$properties[$i]['ID']};
      $properties[$i]['LINKED_PROPERTY']=trim(${'linked_property'.$properties[$i]['ID']});
          
      global ${'settings'.$properties[$i]['ID']};
      $raw_settings=trim(${'settings'.$properties[$i]['ID']});
      $pid=$properties[$i]['ID'];
      $zones=array();
      $zfrom=gr('ui_zfrom'.$pid);
      $zto=gr('ui_zto'.$pid);
      $zcolor=gr('ui_zcolor'.$pid);
      $zon=gr('ui_zon'.$pid);
      if (is_array($zcolor)) {
       foreach($zcolor as $k=>$color) {
        if (!is_array($zon) || !in_array((string)$k, $zon, true)) continue;
        $zones[]=array('from'=>isset($zfrom[$k]) ? $zfrom[$k] : '', 'to'=>isset($zto[$k]) ? $zto[$k] : '', 'color'=>$color);
       }
      }
      $series_ui=array(
       'color'=>gr('ui_color_on'.$pid) ? gr('ui_color'.$pid) : '',
       'width'=>gr('ui_width'.$pid),
       'markers'=>gr('ui_markers'.$pid),
       'gradient'=>gr('ui_gradient'.$pid),
       'decimals'=>gr('ui_decimals'.$pid),
       'min'=>gr('ui_min'.$pid),
       'max'=>gr('ui_max'.$pid),
       'zones'=>$zones,
      )+$this->seriesUiPosted($pid);
      // keep stored options when an older edit template does not post them
      if (!isset($_REQUEST['ui_markers'.$pid])) {
       list($old_raw, $series_ui)=$this->splitSeriesSettings($properties[$i]['SETTINGS']);
      }
          
          if (!$rec['HISTORY_DEPTH'] && !preg_match('/min/is',$raw_settings) && $series_ui['min']==='') {
           $raw_settings=($raw_settings==='') ? 'min:0' : 'min:0,'.$raw_settings;
          }
      $properties[$i]['SETTINGS']=$this->joinSeriesSettings($raw_settings, $series_ui);

      global ${'type'.$properties[$i]['ID']};
      $properties[$i]['TYPE']=trim(${'type'.$properties[$i]['ID']});

      global ${'unit'.$properties[$i]['ID']};
      $properties[$i]['UNIT']=trim(${'unit'.$properties[$i]['ID']});

      global ${'priority'.$properties[$i]['ID']};
      $properties[$i]['PRIORITY']=(int)(${'priority'.$properties[$i]['ID']});



      SQLUpdate('charts_data', $properties[$i]);
      $old_linked_object=$properties[$i]['LINKED_OBJECT'];
      $old_linked_property=$properties[$i]['LINKED_PROPERTY'];

     }
     $properties[$i]['NUM']=$i;
     list($raw_settings, $series_ui)=$this->splitSeriesSettings($properties[$i]['SETTINGS']);
     $properties[$i]['SETTINGS']=$raw_settings;
     $properties[$i]['UI_COLOR']=$series_ui['color'] ? $series_ui['color'] : '#7cb5ec';
     $properties[$i]['UI_COLOR_ON']=$series_ui['color'] ? 1 : 0;
     $properties[$i]['UI_WIDTH']=$series_ui['width'] ? $series_ui['width'] : '';
     $properties[$i]['UI_MARKERS']=$series_ui['markers'];
     $properties[$i]['UI_GRADIENT']=$series_ui['gradient'];
     $properties[$i]['UI_DECIMALS']=$series_ui['decimals'];
     $properties[$i]['UI_MIN']=$series_ui['min'];
     $properties[$i]['UI_MAX']=$series_ui['max'];
     $default_zones=array('#55BF3B', '#DDDF0D', '#DF5353');
     $zones=array();
     for($z=0;$z<3;$z++) {
      $zone=isset($series_ui['zones'][$z]) ? $series_ui['zones'][$z] : array('from'=>'', 'to'=>'', 'color'=>$default_zones[$z]);
      $zones[]=array('Z'=>$z, 'PID'=>$properties[$i]['ID'], 'ON'=>isset($series_ui['zones'][$z]) ? 1 : 0, 'FROM'=>$zone['from'], 'TO'=>$zone['to'], 'COLOR'=>$zone['color']);
     }
     $properties[$i]['ZONES']=$zones;
     $properties[$i]['UI_FIELDS']=$this->seriesUiFieldsOut($series_ui, $properties[$i]['ID']);
     foreach($this->seriesLinesOut($series_ui, $properties[$i]['ID']) as $k=>$rows) {
      $properties[$i][$k]=$rows;
     }
     // text shown in form fields: quotes and "<" must not cut the value (it would be saved cut)
     foreach (array('TITLE', 'UNIT', 'LINKED_OBJECT', 'LINKED_PROPERTY', 'SETTINGS') as $k) {
      $properties[$i][$k]=htmlspecialchars((string)$properties[$i][$k], ENT_QUOTES, 'UTF-8');
     }
   }

   $properties[count($properties)-1]['LAST']=1;

   if ($properties[0]['ID']) {
    $out['PROPERTIES']=$properties;   
   }

  }
  $chart_ui=$this->parseChartUi(is_array($rec) ? $this->chartUiValue($rec) : '');
  if (isset($rec['ID']) && $rec['ID']) {
   $gauges=SQLSelectOne("SELECT COUNT(*) AS N FROM charts_data WHERE CHART_ID=".(int)$rec['ID']." AND TYPE IN ('gauge','solidgauge')");
   $out['HAS_GAUGE']=!empty($gauges['N']) ? 1 : 0;
  }
  // option groups for special chart kinds are shown when the chart has such a series
  $has=array('gauge'=>!empty($out['HAS_GAUGE']));
  if (isset($rec['ID']) && $rec['ID']) {
   $types=SQLSelect("SELECT DISTINCT TYPE FROM charts_data WHERE CHART_ID=".(int)$rec['ID']);
   foreach($types as $t) {
    $has[$t['TYPE']]=1;
   }
  }
  $out['UI_GROUPS']=$this->chartUiGroupsOut($chart_ui, $has);
  foreach($chart_ui as $k=>$v) {
   $out['UI_'.strtoupper($k)]=$v;
  }
  foreach(array('axisc'=>'#ccd6eb', 'tickc'=>'#ccd6eb', 'labelc'=>'#666666', 'bg'=>'#ffffff', 'pbg'=>'#ffffff', 'pbg2'=>'#e6e6e6', 'gc'=>'#e6e6e6', 'ttb'=>'#f7f7f7', 'ttc'=>'#333333') as $k=>$default) {
   $out['UI_'.strtoupper($k).'_ON']=$chart_ui[$k]!='' ? 1 : 0;
   $out['UI_'.strtoupper($k)]=$chart_ui[$k]!='' ? $chart_ui[$k] : $default;
  }
  unset($rec['TYPE'], $rec['UI_OPTIONS']);
  if (is_array($rec)) {
   foreach($rec as $k=>$v) {
    if ($v && !is_array($v)) {
     $rec[$k]=htmlspecialchars($v);
    }
   }
  }
  outHash($rec, $out);

  foreach($this->getThemes() as $f) {
   $out['THEMES'][]=array('TITLE'=>$f);
  }
