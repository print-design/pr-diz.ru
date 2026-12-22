<?php
require_once '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: plan/index.php
RequirePlanEdit(filter_input(INPUT_GET, 'work_id', FILTER_VALIDATE_INT));

$calculation_id = filter_input(INPUT_GET, 'calculation_id', FILTER_VALIDATE_INT);
$lamination = filter_input(INPUT_GET, 'lamination');
$run2 = filter_input(INPUT_GET, 'run2');
$work_id = filter_input(INPUT_GET, 'work_id', FILTER_VALIDATE_INT);
$error = '';

// Получаем данные по расчёту.
$work_type_id = 0;
$has_lamination = false;
$two_laminations = false;

$sql = "select work_type_id, lamination1_film_variation_id, lamination1_individual_film_name, lamination2_film_variation_id, lamination2_individual_film_name from calculation where id = ?";
$fetcher = new Fetcher($sql, [$calculation_id]);
if($row = $fetcher->Fetch()) {
    $work_type_id = $row['work_type_id'];
    
    if(!empty($row['lamination1_film_variation_id']) || !empty($row['lamination1_individual_film_name'])) {
        $has_lamination = true;
    }
    
    if(!empty($row['lamination2_film_variation_id']) || !empty($row['lamination2_individual_film_name'])) {
        $two_laminations = true;
    }
}

// Если этот же заказ стоит в плане в последующих разделах,
// запрещаем удалять его из плана.
if(empty($error) && $work_id == WORK_PRINTING) {
    $in_lamination = 0;
    $in_cutting = 0;
    
    $sql = "select count(id) from plan_edition where calculation_id = ? and work_id = ?";
    $fetcher = new Fetcher($sql, [$calculation_id, WORK_LAMINATION]);
    if($row = $fetcher->Fetch()) {
        $in_lamination = $row[0];
    }
    
    $sql = "select count(id) from plan_edition where calculation_id = ? and work_id = ?";
    $fetcher = new Fetcher($sql, [$calculation_id, WORK_CUTTING]);
    if($row = $fetcher->Fetch()) {
        $in_cutting = $row[0];
    }
    
    if($in_lamination > 0 && $in_cutting == 0) {
        $error = "Этот заказ стоит в плане в ламинации.";
    }
    elseif($in_cutting > 0 && $in_lamination == 0) {
        $error = "Этот заказ стоит в плане в резке.";
    }
    elseif($in_lamination > 0 || $in_cutting > 0) {
        $error = "Этот заказ стоит в плане в ламинации и в резке.";
    }
}
elseif (empty ($error) && $work_id == WORK_LAMINATION) {
    $in_cutting = 0;
    
    $sql = "select count(id) from plan_edition where calculation_id = ? and work_id = ?";
    $fetcher = new Fetcher($sql, [$calculation_id, WORK_CUTTING]);
    if($row = $fetcher->Fetch()) {
        $in_cutting = $row[0];
    }
    
    if($in_cutting > 0) {
        $error = "Этот заказ стоит в плане в резке.";
    }
}

// Узнаём последний статус.
$status_id = 0;

$sql = "select status_id from calculation_status_history where calculation_id = ? order by id desc limit 1";
$fetcher = new Fetcher($sql, [$calculation_id]);
if($row = $fetcher->Fetch()) {
    $status_id = $row[0];
}

// Проверяем, можно ли удалять последний статус.
// Последний статус нельзя удалять в следующих случаях:
// 1. Тип работы "резка", а последний статус "В плане ламинации".
// 2. Тип работы "ламинация", а последний статус "В плане печати".
// 3. Тип работы "печать", а последний статус "Ждём постановки в план".

$remove_status_allowed = true;

if($work_id == WORK_CUTTING && $status_id == ORDER_STATUS_PLAN_LAMINATE) {
    $remove_status_allowed = false;
}

if($work_id == WORK_LAMINATION && $status_id == ORDER_STATUS_PLAN_PRINT) {
    $remove_status_allowed = false;
}

if($work_id == WORK_PRINTING && $status_id == ORDER_STATUS_CONFIRMED) {
    $remove_status_allowed = false;
}

// Удаляем заказ из плана.
if(empty($error)) {
    $sql = "delete from plan_edition where calculation_id = ? and lamination = ? and run2 = ? and work_id = ?";
    $executer = new Executer($sql, [$calculation_id, $lamination, $run2, $work_id]);
    $error = $executer->error;
}

// Удаляем последний статус
if(empty($error) && $remove_status_allowed) {
    $error = RemoveCalculationStatus($calculation_id, $status_id);
    
    // Если последний статус - "Снято с резки", то удаляем статус "Приладка на резке" и статус "Режется",
    // потому что с этими статусами заказы не ставятся на очередь в план.
    if(empty($error) && $status_id == ORDER_STATUS_CUT_REMOVED) {
        $error = RemoveCalculationStatus($calculation_id, ORDER_STATUS_CUT_PRILADKA);
        $error = RemoveCalculationStatus($calculation_id, ORDER_STATUS_CUTTING);
    }
}

// Устанавливаем расчёт в начало списка очереди
if(empty($error)) {
    $sql = "update calculation set queue_top = 1 where id = ?";
    $executer = new Executer($sql, [$calculation_id]);
    $error = $executer->error;
}

echo json_encode(array('error' => $error));
?>