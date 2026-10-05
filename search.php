<?php
$lines = file('d:/xampp/htdocs/proshell erp/public/assets/css/style.css');
foreach($lines as $i => $line) {
    if (strpos($line, 'btn-primary') !== false || strpos($line, 'bg-surface') !== false) {
        echo ($i+1) . ': ' . trim($line) . "\n";
    }
}
