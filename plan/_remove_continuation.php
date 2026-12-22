<?php
require_once '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: plan/index.php
RequirePlanEditByRecord(PLAN_TYPE_EDITION, filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$error = "";

$sql = "update plan_edition set worktime_continued = null where id = ?";
$executer = new Executer($sql, [$id]);
$error = $executer->error;

if(empty($error)) {
    $sql = "delete from plan_continuation where plan_edition_id = ?";
    $executer = new Executer($sql, [$id]);
    $error = $executer->error;
}

echo json_encode(array('error' => $error));
?>