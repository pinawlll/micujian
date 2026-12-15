<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Answer;
use App\Models\ExamAttempt;
use App\Models\Question;

$attempts = ExamAttempt::with('student', 'exam')->latest()->get();
foreach ($attempts as $att) {
    echo "Attempt {$att->id} (Exam {$att->exam_id}, Student: " . ($att->student->name ?? 'N/A') . "):\n";
    $answers = Answer::where('exam_attempt_id', $att->id)->get();
    foreach ($answers as $ans) {
        $q = Question::find($ans->question_id);
        $type = $q ? $q->type : 'UNKNOWN';
        echo "  QID {$ans->question_id} ({$type}): answer=" . var_export($ans->answer, true) . ", points={$ans->points_awarded}\n";
    }
}

