<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: improvement/index.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER_SENIOR], ROLE_NAMES[ROLE_SCHEDULER], ROLE_NAMES[ROLE_LAM_HEAD], ROLE_NAMES[ROLE_FLEXOPRINT_HEAD]));
require '../vendor/autoload.php';
use chillerlan\QRCode\QRCode;
?>
<!DOCTYPE html>
<html lang="ru">
    <body>
        <?php
        $data = $_SERVER['REQUEST_SCHEME'].'://'.$_SERVER['HTTP_HOST'].APPLICATION."/improvement/create.php";
        $qrcode = (new QRCode)->render($data);
        ?>
        <img src="<?=$qrcode ?>" alt="QR Code" />
    </body>
</html>