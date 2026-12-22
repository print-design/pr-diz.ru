<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: план, резка, упаковка, бухгалтерия, отгрузка, тех. карта
RequireRole(array_merge(PLAN_VIEW_ROLES, CUTTER_USERS));

$object = filter_input(INPUT_GET, 'object');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$image = filter_input(INPUT_GET, 'image');
$stream_id = filter_input(INPUT_GET, 'stream_id', FILTER_VALIDATE_INT);
$calculation_id = filter_input(INPUT_GET, 'calculation_id', FILTER_VALIDATE_INT);
$ordinal = filter_input(INPUT_GET, 'ordinal');

// Вариант 1. object + id + image
if(!empty($object) && !empty($id) && !empty($image)):
    $sql = "";
    
    if($object == STREAM && $image == 1) {
        $sql = "select name, image2 as filename from calculation_stream where id = ?";
    }
    elseif($object == STREAM && $image == 2) {
        $sql = "select name, image1 as filename from calculation_stream where id = ?";
    }
    elseif($object == PRINTING && $image == 1) {
        $sql = "select concat(c.name, cq.id) name, cq.image2 as filename from calculation_quantity cq inner join calculation c on cq.calculation_id = c.id where cq.id = ?";
    }
    elseif($object == PRINTING && $image == 2) {
        $sql = "select concat(c.name, cq.id) name, cq.image1 as filename from calculation_quantity cq inner join calculation c on cq.calculation_id = c.id where cq.id = ?";
    }
    
    $fetcher = new Fetcher($sql, [$id]);
    
if($row = $fetcher->Fetch()):
    $name = $row['name'];
$filename = $row['filename'];

if(!empty($filename)):
$delete_file_name = '';
$target_image = null;
$target_text = "";

if($image == 1 && !empty($row['filename'])) {
    $delete_file_name = $row['name'].", без подписи заказчика";
    $target_image = 2;
    $target_text = "&gt;";
}
elseif($image == 2 && !empty ($row['filename'])) {
    $delete_file_name = $row['name'].", с подписью заказчика";
    $target_image = 1;
    $target_text = "&lt;";
}
?>
<button type="button" class="btn btn-light" style="font-size: x-large;" onclick="javascript: $('#big_image_header').text('<?= htmlentities($name) ?>'); $('#big_image_img').attr('src', '../content/<?=$object ?>/<?=$filename.'?'. time() ?>'); $('#deleted_file_name').text('<?=$delete_file_name ?>'); document.forms.delete_image_form.object.value = '<?=$object ?>'; document.forms.delete_image_form.id.value = <?=$id ?>; document.forms.delete_image_form.image.value = <?=$target_image ?>; document.forms.download_image_form.object.value = '<?=$object ?>'; document.forms.download_image_form.id.value = <?=$id ?>; document.forms.download_image_form.image.value = <?=$target_image ?>; ShowImageButtons('<?=$object ?>', <?=$id ?>, <?=$target_image ?>);"><?=$target_text ?></button>
<?php
endif;
endif;
endif;

// Вариант 2. stream_id + image
if(!empty($stream_id) && !empty($image)):
    $sql = "select name, image1, image2 from calculation_stream where id = ?";
$fetcher = new Fetcher($sql, [$stream_id]);

if($row = $fetcher->Fetch()):
    $name = $row['name'];
$filename = '';

if(!empty($row['image1']) && !empty($row['image2'])):
    if($image == 1) {
        $filename = $row['image2'];
        $target_image = 2;
        $target_text = "&gt;";
    }
    elseif($image == 2) {
        $filename = $row['image1'];
        $target_image = 1;
        $target_text = "&lt;";
    }
?>
<button type="button" class="btn btn-light" style="font-size: x-large;" onclick="javascript: $('#big_image_header').text('<?= htmlentities($name) ?>'); $('#big_image_img').attr('src', '../content/stream/<?=$filename.'?'. time() ?>'); document.forms.download_image_form.object.value = 'stream'; document.forms.download_image_form.id.value = <?=$stream_id ?>; document.forms.download_image_form.image.value = <?=$target_image ?>; ShowImageStreamButtons(<?=$stream_id ?>, <?=$target_image ?>);"><?=$target_text ?></button>
<?php
endif;
endif;
endif;

// Вариант 3. calculation_id + ordinal
if(!empty($calculation_id) && !empty($ordinal)):
    $current_ordinal = 0;
$sql = "select id, name, image1, image2 from calculation_stream where calculation_id = ? and (image1 <> '' or image2 <> '')";
$fetcher = new Fetcher($sql, [$calculation_id]);
while($row = $fetcher->Fetch()):
    $id = $row['id'];
    $name = $row['name'];
if(!empty($row['image1'])):
    $current_ordinal++;
$filename = $row['image1'];
$target_text = '...';
if($current_ordinal < $ordinal) { $target_text = "&lt;"; }
elseif($current_ordinal > $ordinal) { $target_text = "&gt;"; }
if($current_ordinal == $ordinal + 1 || $current_ordinal == $ordinal - 1):
?>
<button type="button" class="btn btn-light" style="font-size: x-large;" onclick="javascript: $('#big_image_header').text('<?= htmlentities($name) ?>'); $('#big_image_img').attr('src', '../content/stream/<?=$filename.'?'. time() ?>'); document.forms.download_image_form.object.value = 'stream'; document.forms.download_image_form.id.value = <?=$id ?>; document.forms.download_image_form.image.value = 1; ShowImageCalculationButtons(<?=$calculation_id ?>, <?=$current_ordinal ?>);"><?=$target_text ?></button>
<?php
endif;
endif;
if(!empty($row['image2'])):
    $current_ordinal++;
$filename = $row['image2'];
$target_text = "...";
if($current_ordinal < $ordinal) { $target_text = "&lt;"; }
elseif($current_ordinal > $ordinal) { $target_text = "&gt;"; }
if($current_ordinal == $ordinal + 1 || $current_ordinal == $ordinal - 1):
?>
<button type="button" class="btn btn-light" style="font-size: x-large;" onclick="javascript: $('#big_image_header').text('<?= htmlentities($name) ?>'); $('#big_image_img').attr('src', '../content/stream/<?=$filename.'?'. time() ?>'); document.forms.download_image_form.object.value = 'stream'; document.forms.download_image_form.id.value = <?=$id ?>; document.forms.download_image_form.image.value = 2; ShowImageCalculationButtons(<?=$calculation_id ?>, <?=$current_ordinal ?>);"><?=$target_text ?></button>
<?php
endif;
endif;
endwhile;

$sql = "select cq.id, concat(c.name, cq.id) name, cq.image1, cq.image2 "
        . "from calculation_quantity cq "
        . "inner join calculation c on cq.calculation_id = c.id "
        . "where c.id = ? and (image1 <> '' or image2 <> '')";
$fetcher = new Fetcher($sql, [$calculation_id]);
while($row = $fetcher->Fetch()):
    $id = $row['id'];
    $name = $row['name'];
if(!empty($row['image1'])):
    $current_ordinal++;
$filename = $row['image1'];
$target_text = '...';
if($current_ordinal < $ordinal) { $target_text = "&lt;"; }
elseif($current_ordinal > $ordinal) { $target_text = "&gt;"; }
if($current_ordinal == $ordinal + 1 || $current_ordinal == $ordinal - 1):
?>
<button type="button" class="btn btn-light" style="font-size: x-large;" onclick="javascript: $('#big_image_header').text('<?= htmlentities($name) ?>'); $('#big_image_img').attr('src', '../content/printing/<?=$filename.'?'. time() ?>'); document.forms.download_image_form.object.value = 'printing'; document.forms.download_image_form.id.value = <?=$id ?>; document.forms.download_image_form.image.value = 1; ShowImageButtons(<?=$calculation_id ?>, <?=$current_ordinal ?>);"><?=$target_text ?></button>
<?php
endif;
endif;
if(!empty($row['image2'])):
    $current_ordinal++;
$filename = $row['image2'];
$target_text = "...";
if($current_ordinal < $ordinal) { $target_text = "&lt;"; }
elseif($current_ordinal > $ordinal) { $target_text = "&gt;"; }
if($current_ordinal == $ordinal + 1 || $current_ordinal == $ordinal - 1):
?>
<button type="button" class="btn btn-light" style="font-size: x-large;" onclick="javascript: $('#big_image_header').text('<?= htmlentities($name) ?>'); $('#big_image_img').attr('src', '../content/printing/<?=$filename.'?'. time() ?>'); document.forms.download_image_form.object.value = 'printing'; document.forms.download_image_form.id.value = <?=$id ?>; document.forms.download_image_form.image.value = 2; ShowImageButtons(<?=$calculation_id ?>, <?=$current_ordinal ?>);"><?=$target_text ?></button>
<?php
endif;
endif;
endwhile;
endif;
?>
