<?php
$f = 'resources/views/layouts/app.blade.php';
$c = file_get_contents($f);
$old = "    <link href=\"{{ asset('css/style.css') }}\" rel=\"stylesheet\">";
$new = "    <link href=\"{{ asset('css/fonts.css') }}\" rel=\"stylesheet\">\n    <link href=\"{{ asset('css/design-tokens.css') }}\" rel=\"stylesheet\">\n    <link href=\"{{ asset('css/style.css') }}\" rel=\"stylesheet\">";
if (strpos($c, $old) !== false) {
    $c = str_replace($old, $new, $c);
    file_put_contents($f, $c);
    echo "ok\n";
} else {
    echo "no\n";
}
