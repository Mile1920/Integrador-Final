<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$out = [];
$out[] = "=== TABLAS ===";
$tables = DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name");
$tableNames = array_map(fn($r) => $r->table_name, $tables);
foreach ($tableNames as $t) {
    $out[] = "- $t";
}

$out[] = "";
$out[] = "=== DETALLE DE TABLAS ===";
foreach ($tableNames as $t) {
    $out[] = "";
    $out[] = "### TABLE: $t";
    $cols = DB::select("SELECT column_name, data_type, character_maximum_length, is_nullable, column_default FROM information_schema.columns WHERE table_schema='public' AND table_name=? ORDER BY ordinal_position", [$t]);
    foreach ($cols as $c) {
        $len = $c->character_maximum_length ? "(".$c->character_maximum_length.")" : "";
        $out[] = "  - {$c->column_name}: {$c->data_type}{$len} | null=".($c->is_nullable) . " | def=".($c->column_default ?? 'NULL');
    }
    $count = DB::table($t)->count();
    $out[] = "  > filas: $count";
    $pk = DB::select("SELECT a.attname AS col FROM pg_index i JOIN pg_attribute a ON a.attrelid=i.indrelid AND a.attnum=ANY(i.indkey) WHERE i.indrelid = ?::regclass AND i.indisprimary", [$t]);
    if ($pk) {
        $out[] = "  > PK: " . implode(',', array_map(fn($r)=>$r->col, $pk));
    }
    $fks = DB::select("
        SELECT kcu.column_name, ccu.table_name AS foreign_table, ccu.column_name AS foreign_column
        FROM information_schema.table_constraints tc
        JOIN information_schema.key_column_usage kcu ON tc.constraint_name = kcu.constraint_name AND tc.table_schema = kcu.table_schema
        JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name = tc.constraint_name AND ccu.table_schema = tc.table_schema
        WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_schema='public' AND tc.table_name = ?
    ", [$t]);
    foreach ($fks as $fk) {
        $out[] = "  > FK: {$fk->column_name} -> {$fk->foreign_table}.{$fk->foreign_column}";
    }
    $idx = DB::select("SELECT indexname FROM pg_indexes WHERE schemaname='public' AND tablename=?", [$t]);
    foreach ($idx as $i) {
        $out[] = "  > INDEX: {$i->indexname}";
    }
}

file_put_contents(__DIR__.'/db_schema_report.txt', implode("\n", $out));
echo "Listo: db_schema_report.txt\n";
echo "Tablas: ".count($tableNames)."\n";
