<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Question;
use Illuminate\Support\Facades\DB;

$types = Question::select('type', DB::raw('count(*) as count'))->groupBy('type')->get();
foreach ($types as $t) {
    echo "Type: " . var_export($t->type, true) . " => Count: {$t->count}\n";
}

