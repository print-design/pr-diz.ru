<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: order/techmap.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER], ROLE_NAMES[ROLE_LAM_HEAD], ROLE_NAMES[ROLE_FLEXOPRINT_HEAD]));
RequireOwnCalculation(filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$i = filter_input(INPUT_GET, 'i');
$value = filter_input(INPUT_GET, 'value') ?? '';

// $i используется как часть имени колонки (color_run2_1 .. color_run2_4), поэтому его нельзя
// передать через параметр prepared statement -- вместо этого проверяем по строгому списку допустимых значений
if(!in_array($i, ['1', '2', '3', '4'], true)) {
    $i = null;
}

$result = "";

$sql = "update calculation set color_run2_$i = ? where id = ?";
$executer = new Executer($sql, [$value, $id]);
$error_message = $executer->error;

if(empty($error_message)) {
    $sql = "select color_run2_$i from calculation where id = ?";
    $fetcher = new Fetcher($sql, [$id]);
    if($row = $fetcher->Fetch()) {
        $result = $row[0];
    }
    else {
        $result = "Ошибка при редактировании пантона второго прогона";
    }
}
else {
    $result = $error_message;
}

echo $result;
?>