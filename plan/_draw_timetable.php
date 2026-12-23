<?php
require_once './_plan_timetable.php';

// Права те же, что и на вызывающих страницах: plan/index.php
if(!CanViewPlan()) DenyAccess();
if(IsCutterSoma() && filter_input(INPUT_GET, 'work_id', FILTER_VALIDATE_INT) != WORK_CUTTING) DenyAccess();

$date_from = null;
$date_to = null;
GetDateFromDateTo(filter_input(INPUT_GET, 'from'), filter_input(INPUT_GET, 'to'), $date_from, $date_to);
$work_id = filter_input(INPUT_GET, 'work_id', FILTER_VALIDATE_INT);
$machine_id = filter_input(INPUT_GET, 'machine_id', FILTER_VALIDATE_INT);

$timetable = new PlanTimetable($work_id, $machine_id, $date_from, $date_to);
$timetable->Show();
?>