<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$q = App\Models\Question::find(93);
echo "Question 93:\n";
echo "  rubric: {$q->essay_rubric}\n";
echo "  keywords: {$q->keywords}\n";
echo "  accepted_variations: {$q->accepted_variations}\n";

$eval = $q->evaluateAnswer("KELENTURAN BADAN");
echo "Evaluation:\n";
print_r($eval);

