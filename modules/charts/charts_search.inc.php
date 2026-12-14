<?php
/*
* @version 0.1 (wizard)
*/
 global $session;
  if ($this->owner->name=='panel') {
   $out['CONTROLPANEL']=1;
  }
  $qry="1";
  // search filters
  // QUERY READY
  global $save_qry;
  if ($save_qry) {
   $qry=$session->data['charts_qry'];
  } else {
   $session->data['charts_qry']=$qry;
  }
  if (!$qry) $qry="1";
  $out['IMPORTED']=(int)gr('imported') ? (int)gr('imported') : '';
  $out['IMPORT_ERROR']=gr('import_error') ? 1 : '';
  $sortby_charts="ID DESC";
  $out['SORTBY']=$sortby_charts;
  // SEARCH RESULTS
  $res=SQLSelect("SELECT * FROM charts WHERE $qry ORDER BY ".$sortby_charts);
  if ($res[0]['ID']) {
   //paging($res, 100, $out); // search result paging
   $total=count($res);
   for($i=0;$i<$total;$i++) {
    // some action for every record if required
    if (substr(trim((string)$res[$i]['TYPE']), 0, 1) == '{') {
     $res[$i]['TYPE']='';
    }
    // titles are shown as text, not as markup
    foreach (array('TITLE', 'SUBTITLE', 'TYPE') as $k) {
     $res[$i][$k]=htmlspecialchars((string)$res[$i][$k], ENT_QUOTES, 'UTF-8');
    }
   }
   $out['RESULT']=$res;
  }
