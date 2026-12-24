<?php
// Выборка списка рулонов: общая для страницы списка (index.php) и страницы печати (print_list.php),
// чтобы на печати всегда было то же самое, что и на экране

// Собирает условия фильтра отдельно для роликов на паллетах и отдельно для обычных роликов,
// вместе с массивами параметров для prepared statement
function BuildRollFilter($status_id) {
    $wherefindpallet = "prsh.status_id = ?";
    $paramspallet = [$status_id];
    
    // Для статуса "Свободный" (страница без параметров) заодно показываем ролики, у которых
    // вообще нет записи в истории статусов -- такого в норме быть не должно, но если это
    // всё-таки случится из-за ошибки в программе, такой ролик не должен потеряться из виду
    if($status_id == ROLL_STATUS_FREE) {
        $wherefindroll = "(rsh.status_id is null or rsh.status_id = ?)";
    }
    else {
        $wherefindroll = "rsh.status_id = ?";
    }
    $paramsroll = [$status_id];
    
    $film_id = filter_input(INPUT_GET, 'film_id', FILTER_VALIDATE_INT);
    if(!empty($film_id)) {
        $wherefindpallet .= " and f.id = ?";
        $paramspallet[] = $film_id;
        $wherefindroll .= " and f.id = ?";
        $paramsroll[] = $film_id;
    }
    
    $thickness = filter_input(INPUT_GET, 'thickness', FILTER_VALIDATE_INT);
    if(!empty($thickness)) {
        $wherefindpallet .= " and fv.thickness = ?";
        $paramspallet[] = $thickness;
        $wherefindroll .= " and fv.thickness = ?";
        $paramsroll[]= $thickness;
    }
    
    $width_from = filter_input(INPUT_GET, 'width_from', FILTER_VALIDATE_INT);
    if(!empty($width_from)) {
        $wherefindpallet .= " and p.width >= ?";
        $paramspallet[] = $width_from;
        $wherefindroll .= " and r.width >= ?";
        $paramsroll[] = $width_from;
    }
    
    $width_to = filter_input(INPUT_GET, 'width_to', FILTER_VALIDATE_INT);
    if(!empty($width_to)) {
        $wherefindpallet .= " and p.width <= ?";
        $paramspallet[] = $width_to;
        $wherefindroll .= " and r.width <= ?";
        $paramsroll[]= $width_to;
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
            $wherefindpallet .= " and p.id = ?";
            $paramspallet[] = $findtrim;
            $wherefindroll .= " and false";
        }
        elseif(($findhead == 'р' || $findhead == 'Р') && is_numeric($findtrim)) {
            $wherefindpallet .= " and false";
            $wherefindroll .= " and r.id = ?";
            $paramsroll[] = $findtrim;
        }
        else {
            $wherefindpallet .= " and false";
            $wherefindroll .= " and false";
        }
    }
    
    return [
        "where $wherefindpallet", 
        $paramspallet, 
        "where $wherefindroll", 
        $paramsroll,
    ];
}

// Общая масса рулонов
function GetRollTotalWeight($status) {
    list($wherefindpallet, $paramspallet, $wherefindroll, $paramsroll) = BuildRollFilter($status);
    
    $sql = "select ifnull((select sum(r.net_weight) total_weight "
            . "from roll r "
            . "left join film_variation fv on r.film_variation_id = fv.id "
            . "left join film f on fv.film_id = f.id "
            . "left join supplier s on r.supplier_id = s.id "
            . "left join (select * from roll_status_history where id in (select max(id) from roll_status_history group by roll_id)) rsh on rsh.roll_id = r.id $wherefindroll), 0)";
    if($status == ROLL_STATUS_CUT || $status == ROLL_STATUS_UTILIZED) {
        $sql .= "+ifnull((select sum(pr.weight) total_weight "
                . "from pallet_roll pr "
                . "inner join pallet p on pr.pallet_id = p.id "
                . "left join film_variation fv on p.film_variation_id = fv.id "
                . "left join film f on fv.film_id = f.id "
                . "left join supplier s on p.supplier_id = s.id "
                . "left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh on prsh.pallet_roll_id = pr.id $wherefindpallet), 0)";
    }
    
    $total_weight = 0;
    
    if($status == ROLL_STATUS_CUT || $status == ROLL_STATUS_UTILIZED) {
        $row = (new Fetcher($sql, array_merge($paramsroll, $paramspallet)))->Fetch();
        $total_weight = $row[0];
    }
    else {
        $row = (new Fetcher($sql, $paramsroll))->Fetch();
        $total_weight = $row[0];
    }
    
    return $total_weight;
}

// Общее количество рулонов
function GetRollTotalCount($status) {
    list($wherefindpallet, $paramspallet, $wherefindroll, $paramsroll) = BuildRollFilter($status);
    
    $sql = "select (select count(r.id) total_count "
            . "from roll r "
            . "left join film_variation fv on r.film_variation_id = fv.id "
            . "left join film f on fv.film_id = f.id "
            . "left join supplier s on r.supplier_id = s.id "
            . "left join (select * from roll_status_history where id in (select max(id) from roll_status_history group by roll_id)) rsh on rsh.roll_id = r.id "
            . "left join (select * from roll_cell_history where id in (select max(id) from roll_cell_history group by roll_id)) rch on rch.roll_id = r.id $wherefindroll)";
    if($status == ROLL_STATUS_CUT || $status == ROLL_STATUS_UTILIZED) {
        $sql .= "+(select count(pr.id) total_count "
                . "from pallet_roll pr "
                . "inner join pallet p on pr.pallet_id = p.id "
                . "left join film_variation fv on p.film_variation_id = fv.id "
                . "left join film f on fv.film_id = f.id "
                . "left join supplier s on p.supplier_id = s.id "
                . "left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh on prsh.pallet_roll_id = pr.id "
                . "left join (select * from pallet_cell_history where id in (select max(id) from pallet_cell_history group by pallet_id)) pch on pch.pallet_id = p.id $wherefindpallet)";
    }
    
    if($status == ROLL_STATUS_CUT || $status == ROLL_STATUS_UTILIZED) {
        $row = (new Fetcher($sql, array_merge($paramsroll, $paramspallet)))->Fetch();
        $total_count = $row[0];
    }
    else {
        $row = (new Fetcher($sql, $paramsroll))->Fetch();
        $total_count = $row[0];
    }
    
    return $total_count;
}

// Список рулонов на одной странице
function GetRollList($status, $skip, $take) {
    list($wherefindpallet, $paramspallet, $wherefindroll, $paramsroll) = BuildRollFilter($status);
    
    // Сортировка
    // Сортировка -- только по столбцам из белого списка: имя столбца нельзя передать
    // через "?", поэтому значение из адреса в запрос напрямую не подставляется
    $order_columns = ['cell' => 'trim(cell)'];
    
    $orderby = "";
    
    if(!empty($order_columns[filter_input(INPUT_GET, 'order')])) {
        $order_param = filter_input(INPUT_GET, 'order');
    
        if($order_param == 'cell') {
            $orderby = "if(cast(replace(cell, ' ', '') as unsigned) > 0, 1, 0) desc, "
                    . "substring(replace(cell, ' ', ''), length(cast(replace(cell, ' ', '') as unsigned)) + 1, 1) collate utf8_general_ci asc, "
                    . "cast(replace(cell, ' ', '') as unsigned) asc, "
                    . "trim(cell) collate utf8_general_ci asc, ";
        }
        else {
            $orderby = $order_columns[$order_param].", ";
        }
    }
    
    $sql = "select 'roll' type, r.id id, 0 pallet_id, 0 ordinal, rsh.date timestamp, DATE_FORMAT(rsh.date, '%d.%m.%Y') date, f.name film, "
            . "r.width width, fv.thickness thickness, fv.weight density, rch.cell, r.net_weight net_weight, r.length length, "
            . "s.name supplier, rsh.status_id status_id, rsh.date status_date, r.comment comment "
            . "from roll r "
            . "left join film_variation fv on r.film_variation_id = fv.id "
            . "left join film f on fv.film_id = f.id "
            . "left join supplier s on r.supplier_id = s.id "
            . "left join (select * from roll_status_history where id in (select max(id) from roll_status_history group by roll_id)) rsh on rsh.roll_id = r.id "
            . "left join (select * from roll_cell_history where id in (select max(id) from roll_cell_history group by roll_id)) rch on rch.roll_id = r.id $wherefindroll ";
    if($status == ROLL_STATUS_CUT || $status == ROLL_STATUS_UTILIZED) {
        $sql .= " union select 'pallet_roll' type, pr.id id, pr.pallet_id pallet_id, pr.ordinal ordinal, prsh.date timestamp, DATE_FORMAT(prsh.date, '%d.%m.%Y') date, f.name film, "
                . "p.width width, fv.thickness thickness, fv.weight density, pch.cell cell, pr.weight net_weight, pr.length length, "
                . "s.name supplier, prsh.status_id status_id, prsh.date status_date, p.comment comment "
                . "from pallet_roll pr "
                . "inner join pallet p on pr.pallet_id = p.id "
                . "left join film_variation fv on p.film_variation_id = fv.id "
                . "left join film f on fv.film_id = f.id "
                . "left join supplier s on p.supplier_id = s.id "
                . "left join (select * from pallet_roll_status_history where id in (select max(id) from pallet_roll_status_history group by pallet_roll_id)) prsh on prsh.pallet_roll_id = pr.id "
                . "left join (select * from pallet_cell_history where id in (select max(id) from pallet_cell_history group by pallet_id)) pch on pch.pallet_id = p.id $wherefindpallet ";
    }
    
    $list_params = [];
    
    if($status == ROLL_STATUS_CUT || $status == ROLL_STATUS_UTILIZED) {
        $list_params = array_merge($paramsroll, $paramspallet);
    }
    else {
        $list_params = $paramsroll;
    }
    
    if($status == ROLL_STATUS_CUT || $status == ROLL_STATUS_UTILIZED) {
        $sql .= "order by ".$orderby."status_date desc, id desc limit ?, ?";
    }
    else {
        $sql .= "order by ".$orderby."id desc limit ?, ?";
    }
    
    array_push($list_params, $skip, $take);
    
    return new Fetcher($sql, $list_params);
}
?>
