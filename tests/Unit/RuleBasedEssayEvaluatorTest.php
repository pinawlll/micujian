<?php

namespace Tests\Unit;

use App\Services\RuleBasedEssayEvaluator;
use PHPUnit\Framework\TestCase;

class RuleBasedEssayEvaluatorTest extends TestCase
{
    private RuleBasedEssayEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evaluator = new RuleBasedEssayEvaluator();
    }

    public function test_empty_answer_returns_zero(): void
    {
        $result = $this->evaluator->evaluate('   ', 'Kayu ulin kuat dan tahan air', null, 'ulin, kayu besi, kuat, tahan air');

        $this->assertSame(0, $result['score']);
        $this->assertSame(0.0, $result['earned_points']);
        $this->assertFalse($result['needs_review']);
    }

    public function test_irrelevant_answer_with_zero_matched_keywords_returns_zero(): void
    {
        $answer = 'Saya sangat suka makan nasi goreng bersama teman di kantin sekolah setiap pagi hari.';
        $result = $this->evaluator->evaluate($answer, 'Kayu ulin kuat dan tahan air', null, 'ulin, kayu besi, kuat, tahan air');

        $this->assertSame(0, $result['score']);
        $this->assertSame(0.0, $result['earned_points']);
        $this->assertSame([], $result['matched_keywords']);
        $this->assertTrue($result['needs_review']);
    }

    public function test_short_answer_under_5_words_with_matching_keyword_returns_75(): void
    {
        // 2 words (< 5) with 1 keyword matched ("ulin") => 75
        $result = $this->evaluator->evaluate('pohon ulin', 'Kayu ulin kuat dan tahan air', null, 'ulin, kayu besi, kuat, tahan air');

        $this->assertSame(75, $result['score']);
        $this->assertSame(1.5, $result['earned_points']);
        $this->assertSame(['ulin'], $result['matched_keywords']);
        $this->assertTrue($result['needs_review']);
    }

    public function test_multiple_keywords_in_short_answer_stops_at_first_and_returns_75(): void
    {
        // 4 words (< 5) even with multiple keywords present => stops after 1st keyword, score = 75
        $result = $this->evaluator->evaluate('ulin kuat tahan air', 'Kayu ulin kuat dan tahan air', null, 'ulin, kayu besi, kuat, tahan air');

        $this->assertSame(75, $result['score']);
        $this->assertSame(1.5, $result['earned_points']);
        $this->assertCount(1, $result['matched_keywords']);
        $this->assertTrue($result['needs_review']);
    }

    public function test_sentence_with_at_least_5_words_and_matching_keyword_returns_100(): void
    {
        // Exactly 5 words + 1 keyword matched => 100
        $fiveWords = $this->evaluator->evaluate(
            'Pohon ulin tumbuh di kalimantan',
            'Kayu ulin kuat dan tahan air',
            null,
            'ulin, kayu besi, kuat, tahan air'
        );

        $this->assertSame(100, $fiveWords['score']);
        $this->assertSame(2.0, $fiveWords['earned_points']);
        $this->assertCount(1, $fiveWords['matched_keywords']);
        $this->assertFalse($fiveWords['needs_review']);

        // 15 words + multiple keywords => stops at first matched keyword, score = 100
        $longSentence = $this->evaluator->evaluate(
            'Menurut saya pohon ulin merupakan kayu besi khas borneo yang sangat tahan air dan awet.',
            'Kayu ulin kuat dan tahan air',
            null,
            'ulin, kayu besi, kuat, tahan air'
        );

        $this->assertSame(100, $longSentence['score']);
        $this->assertSame(2.0, $longSentence['earned_points']);
        $this->assertCount(1, $longSentence['matched_keywords']);
        $this->assertFalse($longSentence['needs_review']);
    }

    public function test_synonym_matching_with_full_sentence_returns_100(): void
    {
        // Keyword 'hewan' matched via synonym 'binatang', >= 5 words => 100
        $result = $this->evaluator->evaluate(
            'Binatang tersebut hidup di hutan tropis',
            'Hewan yang hidup di hutan',
            null,
            'hewan'
        );

        $this->assertSame(100, $result['score']);
        $this->assertSame(2.0, $result['earned_points']);
        $this->assertSame(['hewan'], $result['matched_keywords']);
        $this->assertFalse($result['needs_review']);
    }

    public function test_fallback_without_rubric_gives_zero_for_irrelevant_answer(): void
    {
        $result = $this->evaluator->evaluate(
            'Saya tidak tahu jawabannya tetapi saya menulis kalimat yang cukup panjang sekali.',
            'Proses pembentukan makanan pada tumbuhan hijau dengan bantuan sinar matahari.'
        );

        $this->assertSame(0, $result['score']);
        $this->assertSame(0.0, $result['earned_points']);
    }
}
