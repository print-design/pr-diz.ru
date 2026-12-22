<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: order/create.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER]));

$machine_id = filter_input(INPUT_GET, 'machine_id', FILTER_VALIDATE_INT);

echo "<option value='' hidden='hidden'>Рапорт...</option>";

if(!empty($machine_id)) {
    $sql = "select value from raport where active = 1 and machine_id = ? order by value";
    $grabber = new Grabber($sql, [$machine_id]);
    $result = $grabber->result;
    
    foreach($result as $row) {
        $value = $row['value'];
        $raport = floatval($value);
        echo "<option value='$raport'>$raport</option>";
    }
}
?>
<option disabled="disabled">-</option>
<option value="-1">Ввести вручную...</option>