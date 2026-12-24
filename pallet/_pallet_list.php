<?php
// Выборка списка паллетов: общая для страницы списка (index.php) и страницы печати (print_list.php),
// чтобы на печати всегда было то же самое, что и на экране

// Условия фильтра и массив параметров для prepared statement
function BuildPalletFilter() {
    $where = "p.id in (select pr1.pallet_id from pallet_roll pr1 left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh1 on prsh1.pallet_roll_id = pr1.id where pr1.pallet_id = p.id and (prsh1.status_id is null or prsh1.status_id = ".ROLL_STATUS_FREE."))";
    
    // Значения фильтра передаются отдельным массивом параметров (prepared statement)
    $where_params = [];
    
    $film_id = filter_input(INPUT_GET, 'film_id', FILTER_VALIDATE_INT);
    if(!empty($film_id)) {
        $where .= " and f.id = ?";
        $where_params[] = $film_id;
    }
    
    $thickness = filter_input(INPUT_GET, 'thickness', FILTER_VALIDATE_INT);
    if(!empty($thickness)) {
        $where .= " and fv.thickness = ?";
        $where_params[] = $thickness;
    }
    
    $width_from = filter_input(INPUT_GET, 'width_from', FILTER_VALIDATE_INT);
    if(!empty($width_from)) {
        $where .= " and p.width >= ?";
        $where_params[] = $width_from;
    }
    
    $width_to = filter_input(INPUT_GET, 'width_to', FILTER_VALIDATE_INT);
    if(!empty($width_to)) {
        $where .= " and p.width <= ?";
        $where_params[] = $width_to;
    }
    
    $find = trim(filter_input(INPUT_GET, 'find') ?? '');
    $findhead = '';
    $findtrim = '';
    
    if(mb_strlen($find) > 0) {
        $findhead = mb_substr($find, 0, 1);
    }
    
    if(mb_strlen($find) > 1) {
        $findtrim = mb_substr($find, 1);
    }
    
    if(!empty($find)) {
        if(($findhead == 'п' || $findhead == 'П') && is_numeric($findtrim)) {
            $where .= " and p.id = ?";
            $where_params[] = $findtrim;
        }
        else {
            $where .= " and false";
        }
    }
    
    return [$where, $where_params];
}

// Общая масса паллетов
function GetPalletTotalWeight() {
    list($where, $where_params) = BuildPalletFilter();
    
    $sql = "select sum(pr.weight) total_weight "
            . "from pallet_roll pr "
            . "left join pallet p on pr.pallet_id = p.id "
            . "left join film_variation fv on p.film_variation_id = fv.id "
            . "left join film f on fv.film_id = f.id "
            . "where (((select status_id from pallet_roll_status_history where pallet_roll_id = pr.id order by id desc limit 0, 1) = ".ROLL_STATUS_FREE
            . " or (select count(id) from pallet_roll_status_history where pallet_roll_id = pr.id) = 0)"
            . ") and $where";
    
    $row = (new Fetcher($sql, $where_params))->Fetch();
    $total_weight = $row[0];
    
    return $total_weight;
}

// Общее количество паллетов
function GetPalletTotalCount() {
    list($where, $where_params) = BuildPalletFilter();
    
    $sql = "select count(p.id) "
            . "from pallet p "
            . "left join film_variation fv on p.film_variation_id = fv.id "
            . "left join film f on fv.film_id = f.id "
            . "left join supplier s on p.supplier_id = s.id "
            . "left join user u on p.storekeeper_id = u.id  "
            . "where $where";
    $fetcher = new Fetcher($sql, $where_params);
    
    if($row = $fetcher->Fetch()) {
        return $row[0];
    }
    
    return 0;
}

// Список паллетов на одной странице
function GetPalletList($skip, $take) {
    list($where, $where_params) = BuildPalletFilter();
    
    // Сортировка
    $orderby = "";
    
    if(array_key_exists('order', $_REQUEST)) {
        $orderby = "if(cast(replace(cell, ' ', '') as unsigned) > 0, 1, 0) desc, "
                . "substring(replace(cell, ' ', ''), length(cast(replace(cell, ' ', '') as unsigned)) + 1, 1) collate utf8_general_ci asc, "
                . "cast(replace(cell, ' ', '') as unsigned) asc, "
                . "trim(cell) collate utf8_general_ci asc, ";
    }
    
    // Есть фильтр или нет. (параметр page не относится к фильтру)
    // Если есть фильтр, то при сортировке открытые паллеты ставим вперёд, чтобы менеджеры сначала брали плёнку из открытых паллетов.
    $has_filter = isset($_GET['page']) ? count(array_keys($_GET)) > 1 : count(array_keys($_GET)) > 0;
    
    $sql = "select p.id, DATE_FORMAT(p.date, '%d.%m.%Y') date, f.name film, fv.thickness, fv.weight density, p.width, "
            . "(select sum(pr1.weight) from pallet_roll pr1 left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh1 on prsh1.pallet_roll_id = pr1.id where pr1.pallet_id = p.id and (prsh1.status_id is null or prsh1.status_id = ".ROLL_STATUS_FREE.")) net_weight, "
            . "(select sum(pr1.length) from pallet_roll pr1 left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh1 on prsh1.pallet_roll_id = pr1.id where pr1.pallet_id = p.id and (prsh1.status_id is null or prsh1.status_id = ".ROLL_STATUS_FREE.")) length, "
            . "s.name supplier, "
            . "(select count(pr1.id) from pallet_roll pr1 left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh1 on prsh1.pallet_roll_id = pr1.id where pr1.pallet_id = p.id and (prsh1.status_id is null or prsh1.status_id = ".ROLL_STATUS_FREE.")) rolls_number, "
            . "(select count(pr1.id) from pallet_roll pr1 left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh1 on prsh1.pallet_roll_id = pr1.id where pr1.pallet_id = p.id and prsh1.status_id <> ".ROLL_STATUS_FREE.") absent_rolls_number, "
            . "(select cell from pallet_cell_history where pallet_id = p.id order by id desc limit 0, 1) cell, "
            . "u.first_name, u.last_name, "
            . "p.comment "
            . "from pallet p "
            . "left join film_variation fv on p.film_variation_id = fv.id "
            . "left join film f on fv.film_id = f.id "
            . "left join supplier s on p.supplier_id = s.id "
            . "left join user u on p.storekeeper_id = u.id "
            . "where $where ";
    if($has_filter) {
        $sql .= "order by ".$orderby."absent_rolls_number desc, p.id desc limit ?, ?";
    }
    else {
        $sql .= "order by ".$orderby."p.id desc limit ?, ?";
    }
    return new Fetcher($sql, array_merge($where_params, [$skip, $take]));
}
?>
