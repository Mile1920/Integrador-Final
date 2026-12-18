<?php
$f = 'resources/views/layouts/app.blade.php';
$c = file_get_contents($f);
$old = "    <script src=\"{{ asset('js/theme-toggle.js') }}\"></script>";
$new = "    <script src=\"{{ asset('js/theme-global.js') }}\"></script>";
$c = str_replace($old, $new, $c);
file_put_contents($f, $c);
echo "ok\n";
