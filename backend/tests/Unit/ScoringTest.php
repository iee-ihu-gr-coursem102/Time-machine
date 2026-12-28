<?php

/*
 * Tests για τη βαθμολογία (ExponentialScoring): πόντοι = 1000 * e^(-διαφορά / 12).
 */

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

class ScoringTest extends PHPUnitTestCase
{
    private ExponentialScoring $scoring;

    protected function setUp(): void
    {
        $this->scoring = new ExponentialScoring();
    }

    public function test_exact_answer_gives_1000_points(): void
    {
        $this->assertSame(1000, $this->scoring->points(0));
    }

    public function test_twelve_years_off_gives_368_points(): void
    {
        // 1000 * e^(-1) = 367,87... στρογγυλεύεται σε 368
        $this->assertSame(368, $this->scoring->points(12));
    }

    public function test_points_go_down_when_the_answer_is_further(): void
    {
        $this->assertGreaterThan($this->scoring->points(10), $this->scoring->points(5));
    }

    public function test_negative_difference_counts_the_same_as_positive(): void
    {
        $this->assertSame($this->scoring->points(7), $this->scoring->points(-7));
    }
}
