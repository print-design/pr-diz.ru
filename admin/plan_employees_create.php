<?php
include '../include/topscripts.php';

// Авторизация
if(!IsInRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_SCHEDULER], ROLE_NAMES[ROLE_LAM_HEAD]))) {
    include '../include/_unauthorized.php';
}

// Валидация формы
$form_valid = true;
$error_message = '';

$role_id_valid = '';
$first_name_valid = '';
$last_name_valid = '';
$phone_valid = '';

// Обработка отправки формы
if(null !== filter_input(INPUT_POST, 'employee_create_submit')) {
    $role_id = filter_input(INPUT_POST, 'role_id', FILTER_VALIDATE_INT);
    if(empty($role_id)) {
        $role_id_valid = ISINVALID;
        $form_valid = false;
    }
    
    // Планировщик не добавляет ламинаторщиков и резчиков, начальник участка ламинации и резки добавляет только их
    $is_lam_or_cut = in_array($role_id, array(PLAN_ROLE_LAMINATE, PLAN_ROLE_CUT));
    
    if((IsInRole(ROLE_NAMES[ROLE_SCHEDULER]) && $is_lam_or_cut) || (IsInRole(ROLE_NAMES[ROLE_LAM_HEAD]) && !$is_lam_or_cut)) {
        $role_id_valid = ISINVALID;
        $form_valid = false;
    }
    
    $first_name = filter_input(INPUT_POST, 'first_name');
    if(empty($first_name)) {
        $first_name_valid = ISINVALID;
        $form_valid = false;
    }
    
    $last_name = filter_input(INPUT_POST, 'last_name');
    if(empty($last_name)) {
        $last_name_valid = ISINVALID;
        $form_valid = false;
    }
    
    $phone = filter_input(INPUT_POST, 'phone');
    if(empty($phone)) {
        $phone_valid = ISINVALID;
        $form_valid = false;
    }
    
    if($form_valid) {
        $sql = "insert into plan_employee (first_name, last_name, role_id, phone) values (?, ?, ?, ?)";
        $executer = new Executer($sql, [$first_name, $last_name, $role_id, $phone]);
        $error_message = $executer->error;
        
        if(empty($error_message)) {
            header('Location: plan_employees.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
    <head>
        <?php
        include '../include/head.php';
        ?>
    </head>
    <body>
        <?php
        include './header.php';
        ?>
        <div class="container-fluid">
            <?php
            include 'subheader_plan.php';
            
            if(!empty($error_message)) {
               echo "<div class='alert alert-danger'>$error_message</div>";
            }
            ?>
            <a class="btn btn-light backlink" href="plan_employees.php">Назад</a>
            <div style="width: 387px;">
                <h1 style="font-size: 24px; font-weight: 600;">Добавление сотрудника</h1>
                <form method="post">
                    <input type="hidden" name="<?= CSRF_TOKEN ?>" value="<?= $_SESSION[CSRF_TOKEN] ?>" />
                    <div class="form-group">
                        <select id="role_id" name="role_id" class="form-control" required="required">
                            <option value="" hidden="hidden">ВЫБЕРИТЕ ДОЛЖНОСТЬ</option>
                            <?php
                            foreach(PLAN_ROLES as $role):
                                $selected = '';
                                if(filter_input(INPUT_POST, 'role_id', FILTER_VALIDATE_INT) == $role) $selected = " selected='selected'";
                            if(!(IsInRole(ROLE_NAMES[ROLE_SCHEDULER]) && ($role == PLAN_ROLE_LAMINATE || $role == PLAN_ROLE_CUT)) 
                                    && !(IsInRole(ROLE_NAMES[ROLE_LAM_HEAD]) && $role != PLAN_ROLE_LAMINATE && $role != PLAN_ROLE_CUT)):
                            ?>
                            <option value="<?=$role ?>"<?=$selected ?>><?=PLAN_ROLE_NAMES[$role] ?></option>
                            <?php
                            endif;
                            endforeach;
                            ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label for="first_name">Имя</label>
                            <input type="text" id="first_name" name="first_name" class="form-control<?=$first_name_valid ?>" value="<?= filter_input(INPUT_POST, 'first_name') ?>" required="required" autocomplete="off" />
                            <div class="invalid-feedback">Имя обязательно</div>
                        </div>
                        <div class="col-6 form-group">
                            <label for="last_name">Фамилия</label>
                            <input type="text" id="last_name" name="last_name" class="form-control<?=$last_name_valid ?>" value="<?= filter_input(INPUT_POST, 'last_name') ?>" required="required" autocomplete="off" />
                            <div class="invalid-feedback">Фамилия обязательно</div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label for="phone">Телефон</label>
                            <input type="tel" id="phone" name="phone" class="form-control<?=$phone_valid ?>" value="<?= filter_input(INPUT_POST, 'phone') ?>" required="required" autocomplete="off" />
                            <div class="invalid-feedback">Телефон обязательно</div>
                        </div>
                    </div>
                    <div class="form-group" style="padding-top: 24px;">
                        <button type="submit" class="btn btn-dark" id="employee_create_submit" name="employee_create_submit">Создать</button>
                    </div>
                </form>
            </div>
        </div>
        <?php
        include '../include/footer.php';
        ?>
    </body>
</html>