<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: admin/laminator_roller.php, admin/raport.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER_SENIOR]));

$type = filter_input(INPUT_GET, 'type');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if($type == "laminator_roller" && !empty($id)) {
    $sql = "update norm_laminator_roller set active = not active where id = ?";
    $executer = new Executer($sql, [$id]);
    if(!empty($executer->error)) {
        exit("-1");
    }
    else {
        $sql = "select active from norm_laminator_roller where id = ?";
        $fetcher = new Fetcher($sql, [$id]);
        if($row = $fetcher->Fetch()) {
            exit(strval($row[0]));
        }
        else {
            exit("-1");
        }
    }
}

if($type == "raport" && !empty($id)) {
    $sql = "update raport set active = not active where id = ?";
    $executer = new Executer($sql, [$id]);
    if(!empty($executer->error)) {
        exit("-1");
    }
    else {
        $sql = "select active from raport where id = ?";
        $fetcher = new Fetcher($sql, [$id]);
        if($row = $fetcher->Fetch()) {
            exit(strval($row[0]));
        }
        else {
            exit("-1");
        }
    }
}
?>