<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: order/details.php, order/create.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER], ROLE_NAMES[ROLE_LAM_HEAD], ROLE_NAMES[ROLE_FLEXOPRINT_HEAD]));
RequireOwnCalculation(filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT));
include './calculation.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$shipping_cost_per_unit = filter_input(INPUT_GET, 'shipping_cost_per_unit');
$result = array();

if(empty($id)) {
    $result['error'] = "Не указан ID расчёта";
}
elseif($shipping_cost_per_unit === null || $shipping_cost_per_unit === '') {
    $result['error'] = "Не указана отгрузочная стоимость за единицу";
}
else {
    $sql = "update calculation_result set shipping_cost_per_unit = ? where calculation_id = ?";
    $executer = new Executer($sql, [$shipping_cost_per_unit, $id]);
    $error_message = $executer->error;
    
    if(empty($error_message)) {
        $sql = "update calculation c inner join calculation_result cr on c.id = cr.calculation_id set c.extracharge = (((cr.shipping_cost_per_unit * (select sum(quantity) from calculation_quantity where calculation_id = ?)) - cr.cost) / cr.cost) * 100 where c.id = ? and c.work_type_id = ".WORK_TYPE_SELF_ADHESIVE;
        $executer = new Executer($sql, [$id, $id]);
        $error_message = $executer->error;
    }
    
    if(empty ($error_message)) {
        $sql = "update calculation c inner join calculation_result cr on c.id = cr.calculation_id set c.extracharge = (((cr.shipping_cost_per_unit * c.quantity) - cr.cost) / cr.cost) * 100 where c.id = ? and c.work_type_id <> ".WORK_TYPE_SELF_ADHESIVE;
        $executer = new Executer($sql, [$id]);
        $error_message = $executer->error;
    }
    
    $shipping_cost = 0;
    $income = 0;
    $income_per_unit = 0;
    
    if(empty($error_message)) {
        $calculation = CalculationBase::Create($id);
        
        if($calculation instanceof CalculationBase) {
            $shipping_cost = $calculation->shipping_cost;
            $income = $calculation->income;
            $income_per_unit = $calculation->income_per_unit;
        }
        else {
            $error_message = $calculation;
        }
    }
    
    if(empty($error_message)) {
        $sql = "update calculation_result set shipping_cost = ?, income = ?, income_per_unit = ? where calculation_id = ?";
        $executer = new Executer($sql, [$shipping_cost, $income, $income_per_unit, $id]);
        $error_message = $executer->error;
    }
    
    if(empty($error_message)) {
        $sql = "select c.extracharge, cr.shipping_cost, cr.shipping_cost_per_unit, cr.income, cr.income_per_unit, cr.income_cliche, cr.income_knife from calculation_result cr inner join calculation c on cr.calculation_id = c.id where c.id = ?";
        $fetcher = new Fetcher($sql, [$id]);
        $error_message = $fetcher->error;
        
        // Значения shipping_cost, income, income_total дополнительно корректируем, чтобы не было "разницы в 1 рубль"
        if($row = $fetcher->Fetch()) {
            $result['extracharge'] = $row['extracharge'];
            $result['shipping_cost_per_unit'] = DisplayNumber(floatval($row['shipping_cost_per_unit']), 3);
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