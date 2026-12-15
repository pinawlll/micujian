<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$qList = App\Models\Question::where('exam_id', 34)->where('type', 'like', '%essay%')->get();
foreach ($qList as $q) {
    echo "ID: {$q->id} | Type: {$q->type} | Text: {$q->question}\n";
    echo "  correct_answer: " . var_export($q->correct_answer, true) . "\n";
    echo "  essay_rubric: " . var_export($q->essay_rubric, true) . "\n";
    echo "  keywords: " . var_export($q->keywords, true) . "\n";
    echo "  accepted_variations: " . var_export($q->accepted_variations, true) . "\n";
}

