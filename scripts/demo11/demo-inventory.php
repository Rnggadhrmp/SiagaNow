<?php
$root=realpath(sys_get_temp_dir().'/siaganow-demo11');
if(!$root||trim(file_get_contents($root.'/.siaganow-demo11-owned'))!=='siaganow-demo11'||!is_file($root.'/demo.sqlite')){exit(1);}
$db=new PDO('sqlite:'.$root.'/demo.sqlite');
$db->exec('PRAGMA query_only=1');
foreach(['users','family_groups','family_members','shelters','disaster_reports','report_ai_analyses','news_articles','risk_assessments','flood_alert_events','flood_alert_event_reads','ai_camera_sources'] as $table){echo $table.': '.$db->query("SELECT COUNT(*) FROM $table")->fetchColumn().PHP_EOL;}
echo json_encode($db->query('SELECT id, status, verified_at FROM shelters ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)).PHP_EOL;
echo json_encode($db->query('SELECT id, name FROM ai_camera_sources')->fetchAll(PDO::FETCH_ASSOC)).PHP_EOL;
