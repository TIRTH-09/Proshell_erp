<?php
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('d:/xampp/htdocs/proshell erp/views'));
$vars = [];
foreach ($files as $file) {
    if ($file->getExtension() === 'php') {
        $content = file_get_contents($file->getRealPath());
        if (preg_match_all('/var\(--([a-zA-Z0-9-]+)/', $content, $matches)) {
            foreach ($matches[1] as $var) {
                $vars[$var] = true;
            }
        }
    }
}
$defined = [];
$css = file_get_contents('d:/xampp/htdocs/proshell erp/public/assets/css/style.css');
if (preg_match_all('/--([a-zA-Z0-9-]+):/', $css, $matches)) {
    foreach ($matches[1] as $var) {
        $defined[$var] = true;
    }
}
foreach (array_keys($vars) as $var) {
    if (!isset($defined[$var])) {
        echo "Undefined variable used: --$var\n";
    }
}
