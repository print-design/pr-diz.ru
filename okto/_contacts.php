<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: okto/index.php
RequireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$me = GetUserId();
$sql = "select u.id, u.last_name, u.first_name, "
        . "(select count(id) from dialog where user_id_from = u.id and user_id_to = ? and viewed = 0) unviewed "
        . "from user u where u.active = 1 and u.id <> ? "
        . "order by u.last_name, u.first_name";
$fetcher = new Fetcher($sql, [$me, $me]);
while($row = $fetcher->Fetch()):
    $button_class = (!empty($id) && $row['id'] == $id) ? "btn-dark" : "btn-light";
?>
<button type="button" class="btn <?= $button_class ?> w-100 mt-1 mb-1 btn_contact" style="text-align: left;" data-id="<?=$row['id'] ?>" onclick="javascript: ChooseContact($(this), <?=$row['id'] ?>);">
    <div class="d-flex justify-content-between">
        <div><?=$row['last_name'].' '.$row['first_name'] ?></div>
        <div><?=($row['unviewed'] > 0 ? $row['unviewed'] : '') ?></div>
    </div>
</button>
<?php endwhile; ?>