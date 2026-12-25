<?php
include '../include/topscripts.php';

// Права те же, что и на вызывающих страницах: order/techmap.php
RequireRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_MANAGER]));
filter_input(INPUT_POST, 'object') == PRINTING ? RequireOwnPrinting(filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT)) : RequireOwnStream(filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT));
include '../include/myimage.php';

// Размеры загружаемых картинок
const IMAGE_MINI_HEIGHT = 0;
const IMAGE_MINI_WIDTH = 100;
const IMAGE_HEIGHT = 0;
const IMAGE_WIDTH = 0;

$result = array('error' => '', 'info' => '', 'filename' => '', 'to_plan_visible' => false);

$object = filter_input(INPUT_POST, 'object');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$image = filter_input(INPUT_POST, 'image');
$resolution = filter_input(INPUT_POST, 'resolution');

// $image используется как часть имени колонки (image1/image2, pdf1/pdf2), поэтому его нельзя
// передать через параметр prepared statement -- вместо этого проверяем по строгому списку допустимых значений
if(!in_array($image, ['1', '2'], true)) {
    $image = null;
}

if(!empty($object) && !empty($id) && !empty($image) && !empty($_FILES['file']) && !empty($_FILES['file']['tmp_name'])) {
    $myimage = null;
    $input_file = null;
    
    if($_FILES['file']['type'] == 'application/pdf') {
        // Если файл - PDF
        // Загружаем PDF-файл
        if(move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].APPLICATION."/content/$object/pdf/".$id."_".$image.".pdf")) {
            // Сохраняем его имя в базе
            $filename = $id."_".$image.".pdf";
            
            if($object == STREAM) {
                $sql = "update calculation_stream set pdf$image = ? where id = ?";
                $executer = new Executer($sql, [$filename, $id]);
                $result['error'] = $executer->error;
            }
            elseif($object == PRINTING) {
                $sql = "update calculation_quantity set pdf$image = ? where id = ?";
                $executer = new Executer($sql, [$filename, $id]);
                $result['error'] = $executer->error;
            }
            
            // Делаем из PDF картинку
            $imagick = new Imagick();
            $imagick->setResolution($resolution, $resolution);
            $imagick->readImage($_SERVER['DOCUMENT_ROOT'].APPLICATION."/content/$object/pdf/".$id."_".$image.".pdf[0]");
            $imagick->setImageFormat('jpeg');
            $imagick->setCompressionQuality(95);
            $output_file = $_SERVER['DOCUMENT_ROOT'].APPLICATION."/content/$object/pdf/".$id."_".$image.".jpeg";
            $imagick->writeImage($output_file);
            
            // Сохраняем мини-картинку
            $input_file = $output_file;
            $myimage = new MyImage($input_file);
            $file_uploaded = $myimage->ResizeAndSave($_SERVER['DOCUMENT_ROOT'].APPLICATION."/content/$object/mini/", $id."_".$image, IMAGE_MINI_WIDTH, IMAGE_MINI_HEIGHT);
            if(!$file_uploaded) {
                $result['error'] = $myimage->errorMessage ?? "Не удалось сохранить картинку.";
            }
        }
        else {
            $result['error'] = "Ошибка при загрузке PDF-файла";
            $file_uploaded = false;
        }
    }
    else {
        // Если файл - не PDF
        // Сохраняем мини-картинку
        $input_file = $_FILES['file']['tmp_name'];
        $myimage = new MyImage($input_file);
        $file_uploaded = $myimage->ResizeAndSave($_SERVER['DOCUMENT_ROOT'].APPLICATION."/content/$object/mini/", $id."_".$image, IMAGE_MINI_WIDTH, IMAGE_MINI_HEIGHT);
        if(!$file_uploaded) {
            $result['error'] = $myimage->errorMessage ?? "Не удалось сохранить картинку.";
        }
    }
    
    // Сохраняем полноразмерную картинку и вносим её имя в базу данных
    if(!empty($myimage) && !empty($input_file) && $file_uploaded) {
        $myimage = new MyImage($input_file);
        $file_uploaded = $myimage->ResizeAndSave($_SERVER['DOCUMENT_ROOT'].APPLICATION."/content/$object/", $id."_".$image, IMAGE_WIDTH, IMAGE_HEIGHT);
        if(!$file_uploaded) {
            $result['error'] = $myimage->errorMessage ?? "Не удалось сохранить картинку.";
        }
        
        $database_updated = false;
        $filename = '';
        
        if($file_uploaded && $object == PRINTING) {
            $filename = $myimage->filename;
            $sql = "update calculation_quantity set image$image = ? where id = ?";
            $executer = new Executer($sql, [$filename, $id]);
            
            if(empty($executer->error)) {
                $database_updated = true;
                $result['filename'] = $filename;
            }
            else {
                $result['error'] = $executer->error;
            }
        }
        
        if($file_uploaded && $object == STREAM) {
            $filename = $myimage->filename;
            $sql = "update calculation_stream set image$image = ? where id = ?";
            $executer = new Executer($sql, [$filename, $id]);
            
            if(empty($executer->error)) {
                $database_updated = true;
                $result['filename'] = $filename;
            }
            else {
                $result['error'] = $executer->error;
            }
        }
        
        if($database_updated) {
            // Проверяем, показывать ли кнопку "Поставить в план"
            $work_type_id = null;
            $status_id = null;
            $streams = array();
            $stream_names = array();
            $printings = array();
            
            if($object == STREAM) {
                $sql = "select c.work_type_id, (select status_id from calculation_status_history where calculation_id = c.id order by date desc limit 1) status_id "
                        . "from calculation_stream cs "
                        . "inner join calculation c on cs.calculation_id = c.id "
                        . "where cs.id = ?";
                $fetcher = new Fetcher($sql, [$id]);
                if($row = $fetcher->Fetch()) {
                    $work_type_id = $row['work_type_id'];
                    $status_id = $row['status_id'];
                }
            
                $sql = "select name, image1, image2 from calculation_stream where calculation_id = (select calculation_id from calculation_stream where id = ?)";
                $grabber = new Grabber($sql, [$id]);
                $streams = $grabber->result;
                $result['error'] = $grabber->error;
                
                foreach($streams as $stream) {
                    if(!key_exists($stream['name'], $stream_names)) {
                        $stream_names[$stream['name']] = 0;
                    }
                    
                    if(!empty($stream['image1'])) {
                        $stream_names[$stream['name']] = intval($stream_names[$stream['name']]) + 1;
                    }
                    
                    if(!empty($stream['image2'])) {
                        $stream_names[$stream['name']] = intval($stream_names[$stream['name']]) + 1;
                    }
                }
            }
            elseif($object == PRINTING) {
                $sql = "select c.work_type_id, (select status_id from calculation_status_history where calculation_id = c.id order by date desc limit 1) status_id "
                        . "from calculation_quantity cq inner join calculation c on cq.calculation_id = c.id where cq.id = ?";
                $fetcher = new Fetcher($sql, [$id]);
                if($row = $fetcher->Fetch()) {
                    $work_type_id = $row['work_type_id'];
                    $status_id = $row['status_id'];
                }
                
                $sql = "select image1, image2 from calculation_quantity where calculation_id = (select calculation_id from calculation_quantity where id = ?)";
                $grabber = new Grabber($sql, [$id]);
                $printings = $grabber->result;
                $result['error'] = $grabber->error;
            }
            
            if($status_id == ORDER_STATUS_TECHMAP && $work_type_id == WORK_TYPE_NOPRINT) {
                $result['to_plan_visible'] = true;
            }
            //elseif($status_id == ORDER_STATUS_TECHMAP && $work_type_id == WORK_TYPE_PRINT && count(array_filter($streams, function($x) { return empty($x["image1"]) && empty($x["image2"]); })) == 0) {
            //    $result['to_plan_visible'] = true;
            //}
            elseif($status_id == ORDER_STATUS_TECHMAP && $work_type_id == WORK_TYPE_PRINT && count(array_filter($stream_names, function($x) { return $x == 0; } )) == 0) {
                $result['to_plan_visible'] = true;
            }
            elseif($status_id == ORDER_STATUS_TECHMAP && $work_type_id == WORK_TYPE_SELF_ADHESIVE && count(array_filter($printings, function($x) { return empty($x["image1"]) && empty($x["image2"]); })) == 0) {
                $result['to_plan_visible'] = true;
            }
        }
    }
}
elseif(!empty($_FILES['file']) && in_array($_FILES['file']['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE))) {
    $result['error'] = "Файл слишком большой. Сервер принимает файлы до ".ini_get('upload_max_filesize').".";
}
else {
    $result['error'] = "Данные не получены.";
}

echo json_encode($result);
?>