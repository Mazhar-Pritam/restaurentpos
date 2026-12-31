<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tables = ['categories', 'ingredients', 'menu_items', 'recipes', 'restaurant_tables', 'settings', 'customers', 'suppliers'];
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();

$out = "SET FOREIGN_KEY_CHECKS=0;\n";
foreach ($tables as $t) {
    foreach (Illuminate\Support\Facades\DB::table($t)->get() as $row) {
        $row  = (array) $row;
        $cols = implode(',', array_map(fn ($c) => "`$c`", array_keys($row)));
        $vals = implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
        $out .= "INSERT INTO `$t` ($cols) VALUES ($vals);\n";
    }
    echo $t.': '.Illuminate\Support\Facades\DB::table($t)->count()." rows\n";
}
$out .= "SET FOREIGN_KEY_CHECKS=1;\n";

file_put_contents(__DIR__.'/menu_data.sql', $out);
echo "done\n";
