<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: order/details.php, order/create.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER], ROLE_NAMES[ROLE_LAM_HEAD], ROLE_NAMES[ROLE_FLEXOPRINT_HEAD]));
RequireOwnCalculation(filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));
include './calculation.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$cliche_in_price = filter_input(INPUT_GET, 'cliche_in_price');
$customer_pays_for_cliche = filter_input(INPUT_GET, 'customer_pays_for_cliche');
$result = array();

if(empty($id)) {
    $result['error'] = "Не указан ID расчёта";
}
elseif($cliche_in_price === null || $cliche_in_price === '') {
    $result['error'] = "Не указан параметр Включить ПФ в себестоимость";
}
elseif($customer_pays_for_cliche === null || $customer_pays_for_cliche === '') {
    $result['error'] = "Не указан параметр Заказчик платит за ПФ";
}
else {
    $sql = "update calculation set cliche_in_price = ?, customer_pays_for_cliche = ? where id = ?";
    $executer = new Executer($sql, [$cliche_in_price, $customer_pays_for_cliche, $id]);
    $error_message = $executer->error;
    
    $cost = 0;
    $cost_per_unit = 0;
    $shipping_cost = 0;
    $shipping_cost_per_unit = 0;
    $income = 0;
    $income_per_unit = 0;
    $shipping_cliche_cost = 0;
    $income_cliche = 0;
    
    if(empty($error_message)) {
        $calculation = CalculationBase::Create($id);
        
        if($calculation instanceof CalculationBase) {
            $cost = $calculation->cost;
            $cost_per_unit = $calculation->cost_per_unit;
            $shipping_cost = $calculation->shipping_cost;
            $shipping_cost_per_unit = $calculation->shipping_cost_per_unit;
            $income = $calculation->income;
            $income_per_unit = $calculation->income_per_unit;
            $shipping_cliche_cost = $calculation->shipping_cliche_cost;
            $income_cliche = $calculation->income_cliche;
        }
        else {
            $error_message = $calculation;
        }
    }
    
    if(empty($error_message)) {
        $sql = "update calculation_result set cost = ?, cost_per_unit = ?, shipping_cost = ?, shipping_cost_per_unit = ?, income = ?, income_per_unit = ?, shipping_cliche_cost = ?, income_cliche = ? where calculation_id = ?";
        $executer = new Executer($sql, [$cost, $cost_per_unit, $shipping_cost, $shipping_cost_per_unit, $income, $income_per_unit, $shipping_cliche_cost, $income_cliche, $id]);
        $error_message = $executer->error;
    }
    
    if(empty($error_message)) {
        $sql = "select c.cliche_in_price, c.customer_pays_for_cliche, c.extracharge, "
                . "cr.cost, cr.cost_per_unit, cr.shipping_cost, cr.shipping_cost_per_unit, cr.income, cr.income_per_unit, cr.shipping_cliche_cost, cr.income_cliche, cr.income_knife "
                . "from calculation c inner join calculation_result cr on cr.calculation_id = c.id "
                . "where c.id = ? "
                . "order by c.id desc limit 1";
        $fetcher = new Fetcher($sql, [$id]);
        $error_message = $fetcher->error;
        
        if($row = $fetcher->Fetch()) {
            $result['cliche_in_price'] = $row['cliche_in_price'];
            $result['customer_pays_for_cliche'] = $row['customer_pays_for_cliche'];
            $result['extracharge'] = $row['extracharge'];
            $result['cost'] = DisplayNumber(floatval($row['cost']), 0);
            $result['cost_per_unit'] = DisplayNumber(floatval($row['cost_per_unit']), 3);
            $result['shipping_cost'] = DisplayNumber(floatval($row['shipping_cost']), 0);
            $result['shipping_cost_per_unit'] = DisplayNumber(floatval($row['shipping_cost_per_unit']), 3);
            $result['input_shipping_cost_per_unit'] = round(floatval($row['shipping_cost_per_unit'] ?? 0), 3);
            $result['income'] = DisplayNumber(floatval($row['income']), 0);
            $result['income_per_unit'] = DisplayNumber(floatval($row['income_per_unit']), 3);
            $result['shipping_cliche_cost'] = DisplayNumber(floatval($row['shipping_cliche_cost']), 0);
            $result['input_shipping_cliche_cost'] = round(floatval($row['shipping_cliche_cost'] ?? 0), 0);
            $result['income_cliche'] = DisplayNumber(floatval($row['income_cliche']), 0);
            $result['income_total'] = DisplayNumber(round(floatval($row['income'] ?? 0), 0) + round(floatval($row['income_cliche'] ?? 0), 0) + round(floatval($row['income_knife'] ?? 0), 0), 0);
        }
    }
    
    $result['error'] = $error_message;
}
            
echo json_encode($result);
?>