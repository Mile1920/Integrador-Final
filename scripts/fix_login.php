<?php
$f = __DIR__.'/../resources/views/auth/login.blade.php';
$c = file_get_contents($f);
$c = str_replace("    <link rel=\"stylesheet\" href=\"https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css\">\n", "", $c);
file_put_contents($f, $c);
echo "done";
