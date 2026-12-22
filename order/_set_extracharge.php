<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: order/details.php, order/create.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER], ROLE_NAMES[ROLE_LAM_HEAD], ROLE_NAMES[ROLE_FLEXOPRINT_HEAD]));
RequireOwnCalculation(filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));
include './calculation.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$extracharge = filter_input(INPUT_GET, 'extracharge');
$result = array();

if(empty($id)) {
    $result['error'] = "Не указан ID расчёта";
}
elseif($extracharge === null || $extracharge === '') {
    $result['error'] = "Не указан размер наценки";
}
else {
    $sql = "update calculation set extracharge = ? where id = ?";
    $executer = new Executer($sql, [$extracharge, $id]);
    $error_message = $executer->error;
    
    $shipping_cost = 0;
    $shipping_cost_per_unit = 0;
    $income = 0;
    $income_per_unit = 0;
    
    if(empty($error_message)) {
        $calculation = CalculationBase::Create($id);
        
        if($calculation instanceof CalculationBase) {
            $shipping_cost = $calculation->shipping_cost;
            $shipping_cost_per_unit = $calculation->shipping_cost_per_unit;
            $income = $calculation->income;
            $income_per_unit = $calculation->income_per_unit;
        }
        else {
            $error_message = $calculation;
        }
    }
    
    if(empty($error_message)) {
        $sql = "update calculation_result set shipping_cost = ?, shipping_cost_per_unit = ?, income = ?, income_per_unit = ? where calculation_id = ?";
        $executer = new Executer($sql, [$shipping_cost, $shipping_cost_per_unit, $income, $income_per_unit, $id]);
        $error_message = $executer->error;
    }
    
    if(empty($error_message)) {
        $sql = "select shipping_cost, shipping_cost_per_unit, income, income_per_unit, income_cliche, income_knife from calculation_result where calculation_id = ? order by id desc limit 1";
        $fetcher = new Fetcher($sql, [$id]);
        $error_message = $fetcher->error;
        
        if($row = $fetcher->Fetch()) {
            $result['shipping_cost_per_unit'] = DisplayNumber(floatval($row['shipping_cost_per_unit']), 3);
            $result['input_shipping_cost_per_unit'] = round(floatval($row['shipping_cost_per_unit'] ?? 0), 3);
            $result['shipping_cost'] = DisplayNumber(floatval($row['shipping_cost']), 0);
            $result['income_per_unit'] = DisplayNumber(floatval($row['income_per_unit']), 3);
            $result['income'] = DisplayNumber(floatval($row['income']), 0);
            $result['income_total'] = DisplayNumber(round(floatval($row['income'] ?? 0), 0) + round(floatval($row['income_cliche'] ?? 0), 0) + round(floatval($row['income_knife'] ?? 0), 0), 0);
        }
    }
    
    $result['error'] = $error_message;
}

echo json_encode($result);
?>