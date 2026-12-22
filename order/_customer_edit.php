<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: order/index.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER]));

$sql = "";
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$person = filter_input(INPUT_GET, 'person');

if(null !== $id && null !== $person) {
    $sql = "update customer set person = ? where id = ?";
    $executer = new Executer($sql, [$person, $id]);
    $error_message = $executer->error;
    
    if(empty($error_message)) {
        echo $person;
    }
    else {
        echo "ERROR";
    }
}

$phone = filter_input(INPUT_GET, 'phone');
$extension = filter_input(INPUT_GET, 'extension');

if(null !== $id && null !== $phone) {
    $sql = "update customer set phone = ?, extension = ? where id = ?";
    $executer = new Executer($sql, [$phone, $extension, $id]);
    $error_message = $executer->error;
    
    if(empty($error_message)) {
        echo json_encode(array("phone" => $phone, "extension" => $extension));
    }
    else {
        echo json_encode(array("phone" => "ERROR", "extension" => ""));
    }
}

$email = filter_input(INPUT_GET, 'email');

if(null !== $id && null !== $email) {
    $sql = "update customer set email = ? where id = ?";
    $executer = new Executer($sql, [$email, $id]);
    $error_message = $executer->error;
    
    if(empty($error_message)) {
        echo $email;
    }
    else {
        echo "ERROR";
    }
}

$manager_id = filter_input(INPUT_GET, 'manager_id', FILTER_VALIDATE_INT);

if(null !== $id && null !== $manager_id) {
    $sql = "update customer set manager_id = ? where id = ?";
    $executer = new Executer($sql, [$manager_id, $id]);
    $error_message = $executer->error;
    
    if(empty($error_message)) {
        $sql = "select last_name, first_name from user where id = ?";
        $fetcher = new Fetcher($sql, [$manager_id]);
        if($row = $fetcher->Fetch()) {
            echo json_encode(array("id" => $manager_id, "last_name" => $row['last_name'], "first_name" => $row['first_name']));
        }
        else {
            echo json_encode(array("id" => 0, "last_name" => "ERROR", "first_name" => ""));
        }
    }
    else {
        echo json_encode(array("id" => 0, "last_name" => "ERROR", "first_name" => ""));
    }
}
?>