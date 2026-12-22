<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: план, заказы, резка, упаковка, бухгалтерия, отгрузка
RequireRole(array_merge(PLAN_VIEW_ROLES, CUTTER_USERS));

// Отображение статуса заказа
function ShowOrderStatus($status_id, $length_cut, $weight_cut, $quantity_sum, $quantity, $unit, $raport, $length, $gap_raport, $status_comment) {
    include '../include/order_status_index.php';
}

$calculation_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$str_name = '';
$str_customer = '';
$str_nn = '';
$str_date = '';
$status_id = 0;
$status_comment = '';

$length_cut = 0;
$weight_cut = 0;
$quantity_sum = 0;
$quantity = 0;
$unit = '';
$raport = 0;
$length = 0;
$gap_raport = 0;

$sql = "select c.name, c.date, c.customer_id, c.quantity, c.unit, c.raport, c.length, cus.name customer, "
        . "(select count(id) from calculation where customer_id = c.customer_id and id <= c.id) num_for_customer, "
        . "(select status_id from calculation_status_history where calculation_id = c.id order by date desc limit 1) status_id, "
        . "(select comment from calculation_status_history where calculation_id = c.id order by date desc limit 1) status_comment, "
        . "ifnull((select sum(length) from calculation_take_stream where calculation_take_id in (select id from calculation_take where calculation_id = c.id)), 0) "
        . "+ ifnull((select sum(length) from calculation_not_take_stream where calculation_stream_id in (select id from calculation_stream where calculation_id = c.id)), 0) length_cut, "
        . "ifnull((select sum(weight) from calculation_take_stream where calculation_take_id in (select id from calculation_take where calculation_id = c.id)), 0) "
        . "+ ifnull((select sum(weight) from calculation_not_take_stream where calculation_stream_id in (select id from calculation_stream where calculation_id = c.id)), 0) weight_cut, "
        . "(select sum(quantity) from calculation_quantity where calculation_id = c.id) quantity_sum, "
        . "(select gap_raport from norm_gap where date <= c.date order by id desc limit 1) as gap_raport "
        . "from calculation c "
        . "inner join customer cus on c.customer_id = cus.id "
        . "where c.id = ?";
$fetcher = new Fetcher($sql, [$calculation_id]);
if($row = $fetcher->Fetch()) {
    $str_name = $row['name'];
    $str_customer = $row['customer'];
    $str_nn = $row['customer_id'].'_'.$row['num_for_customer'];
    $str_date = DateTime::createFromFormat('Y-m-d H:i:s', $row['date'])->format('d.m.Y');
    $status_id = $row['status_id'];
    $status_comment = $row['status_comment'];
    
    $length_cut = $row['length_cut'];
    $weight_cut = $row['weight_cut'];
    $quantity_sum = $row['quantity_sum'];
    $quantity = $row['quantity'];
    $unit = $row['unit'];
    $raport = $row['raport'];
    $length = $row['length'];
    $gap_raport = $row['gap_raport'];
}
?>
<div style="font-size: large; font-weight: bold; margin-bottom: 3px;"><?=$str_name ?></div>
<div style="font-weight: bold; margin-bottom: 3px;"><?=$str_customer ?></div>
<div style="margin-bottom: 5px;">№<?=$str_nn ?> от <?=$str_date ?></div>
<div style="margin-bottom: 20px;"><?= ShowOrderStatus($status_id, $length_cut, $weight_cut, $quantity_sum, $quantity, $unit, $raport, $length, $gap_raport, $status_comment) ?></div>

<?php
$sql = "select pe.work_id, pe.machine_id, pe.date, pe.shift, pe1.last_name "
        . "from plan_edition pe "
        . "left join plan_workshift1 pw on pw.work_id = pe.work_id and pw.machine_id = pe.machine_id and pw.date = pe.date and pw.shift = pe.shift "
        . "left join plan_employee pe1 on pw.employee1_id = pe1.id "
        . "where pe.calculation_id = ?";

$grabber = new Grabber($sql, [$calculation_id]);
$plan_editions = $grabber->result;

$editions_by_work = array();

foreach($plan_editions as $plan_edition) {
    switch ($plan_edition['work_id']) {
        case WORK_PRINTING:
            $editions_by_work[ORDER_STATUS_PLAN_PRINT] = $plan_edition['last_name'].' '.PRINTER_NAMES[$plan_edition['machine_id']].' '.(DateTime::createFromFormat('Y-m-d', $plan_edition['date'])->format('d.m.Y')).' '.SHIFT_NAMES[$plan_edition['shift']];
            break;
        case WORK_LAMINATION:
            $editions_by_work[ORDER_STATUS_PLAN_LAMINATE] = $plan_edition['last_name'].' '.LAMINATOR_NAMES[$plan_edition['machine_id']].' '.(DateTime::createFromFormat('Y-m-d', $plan_edition['date'])->format('d.m.Y')).' '.SHIFT_NAMES[$plan_edition['shift']];
            break;
        case WORK_CUTTING:
            $editions_by_work[ORDER_STATUS_PLAN_CUT] = $plan_edition['last_name'].' '.CUTTER_NAMES[$plan_edition['machine_id']].' '.(DateTime::createFromFormat('Y-m-d', $plan_edition['date'])->format('d.m.Y')).' '.SHIFT_NAMES[$plan_edition['shift']];
            break;
    }
}

$order_statuses = array_merge(array_reverse(ORDER_STATUSES_END), array_reverse(ORDER_STATUSES_IN_PRODUCTION), array_reverse(ORDER_STATUSES_IN_WORK), array_reverse(ORDER_STATUSES_CALCULATED), array_reverse(ORDER_STATUSES_BEGIN));
$order_statuses_dictionary = array();
$i = 0;

foreach($order_statuses as $order_status) {
    $order_statuses_dictionary[$order_status] = ++$i;
}

foreach($order_statuses as $order_status):
    if($order_statuses_dictionary[$order_status] < $order_statuses_dictionary[$status_id] 
            && !in_array($order_status, array(ORDER_STATUS_CUT_REMOVED, ORDER_STATUS_REJECTED, ORDER_STATUS_TRASH))):
?>
<div style="color: #AAAAAA;">
    <div style="display: inline-block; text-align: center; width: 25px; line-height: 10px; vertical-align: top;">
        <i class="far fa-circle"></i><br />
        <div style="display: inline-block; border: solid 1px #AAAAAA; height: 10px; width: 2px;"></div>
    </div>
    <div style="display: inline-block; vertical-align: top; line-height: 15px;"><?= ORDER_STATUS_NAMES[$order_status] ?></div>
</div>
<?php
endif;
endforeach;

$sql = "select status_id, date from calculation_status_history where calculation_id = ? order by id desc";
$fetcher = new Fetcher($sql, [$calculation_id]);
while($row = $fetcher->Fetch()):
?>
<div>
    <div style="display: inline-block; text-align: center; width: 25px; line-height: 10px; vertical-align: text-top;">
        <i class="fas fa-circle" style="color: <?= ORDER_STATUS_COLORS[$row['status_id']] ?>;"></i><br />
        <div style="display: inline-block; border: solid 1px #AAAAAA; height: 25px; width: 2px;"></div>
    </div>
    <div style="display: inline-block; vertical-align: top;">
        <?= $row['status_id'] == $status_id ? '<strong>'.ORDER_STATUS_NAMES[$row['status_id']].'</strong>' : ORDER_STATUS_NAMES[$row['status_id']] ?>
        <span style="font-size: smaller; font-style: italic;"><?= key_exists($row['status_id'], $editions_by_work) ? " ".$editions_by_work[$row['status_id']] : "" ?></span>
        <div style="font-size: smaller;"><?=DateTime::createFromFormat('Y-m-d H:i:s', $row['date'])->format('d.m.Y, H:i') ?></div>
    </div>
</div>
<?php endwhile; ?>
<div style="color: #000000;">
    <div style="display: inline-block; text-align: center; width: 25px; line-height: 10px; vertical-align: top;">
        <i class="fas fa-arrow-up"></i>
    </div>
</div>