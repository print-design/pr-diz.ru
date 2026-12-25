<?php
class MyImage {
    public function __construct($_sourceFile) {
        $this->sourcefile = $_sourceFile;
        $this->filename = basename($this->sourcefile);
        
        $this->image_size = @getimagesize($this->sourcefile);
        
        if(empty($this->image_size)) {
            $this->errorMessage = "Этот формат картинки не поддерживается. Сохраните её как JPG, PNG или PDF.";
            return;
        }
        
        $this->width = $this->image_size[0];
        $this->height = $this->image_size[1];
        $this->extension = image_type_to_extension($this->image_size[2]);
    }
    
    private $sourcefile;
    private $image_size;
    public $errorMessage;
    public $filename;
    public $width;
    public $height;
    public $extension;


    public function ResizeAndSave($targetFolder, $name, $max_width, $max_height) {
        $result = false;
        
        if(!empty($this->errorMessage)) {
            return false;
        }
        
        // getimagesize возвращает тип картинки в виде IMAGETYPE_..., а не IMG_...
        // (для JPG и GIF эти числа совпадают, а для PNG, BMP и WEBP - нет)
        $image_type = $this->image_size[2];
        
        if(!in_array($image_type, array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_BMP, IMAGETYPE_WBMP, IMAGETYPE_WEBP))) {
            $this->errorMessage = "Этот формат картинки не поддерживается. Сохраните её как JPG, PNG или PDF.";
            return false;
        }
        
        $this->filename = $name.$this->extension;
        
        $dest_height = 0;
        $dest_width = 0;
        
        if((empty($max_height) || $max_height >= $this->height) && (empty($max_width) || $max_width >= $this->width)) {
            $dest_width = $this->width;
            $dest_height = $this->height;
        }
        
        if(empty($max_height) && !empty($max_width)) {
            $dest_width = $max_width;
            $dest_height = round($this->height * $max_width / $this->width);
        }
                        
        if(!empty($max_height) && empty($max_width)) {
            $dest_height = $max_height;
            $dest_width = round($this->width * $max_height / $this->height);
        }
                        
        if(!empty($max_height) && !empty($max_width)) {
            $dest_width = $max_width;
            $dest_height = round($this->height * $max_width / $this->width);
            
            if($dest_height > $max_height) {
                $dest_height = $max_height;
                $dest_width = round($this->width * $max_height / $this->height);
            }
        }
                        
        // Уменьшать не надо - сохраняем файл как есть, без потери качества и без расхода памяти
        $as_is = $dest_width == $this->width && $dest_height == $this->height;
        
        if(!$as_is && !$this->EnsureMemory($dest_width, $dest_height)) {
            return false;
        }
        
        while (file_exists($targetFolder.$this->filename)) {
            if(!unlink($targetFolder.$this->filename)) {
                $this->errorMessage = "Не удалось заменить старую картинку на сервере.";
                return false;
            }
        }
        
        if($as_is) {
            $result = copy($this->sourcefile, $targetFolder.$this->filename);
        }
        else {
            $src_image = false;
            
            switch ($image_type) {
                case IMAGETYPE_JPEG:
                    $src_image = @imagecreatefromjpeg($this->sourcefile);
                    break;
                case IMAGETYPE_PNG:
                    $src_image = @imagecreatefrompng($this->sourcefile);
                    break;
                case IMAGETYPE_GIF:
                    $src_image = @imagecreatefromgif($this->sourcefile);
                    break;
                case IMAGETYPE_BMP:
                    $src_image = @imagecreatefrombmp($this->sourcefile);
                    break;
                case IMAGETYPE_WBMP:
                    $src_image = @imagecreatefromwbmp($this->sourcefile);
                    break;
                case IMAGETYPE_WEBP:
                    $src_image = @imagecreatefromwebp($this->sourcefile);
                    break;
            }
            
            if($src_image === false) {
                $this->errorMessage = "Не удалось прочитать картинку. Возможно, файл повреждён.";
                return false;
            }
            
            // Белый фон, чтобы прозрачные места не стали чёрными
            $dest_image = imagecreatetruecolor($dest_width, $dest_height);
            imagefill($dest_image, 0, 0, imagecolorallocate($dest_image, 255, 255, 255));
            imagecopyresampled($dest_image, $src_image, 0, 0, 0, 0, $dest_width, $dest_height, $this->width, $this->height);
            
            switch ($image_type) {
                case IMAGETYPE_JPEG:
                    $result = imagejpeg($dest_image, $targetFolder.$this->filename);
                    break;
                case IMAGETYPE_PNG:
                    $result = imagepng($dest_image, $targetFolder.$this->filename);
                    break;
                case IMAGETYPE_GIF:
                    $result = imagegif($dest_image, $targetFolder.$this->filename);
                    break;
                case IMAGETYPE_BMP:
                    $result = imagebmp($dest_image, $targetFolder.$this->filename);
                    break;
                case IMAGETYPE_WBMP:
                    $result = imagewbmp($dest_image, $targetFolder.$this->filename);
                    break;
                case IMAGETYPE_WEBP:
                    $result = imagewebp($dest_image, $targetFolder.$this->filename);
                    break;
            }
        }
        
        if(!$result) {
            $this->errorMessage = "Не удалось сохранить картинку на сервере.";
            return false;
        }
        
        $this->image_size = getimagesize($targetFolder. $this->filename);
        $this->width = $this->image_size[0];
        $this->height = $this->image_size[1];
        
        return $result;
    }
    
    // Раскрытая картинка занимает 4 байта на каждую точку, независимо от размера файла.
    // Если выделенной памяти мало, просим больше, а если не дают - возвращаем понятную ошибку вместо обрыва.
    private function EnsureMemory($dest_width, $dest_height) {
        $limit = trim(ini_get('memory_limit'));
        
        if(intval($limit) <= 0) {
            return true;
        }
        
        $units = array('k' => 1024, 'm' => 1024 * 1024, 'g' => 1024 * 1024 * 1024);
        $limit_bytes = intval($limit) * ($units[strtolower(substr($limit, -1))] ?? 1);
        $need_bytes = memory_get_usage(true) + intval(($this->width * $this->height + $dest_width * $dest_height) * 4 * 1.1) + 16 * 1024 * 1024;
        
        if($need_bytes <= $limit_bytes || (function_exists('ini_set') && @ini_set('memory_limit', (string) $need_bytes) !== false)) {
            return true;
        }
        
        $this->errorMessage = "Картинка слишком большая: ".$this->width." x ".$this->height." точек. Уменьшите её или сохраните как PDF.";
        return false;
    }
}
?>