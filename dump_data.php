<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$out = [];
$out[] = "=== CONTENIDO DE TABLAS CON DATOS ===";

$tablas = ['areas','cargos','trabajadors','users','roles','permissions','role_has_permissions','model_has_roles','auditoria','migrations'];

foreach ($tablas as $t) {
    $out[] = "";
    $out[] = "### $t (".DB::table($t)->count()." filas)";
    $rows = DB::table($t)->get();
    foreach ($rows as $r) {
        $arr = (array) $r;
        foreach ($arr as $k => $v) {
            if ($k === 'password' || $k === 'remember_token' || $k === 'pin' || $k === 'Contrasena_Hash') {
                $arr[$k] = $v === null ? null : substr((string)$v, 0, 12).'...[oculto]';
            }
            if ($v instanceof \DateTimeInterface) {
                $arr[$k] = $v->format('Y-m-d H:i:s');
            }
        }
        $out[] = json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

$out[] = "";
$out[] = "=== ESTADISTICAS DE LLENADO (columnas con mas datos no nulos) ===";
$tables = DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name");
$stats = [];
foreach ($tables as $tt) {
    $t = $tt->table_name;
    $total = DB::table($t)->count();
    if ($total === 0) continue;
    $cols = DB::select("SELECT column_name FROM information_schema.columns WHERE table_schema='public' AND table_name=? ORDER BY ordinal_position", [$t]);
    foreach ($cols as $c) {
        $col = $c->column_name;
        $nonNull = DB::table($t)->whereNotNull($col)->count();
        $distinct = DB::table($t)->whereNotNull($col)->distinct()->count($col);
        $stats[] = ['tabla'=>$t, 'columna'=>$col, 'no_nulos'=>$nonNull, 'distintos'=>$distinct, 'filas'=>$total];
    }
}
usort($stats, fn($a,$b) => $b['no_nulos'] <=> $a['no_nulos']);
foreach ($stats as $s) {
    $out[] = sprintf("%-24s %-22s no_nulos=%-4d distintos=%-4d filas=%d", $s['tabla'], $s['columna'], $s['no_nulos'], $s['distintos'], $s['filas']);
}

file_put_contents(__DIR__.'/db_data_report.txt', implode("\n", $out));
echo "Listo: db_data_report.txt\n";
