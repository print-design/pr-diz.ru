<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: admin/plan_employees.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER_SENIOR], ROLE_NAMES[ROLE_SCHEDULER], ROLE_NAMES[ROLE_LAM_HEAD]));

if(null !== filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) && null !== filter_input(INPUT_GET, 'active')) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $active = filter_input(INPUT_GET, 'active') === 'true' ? 1 : 0;
    
    // Планировщик не изменяет ламинаторщиков и резчиков, начальник участка ламинации и резки изменяет только их
    $row = (new Fetcher("select role_id from plan_employee where id = ?", [$id]))->Fetch();
    $is_lam_or_cut = $row && in_array($row['role_id'], array(PLAN_ROLE_LAMINATE, PLAN_ROLE_CUT));
    
    if((IsInRole(ROLE_NAMES[ROLE_SCHEDULER]) && $is_lam_or_cut) || (IsInRole(ROLE_NAMES[ROLE_LAM_HEAD]) && !$is_lam_or_cut)) {
        DenyAccess();
    }
    
    $sql = "update plan_employee set active = ? where id = ?";
    $executer = new Executer($sql, [$active, $id]);
    $error_message = $executer->error;
    
    if(!empty($error_message)) {
        echo $error_message;
    }
}
?>