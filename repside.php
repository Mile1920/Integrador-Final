<?php
$f = 'resources/views/layouts/material-sidebar.blade.php';
$c = file_get_contents($f);
$c = str_replace('<img src="{{ asset(\'img/Monitoreo.png\') }}" alt="" class="icon-img">', '<span class="sidebar-icon">@include(\'partials.ui.icon-dashboard\')</span>', $c);
$c = str_replace('<img src="{{ asset(\'img/Seguridad.png\') }}" alt="" class="icon-img">', '<span class="sidebar-icon">@include(\'partials.ui.icon-bell\')</span>', $c);
$c = str_replace('<img src="{{ asset(\'img/Minero.png\') }}" alt="" class="icon-img">', '<span class="sidebar-icon">@include(\'partials.ui.icon-dashboard\')</span>', $c);
$c = str_replace('<img src="{{ asset(\'img/Logo.png\') }}" alt="" class="icon-img">', '<span class="sidebar-icon">@include(\'partials.ui.icon-dashboard\')</span>', $c);
file_put_contents($f, $c);
echo "ok\n";
