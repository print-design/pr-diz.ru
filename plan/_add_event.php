<?php
require_once '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: plan/index.php
RequirePlanEditByRecord(PLAN_TYPE_EVENT, filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT));

$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
$date = filter_input(INPUT_GET, 'date');
$shift = filter_input(INPUT_GET, 'shift');
$before = filter_input(INPUT_GET, 'before');
$error = '';

class Event {
    public $Date;
    public $Shift;
    public $Position;
}

// Определяем машину
$work_id = null;
$machine_id = null;

$sql = "select work_id, machine_id from plan_event where id = ?";
$fetcher = new Fetcher($sql, [$event_id]);
if($row = $fetcher->Fetch()) {
    $work_id = $row['work_id'];
    $machine_id = $row['machine_id'];
}

$event = new Event();
$event->Date = $date;
$event->Shift = $shift;

if(empty($before) && $before !== 0 && $before !== '0') {
    $max_edition = 0;
    $max_continuation = 0;
    $max_event = 0;
    
    $sql = "select max(ifnull(position, 0)) from plan_edition "
            . "where work_id = ? and machine_id = ? and date = ? and shift = ?";
    $fetcher = new Fetcher($sql, [$work_id, $machine_id, $date, $shift]);
    $row = $fetcher->Fetch();
    if(!$row) {
        $error = "Ошибка при определении позиции тиража";
        echo json_encode(array('error' => $error));
        exit();
    }
    $max_edition = $row[0];
    
    $sql = "select count(pc.id) "
            . "from plan_continuation pc "
            . "inner join plan_edition pe on pc.plan_edition_id = pe.id "
            . "where pe.work_id = ? and pe.machine_id = ? and pc.date = ? and pc.shift = ?";
    $fetcher = new Fetcher($sql, [$work_id, $machine_id, $date, $shift]);
    $row = $fetcher->Fetch();
    if(!$row) {
        $error = "Ошибка при определении позиции тиража";
        echo json_encode(array('error' => $error));
        exit();
    }
    $max_continuation = $row[0];
    
    $sql = "select max(ifnull(position, 0)) "
            . "from plan_event "
            . "where in_plan = 1 and work_id = ? and machine_id = ? and date = ? and shift = ?";
    $fetcher = new Fetcher($sql, [$work_id, $machine_id, $date, $shift]);
    $row = $fetcher->Fetch();
    if(!$row) {
        $error = "Ошибка при определении позиции события";
        echo json_encode(array('error' => $error));
        exit();
    }
    $max_event = $row[0];
    
    $event->Position = max($max_edition, $max_continuation, $max_event) + 1;
}
else {
    $sql = "update plan_edition set position = ifnull(position, 0) + 1 "
            . "where work_id = ? and machine_id = ? and date = ? and shift = ? "
            . "and position >= ?";
    $executer = new Executer($sql, [$work_id, $machine_id, $date, $shift, $before]);
    $error = $executer->error;
    if(!empty($error)) {
        echo json_encode(array('error' => $error));
        exit();
    }
    
    $sql = "update plan_event set position = ifnull(position, 0) + 1 "
            . "where in_plan = 1 and work_id = ? and machine_id = ? and date = ? and shift = ? "
            . "and position >= ?";
    $executer = new Executer($sql, [$work_id, $machine_id, $date, $shift, $before]);
    $error = $executer->error;
    if(!empty($error)) {
        echo json_encode(array('error' => $error));
        exit();
    }
    
    $max_edition = 0;
    $max_continuation = 0;
    $max_event = 0;
    
    $sql = "select max(ifnull(position, 0)) from plan_edition "
            . "where work_id = ? and machine_id = ? and date = ? and shift = ? "
            . "and position < ?";
    $fetcher = new Fetcher($sql, [$work_id, $machine_id, $date, $shift, $before]);
    $row = $fetcher->Fetch();
    if(!$row) {
        $error = $fetcher->error;
        echo json_encode(array('error' => $error));
        exit();
    }
    $max_edition = $row[0];
    
    $sql = "select count(pc.id) "
            . "from plan_continuation pc "
            . "inner join plan_edition pe on pc.plan_edition_id = pe.id "
            . "where pe.work_id = ? and pe.machine_id = ? and pc.date = ? and pc.shift = ?";
    $fetcher = new Fetcher($sql, [$work_id, $machine_id, $date, $shift]);
    $row = $fetcher->Fetch();
    if(!$row) {
        $error = $fetcher->error;
        echo json_encode(array('error' => $error));
        exit();
    }
    $max_continuation = $row[0];
    
    $sql = "select max(ifnull(position, 0)) from plan_event "
            . "where in_plan = 1 and work_id = ? and machine_id = ? and date = ? and shift = ? "
            . "and position < ?";
    $fetcher = new Fetcher($sql, [$work_id, $machine_id, $date, $shift, $before]);
    $row = $fetcher->Fetch();
    if(!$row) {
        $error = $fetcher->error;
        echo json_encode(array('error' => $error));
        exit();
    }
    $max_event = $row[0];
    
    $event->Position = max($max_edition, $max_continuation, $max_event) + 1;
}

$sql = "update plan_event set in_plan = 1, date = ?, shift = ?, position = ? where id = ?";
$executer = new Executer($sql, [$event->Date, $event->Shift, $event->Position, $event_id]);
$error = $executer->error;

echo json_encode(array('error' => $error));
?>