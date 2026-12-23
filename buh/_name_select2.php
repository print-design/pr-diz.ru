<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: buh/index.php, buh/income.php, shipment/index.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_ACCOUNTANT], ROLE_NAMES[ROLE_MANAGER]));

$result = array();
$q = filter_input(INPUT_GET, 'q');
$customer = filter_input(INPUT_GET, 'customer', FILTER_VALIDATE_INT);

$filter = '';
$params = ['%'.$q.'%'];

// Обычный менеджер видит только свои заказы
if(IsInRole(ROLE_NAMES[ROLE_MANAGER]) && !IsInRole(ROLE_NAMES[ROLE_MANAGER_SENIOR])) {
    $filter .= " and manager_id = ?";
    array_push($params, GetUserId());
}

if(!empty($customer)) {
    $filter .= " and customer_id = ?";
    array_push($params, $customer);
}

$sql = "select distinct trim(name) from calculation where name like ?$filter order by name";
$fetcher = new Fetcher($sql, $params);

while($row = $fetcher->Fetch()) {
    array_push($result, array('id' => $row[0], 'text' => $row[0]));
}

echo json_encode($result);
?>