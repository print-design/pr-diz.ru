<?php
require_once '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: plan/index.php
RequirePlanEditByRecord(PLAN_TYPE_EVENT, filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT));

$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
$error = '';

$sql = "update plan_event set in_plan = 0, date = null, shift = null, position = null where id = ?";
$executer = new Executer($sql, [$event_id]);
$error = $executer->error;

echo json_encode(array('error' => $error));
?>