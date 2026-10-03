<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Variants are created during upload or by the CLI backfill, never on a page request.
function FrontendAssetUrl($path) {
    $file = FCPATH.$path;
    return base_url().$path.(is_file($file) ? '?v='.filemtime($file) : '');
}

function FrontendImageSource($filename) {
    if (!is_string($filename) || trim($filename) === '') return false;
    $root = realpath(MY_UPLOADPATH);
    $source = $root ? realpath($root.DIRECTORY_SEPARATOR.$filename) : false;
    if (!$source || !is_file($source) || strpos($source, $root.DIRECTORY_SEPARATOR) !== 0) return false;
    return $source;
}

function FrontendImageVariantName($filename, $width) {
    $source = FrontendImageSource($filename);
    if (!$source) return false;
    return '_optimized/'.sha1($filename.'|'.filesize($source).'|'.filemtime($source)).'-'.(int)$width.'.webp';
}

function FrontendImageUrl($filename, $width = 600) {
    if (!FrontendImageSource($filename) && defined('MY_NOIMAGEURL')) return MY_NOIMAGEURL;
    $variant = FrontendImageVariantName($filename, $width);
    if ($variant && is_file(MY_UPLOADPATH.$variant)) return MY_UPLOADURL.$variant;
    return MY_UPLOADURL.$filename;
}

function FrontendImageSrcset($filename) {
    $sources = array();
    foreach (array(768, 1600) as $width) {
        $variant = FrontendImageVariantName($filename, $width);
        if ($variant && is_file(MY_UPLOADPATH.$variant)) {
            $dimensions = @getimagesize(MY_UPLOADPATH.$variant);
            if ($dimensions) $sources[$dimensions[0]] = MY_UPLOADURL.$variant.' '.$dimensions[0].'w';
        }
    }
    return implode(', ', $sources);
}

function FrontendImageGenerate($filename) {
    $source = FrontendImageSource($filename);
    if (!$source || !function_exists('imagewebp')) return false;
    $info = @getimagesize($source);
    // Leave documents, animated GIFs and unusually large images on their original path.
    if (!$info || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, 18)) || $info[0] * $info[1] > 40000000) return false;
    $widths = array(600, 768, 1600);
    $missing = array();
    foreach ($widths as $width) {
        $name = FrontendImageVariantName($filename, $width);
        if (!is_file(MY_UPLOADPATH.$name)) $missing[$width] = MY_UPLOADPATH.$name;
    }
    if (!$missing) return true;
    $memoryLimit = ini_get('memory_limit');
    if ($memoryLimit !== '-1') {
        $unit = strtolower(substr($memoryLimit, -1));
        $limit = (int)$memoryLimit * ($unit === 'g' ? 1073741824 : ($unit === 'm' ? 1048576 : ($unit === 'k' ? 1024 : 1)));
        if ($info[0] * $info[1] * 6 + 24000000 > $limit - memory_get_usage(true)) return false;
    }
    $directory = MY_UPLOADPATH.'_optimized/';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) return false;
    if ($info[2] === IMAGETYPE_JPEG) $image = @imagecreatefromjpeg($source);
    elseif ($info[2] === IMAGETYPE_PNG) $image = @imagecreatefrompng($source);
    else $image = @imagecreatefromwebp($source);
    if (!$image) return false;
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($source);
        $orientation = isset($exif['Orientation']) ? (int)$exif['Orientation'] : 1;
        if (in_array($orientation, array(2, 4, 5, 7))) imageflip($image, IMG_FLIP_HORIZONTAL);
        $angle = in_array($orientation, array(3, 4)) ? 180 : (in_array($orientation, array(6, 7)) ? -90 : (in_array($orientation, array(5, 8)) ? 90 : 0));
        if ($angle) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated) { imagedestroy($image); $image = $rotated; }
        }
    }
    $ok = true;
    foreach ($missing as $width => $destination) {
        $targetWidth = min($width, imagesx($image));
        $targetHeight = max(1, (int)round(imagesy($image) * $targetWidth / imagesx($image)));
        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, imagesx($image), imagesy($image));
        $temporary = tempnam($directory, 'variant-');
        if (!$temporary || !imagewebp($resized, $temporary, 80) || !filesize($temporary) || !@rename($temporary, $destination)) {
            $ok = false;
            if ($temporary && is_file($temporary)) @unlink($temporary);
        } else @chmod($destination, 0644);
        imagedestroy($resized);
    }
    imagedestroy($image);
    return $ok;
}
