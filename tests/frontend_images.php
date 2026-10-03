<?php
// Run: php tests/frontend_images.php
define('BASEPATH', __DIR__);
$directory = sys_get_temp_dir().'/frontend-images-'.uniqid('', true).'/';
mkdir($directory);
define('MY_UPLOADPATH', $directory);
define('MY_UPLOADURL', '/uploads/');
define('MY_NOIMAGEURL', '/placeholder.png');
require dirname(__DIR__).'/application/helpers/frontend_image_helper.php';
function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
try {
    $image = imagecreatetruecolor(1200, 800);
    imagefill($image, 0, 0, imagecolorallocate($image, 45, 120, 85));
    imagejpeg($image, $directory.'photo.jpg', 95);
    imagedestroy($image);
    $original = hash_file('sha256', $directory.'photo.jpg');
    check(FrontendImageUrl('photo.jpg') === '/uploads/photo.jpg', 'Missing variants must fall back to the original.');
    check(FrontendImageGenerate('photo.jpg'), 'Uploaded JPEG must generate variants.');
    $variant = $directory.FrontendImageVariantName('photo.jpg', 600);
    $size = getimagesize($variant);
    check($size[0] === 600 && $size[1] === 400, 'Thumbnail must preserve aspect ratio.');
    check(hash_file('sha256', $directory.'photo.jpg') === $original, 'Original must remain byte-for-byte intact.');
    check(strpos(FrontendImageSrcset('photo.jpg'), '1200w') !== false, 'Responsive descriptors must use the actual width without upscaling.');
    check(FrontendImageGenerate('photo.jpg'), 'Repeated backfill must be safe.');
    $image = imagecreatetruecolor(120, 80);
    imagefill($image, 0, 0, imagecolorallocate($image, 0, 0, 240));
    imagefilledrectangle($image, 0, 0, 59, 39, imagecolorallocate($image, 240, 0, 0));
    imagejpeg($image, $directory.'oriented.jpg', 100);
    imagedestroy($image);
    $jpeg = file_get_contents($directory.'oriented.jpg');
    $exif = "Exif\0\0II".pack('vVv', 42, 8, 1).pack('vvVvvV', 0x0112, 3, 1, 5, 0, 0);
    file_put_contents($directory.'oriented.jpg', substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif)+2).$exif.substr($jpeg, 2));
    check(FrontendImageGenerate('oriented.jpg'), 'Phone photos with EXIF orientation must generate variants.');
    $image = imagecreatefromwebp($directory.FrontendImageVariantName('oriented.jpg', 600));
    check(imagesx($image) === 80 && imagesy($image) === 120, 'EXIF rotation must preserve upright dimensions.');
    $pixel = imagecolorat($image, 10, 10);
    check((($pixel >> 16) & 255) > ($pixel & 255), 'Mirrored EXIF orientation must keep the correct corner.');
    imagedestroy($image);
    file_put_contents($directory.'document.pdf', '%PDF-1.4');
    check(!FrontendImageGenerate('document.pdf'), 'Documents must not be converted.');
    check(FrontendImageUrl('document.pdf') === '/uploads/document.pdf', 'Document URLs must stay usable.');
    check(FrontendImageSource('../outside.jpg') === false, 'Source lookup must stay inside the upload directory.');
    check(FrontendImageSource('') === false && !FrontendImageGenerate('missing.jpg'), 'Empty and missing uploads must be handled safely.');
    check(FrontendImageUrl('missing.jpg') === '/placeholder.png', 'Missing image records must show a placeholder.');
    $image = imagecreatetruecolor(100, 100);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagepng($image, $directory.'transparent.png');
    imagedestroy($image);
    check(FrontendImageGenerate('transparent.png'), 'PNG uploads must generate variants.');
    $image = imagecreatefromwebp($directory.FrontendImageVariantName('transparent.png', 600));
    check(((imagecolorat($image, 0, 0) >> 24) & 127) === 127, 'Transparent PNG pixels must remain transparent.');
    imagedestroy($image);
    echo "PASS: originals, dimensions, EXIF orientation, responsive widths, fallback, documents, paths, repeat backfill and transparency.\n";
} finally {
    foreach (glob($directory.'_optimized/*') as $file) unlink($file);
    if (is_dir($directory.'_optimized')) rmdir($directory.'_optimized');
    foreach (glob($directory.'*') as $file) unlink($file);
    rmdir($directory);
}
