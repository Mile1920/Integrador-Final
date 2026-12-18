<?php
$f = __DIR__.'/../resources/views/layouts/app.blade.php';
$c = file_get_contents($f);
$c = str_replace("    <link href=\"https://fonts.googleapis.com/css?family=Roboto:300,400,500,700|Roboto+Slab:400,700|Material+Icons\" rel=\"stylesheet\">\n", "    <link href=\"{{ asset('css/fonts.css') }}\" rel=\"stylesheet\">\n", $c);
$c = str_replace("    <link href=\"https://maxcdn.bootstrapcdn.com/font-awesome/latest/css/font-awesome.min.css\" rel=\"stylesheet\">\n", "", $c);
file_put_contents($f, $c);
echo "done";
