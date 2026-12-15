<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$cols = Schema::getColumnListing('questions');
echo "Questions columns: " . implode(', ', $cols) . "\n";

$ansCols = Schema::getColumnListing('answers');
echo "Answers columns: " . implode(', ', $ansCols) . "\n";

if (Schema::hasTable('exam_answers')) {
    echo "Exam_answers columns: " . implode(', ', Schema::getColumnListing('exam_answers')) . "\n";
} else {
    echo "exam_answers table does NOT exist.\n";
}

$sampleEssay = App\Models\Question::where(function($q) {
    $q->where('type', 'like', '%essay%')
      ->orWhere('type', 'like', '%esai%')
      ->orWhere('type', 'like', '%makna%')
      ->orWhere('type', 'like', '%uraian%');
})->take(5)->get();

foreach ($sampleEssay as $q) {
    echo "QID: {$q->id} | Type: {$q->type} | Text: {$q->question}\n";
    echo "  correct_answer: " . var_export($q->correct_answer, true) . "\n";
    echo "  essay_rubric: " . var_export($q->essay_rubric, true) . "\n";
    echo "  keywords: " . var_export($q->keywords ?? null, true) . "\n";
    echo "  accepted_variations: " . var_export($q->accepted_variations ?? null, true) . "\n";
}

