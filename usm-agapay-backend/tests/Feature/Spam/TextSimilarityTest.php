<?php

namespace Tests\Feature\Spam;

use App\Domain\Spam\Services\TextSimilarityService;
use Tests\TestCase;

/**
 * Tests for the TF-IDF + cosine similarity service used by the spam
 * detection engine (V6 §15).
 *
 * The service operates as a pure function: it takes strings, returns
 * a similarity score in [0.0, 1.0]. We construct it directly in each
 * test — no DI container needed.
 */
class TextSimilarityTest extends TestCase
{
    private TextSimilarityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TextSimilarityService;
    }

    public function test_identical_texts_score_one(): void
    {
        $a = 'Please send my official transcript of records urgently';
        $b = 'Please send my official transcript of records urgently';

        $this->assertEqualsWithDelta(
            1.0,
            $this->service->cosineSimilarity($a, $b),
            0.0001,
        );
    }

    public function test_unrelated_texts_score_below_threshold(): void
    {
        $a = 'I need a copy of my enrollment record for scholarship processing';
        $b = 'The quick brown fox jumps over the lazy dog in the meadow';

        $similarity = $this->service->cosineSimilarity($a, $b);

        $this->assertLessThan(
            0.3,
            $similarity,
            "Unrelated texts must score below 0.3 (got {$similarity}).",
        );
    }

    public function test_paraphrased_texts_score_above_threshold(): void
    {
        // Near-duplicate paraphrase: only 2 of 7 content words differ.
        // Cosine over TF-IDF should still flag it above the 85%
        // duplicate-detection threshold.
        $a = 'Please send my official transcript of records urgently please';
        $b = 'Please forward my official transcript of records urgently please';

        $similarity = $this->service->cosineSimilarity($a, $b);

        $this->assertGreaterThan(
            0.85,
            $similarity,
            "Paraphrased texts must score above 0.85 (got {$similarity}).",
        );
    }

    public function test_tokenize_strips_punctuation_and_drops_stopwords(): void
    {
        $tokens = $this->service->tokenize(
            'I need my transcript, please! Send it to my email — URGENTLY.'
        );

        // Punctuation stripped; "I" and "my" are stopwords.
        $this->assertNotContains('i', $tokens);
        $this->assertNotContains('my', $tokens);
        $this->assertNotContains(',', $tokens);
        $this->assertNotContains('!', $tokens);
        $this->assertNotContains('—', $tokens);

        // Content words survive.
        $this->assertContains('need', $tokens);
        $this->assertContains('transcript', $tokens);
        $this->assertContains('please', $tokens);
        $this->assertContains('send', $tokens);
        $this->assertContains('email', $tokens);
        $this->assertContains('urgently', $tokens);
    }
}
