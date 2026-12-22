<?php
require_once '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: plan/index.php
RequirePlanEditByRecord(filter_input(INPUT_GET, 'plan_type'), filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));

$planType = filter_input(INPUT_GET, 'plan_type');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$text = filter_input(INPUT_GET, 'text') ?? '';
$error = '';
$result = '';

$sql_update = '';
$sql_select = '';

switch ($planType) {
    case PLAN_TYPE_EVENT:
        $sql_update = "update plan_event set comment = ? where id = ?";
        $sql_select = "select comment from plan_event where id = ?";
        break;
    case PLAN_TYPE_EDITION:
        $sql_update = "update plan_edition set comment = ? where id = ?";
        $sql_select = "select comment from plan_edition where id = ?";
        break;
    case PLAN_TYPE_CONTINUATION:
        $sql_update = "update plan_continuation set comment = ? where id = ?";
        $sql_select = "select comment from plan_continuation where id = ?";
        break;
}

$executer = new Executer($sql_update, [$text, $id]);
$error = $executer->error;

if(empty($error)) {
    $fetcher = new Fetcher($sql_select, [$id]);
    if($row = $fetcher->Fetch()) {
        $result = $row[0];
    }
    else {
        $result = "Ошибка при чтении комментария из базы";
    }
}
else {
    $result = $error;
}

echo $result;
?>