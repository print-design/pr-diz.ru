<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: cut/take.php, cut/taken.php, cut/finished.php, pack/details.php
RequireRole(array_merge(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_SCHEDULER], ROLE_NAMES[ROLE_LAM_HEAD], ROLE_NAMES[ROLE_FLEXOPRINT_HEAD], ROLE_NAMES[ROLE_PACKER]), CUTTER_USERS));

if(null !== filter_input(INPUT_POST, 'edit_not_take_stream_submit')) {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $weight = filter_input(INPUT_POST, 'weight');
    $location = filter_input(INPUT_POST, 'php_self');
    $location_get = array();
    
    foreach($_POST as $key => $value) {
        if(mb_substr($key, 0, 4) == 'get_' && mb_strlen($key) > 4) {
            $location_get[mb_substr($key, 4)] = $value;
        }
    }
    
    unset($location_get['stream_id']);
    unset($location_get['take_stream_id']);
    unset($location_get['take_id']);
    unset($location_get['invalid_take']);
    unset($location_get['invalid_not_take']);
    unset($location_get['error_message']);
    $location_get['not_take_stream_id'] = $id;
    
    if(empty($weight)) {
        $sql = "delete from calculation_not_take_stream where id = ?";
        $executer = new Executer($sql, [$id]);
        $error_message = $executer->error;
        
        if(empty($error_message)) {
            unset($location_get['not_take_stream_id']);
            $location_get['invalid_not_take'] = 1;
            header('Location: '.$location."?". http_build_query($location_get).'#not_take');
            exit();
        }
    }
    
    $sql = "select weight, length from calculation_not_take_stream where id = ?";
    $fetcher = new Fetcher($sql, [$id]);
    
    if($row = $fetcher->Fetch()) {
        $old_weight = $row['weight'];
        $old_length = $row['length'];
        
        $length = $weight * $old_length / $old_weight;
        
        $sql = "update calculation_not_take_stream set weight = ?, length = ? where id = ?";
        $executer = new Executer($sql, [$weight, $length, $id]);
        $error_message = $executer->error;
        
        if(empty($error_message)) {
            header('Location: '.$location."?". http_build_query($location_get).'#not_take');
        }
        else {
            header('Location: '.APPLICATION.'/cut/');
        }
    }
    else {
        header('Location: '.APPLICATION.'/cut/');
    }
}
?>