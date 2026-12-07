<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../api/core/Response.php';
require_once __DIR__ . '/../api/core/Validator.php';

class ValidatorTest extends TestCase
{
    public function testEmailValide(): void
    {
        $this->assertTrue(Validator::isValidEmail('admin@test.com'));
    }

    public function testEmailInvalide(): void
    {
        $this->assertFalse(Validator::isValidEmail('pas-un-email'));
    }

    public function testCleanStringLimiteLaLongueur(): void
    {
        $this->assertSame('abc', Validator::cleanString('abcdef', 3));
    }

    public function testCleanStringRetireLesBalisesHtml(): void
    {
        $this->assertSame('alert(1)', Validator::cleanString('<script>alert(1)</script>'));
    }

    public function testDateValide(): void
    {
        $this->assertTrue(Validator::isValidDate('2026-12-07'));
    }

    public function testDateInvalide(): void
    {
        $this->assertFalse(Validator::isValidDate('2026-02-30'));
    }

    public function testDatesBetweenCompteLesJours(): void
    {
        $this->assertCount(3, Validator::datesBetween('2026-12-01', '2026-12-03'));
    }
}