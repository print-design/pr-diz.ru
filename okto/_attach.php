<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: okto/index.php
RequireLogin();

$user_id = GetUserId();
$sql = "select id, image, pdf from dialog_user_image where user_id = ?";
$fetcher = new Fetcher($sql, [$user_id]);
while($row = $fetcher->Fetch()):
?>
<a href="javascript: void(0);" 
   data-toggle="modal" 
   data-target="#big_image_dialog" 
   onclick="javascript: ShowImageDialog(<?=$row['id'] ?>, 1);">
    <img src="../content/dialog/mini/<?=$row['image'] ?>" style="margin-right: 10px; margin-bottom: 10px;" />
</a>
<?php endwhile; ?>
<div id="waiting_attach" class="d-none"><img src="../images/loading-cargando.gif" /></div>