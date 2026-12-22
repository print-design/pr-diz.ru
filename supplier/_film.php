<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: roll/new.php, pallet/new.php, cutter/
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_STOREKEEPER], ROLE_NAMES[ROLE_MANAGER_SENIOR], ROLE_NAMES[ROLE_CUTTER]));

$supplier_id = filter_input(INPUT_GET, 'supplier_id', FILTER_VALIDATE_INT);
if(!empty($supplier_id)) {
    $fetcher = (new Fetcher("select name from supplier where id = ?", [$supplier_id]));
    $row = $fetcher->Fetch();
    $supplier_name = $row['name'];
    echo "<option value='' hidden='hidden' selected='selected'>Выберите марку от $supplier_name</option>";
    
    $film_brands = (new Grabber("select id, name from film where id in (select film_id from film_variation where id in (select film_variation_id from supplier_film_variation where supplier_id = ?)) order by name", [$supplier_id]))->result;
    
    foreach ($film_brands as $film_brand) {
        $id = $film_brand['id'];
        $name = $film_brand['name'];
        echo "<option value='$id'>$name</option>";
    }
}
?>