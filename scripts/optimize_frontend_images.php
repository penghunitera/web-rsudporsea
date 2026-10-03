<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
chdir(dirname(__DIR__));
define('BASEPATH', __DIR__);
define('MY_UPLOADPATH', './assets/media/uploads/');
define('MY_UPLOADURL', '/assets/media/uploads/');
require 'application/helpers/frontend_image_helper.php';
$files = array_slice($argv, 1);
if (!$files) {
    foreach (new DirectoryIterator(MY_UPLOADPATH) as $file) {
        if ($file->isFile() && preg_match('/\.(jpe?g|png|webp)$/i', $file->getFilename())) $files[] = $file->getFilename();
    }
}
$generated = 0;
$skipped = 0;
foreach ($files as $filename) {
    if (FrontendImageGenerate($filename)) $generated++;
    else { $skipped++; fwrite(STDERR, "Skipped: ".$filename.PHP_EOL); }
}
echo "Optimized: ".$generated."; skipped: ".$skipped.PHP_EOL;
