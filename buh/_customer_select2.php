<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: buh/index.php, buh/income.php, shipment/index.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_ACCOUNTANT], ROLE_NAMES[ROLE_MANAGER]));

$result = array();
$q = filter_input(INPUT_GET, 'q');

$sql = "select distinct id, name from customer where name like ? order by name";
$fetcher = new Fetcher($sql, ['%'.$q.'%']);

while ($row = $fetcher->Fetch()) {
    array_push($result, array('id' => $row['id'], 'text' => $row['name']));
}

echo json_encode($result);
?>