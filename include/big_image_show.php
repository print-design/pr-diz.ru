<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: план, резка, упаковка, бухгалтерия, отгрузка, тех. карта
RequireRole(array_merge(PLAN_VIEW_ROLES, CUTTER_USERS));

$object = filter_input(INPUT_GET, 'object');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$image = filter_input(INPUT_GET, 'image');

$stream_id = filter_input(INPUT_GET, 'stream_id', FILTER_VALIDATE_INT);
$calculation_id = filter_input(INPUT_GET, 'calculation_id', FILTER_VALIDATE_INT);

$result = array( 'error' => '' );

// Вариант 1. object + id + image
if(!empty($object) && !empty($id) && !empty($image) && in_array($image, ['1', '2'])) {
    $sql = "";
    
    if($object == STREAM) {
        $sql = "select name, image$image "
                . "from calculation_stream "
                . "where id = ?";
    }
    elseif($object == PRINTING) {
        $sql = "select concat(c.name, cq.id) name, cq.image$image "
                . "from calculation_quantity cq "
                . "inner join calculation c on cq.calculation_id = c.id "
                . "where cq.id = ?";
    }
    
    $fetcher = new Fetcher($sql, [$id]);
    if($row = $fetcher->Fetch()) {
        $result["name"] = html_entity_decode($row["name"]);
        $result["filename"] = $row["image$image"];
        $result["delete_file_name"] = html_entity_decode($row['name']).", ".($image == 1 ? "с подписью заказчика" : "без подписи заказчика");
    }
}

// Вариант 2. stream_id
if(!empty($stream_id)) {
    $sql = "select name, image1, image2 from calculation_stream where id = ?";
    $fetcher = new Fetcher($sql, [$stream_id]);
    if($row = $fetcher->Fetch()) {
        $result["name"] = html_entity_decode($row["name"]);
        if(!empty($row['image1'])) {
            $result["filename"] = $row["image1"];
            $result["image"] = 1;
        }
        elseif(!empty ($row['image2'])) {
            $result["filename"] = $row["image2"];
            $result["image"] = 2;
        }
    }
}

// Вариант 3. calculation_id
if(!empty($calculation_id)) {
    $result['name'] = '';
    $result['filename'] = '';
    $result['object'] = '';
    $result['id'] = null;
    $result['image'] = null;
    
    $sql = "select id, name, image1, image2 from calculation_stream where calculation_id = ? and (image1 <> '' or image2 <> '')";
    $fetcher = new Fetcher($sql, [$calculation_id]);
    while (($row = $fetcher->Fetch()) && empty($result['name'])) {
        $result['name'] = html_entity_decode($row['name']);
        $result['id'] = $row['id'];
        $result['object'] = STREAM;
        if(!empty($row['image1'])) {
            $result['filename'] = $row['image1'];
            $result['image'] = 1;
        }
        elseif(!empty ($row['image2'])) {
            $result['filename'] = $row['image2'];
            $result['image'] = 2;
        }
    }
    
    if(empty($result['name']) || empty($result['filename']) || empty($result['object']) || empty($result['id']) || empty($result['image'])) {
        $sql = "select cq.id, concat(c.name, cq.id) name, cq.image1, cq.image2 "
                . "from calculation_quantity cq "
                . "inner join calculation c on cq.calculation_id = c.id "
                . "where c.id = ? and (image1 <> '' or image2 <> '')";
        $fetcher = new Fetcher($sql, [$calculation_id]);
        while (($row = $fetcher->Fetch()) && empty($result['name'])) {
            $result['name'] = html_entity_decode($row['name']);
            $result['id'] = $row['id'];
            $result['object'] = PRINTING;
            if(!empty($row['image1'])) {
                $result['filename'] = $row['image1'];
                $result['image'] = 1;
            }
            elseif(!empty ($row['image2'])) {
                $result['filename'] = $row['image2'];
                $result['image'] = 2;
            }
        }
    }
}

echo json_encode($result);
?>