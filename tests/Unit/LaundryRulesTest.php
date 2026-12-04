<?php

namespace Tests\Unit;

use App\Services\PricingService;
use App\Services\WorkflowService;
use App\Support\IndonesianPhone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LaundryRulesTest extends TestCase
{
    public function test_indonesian_mobile_formats_normalize_without_stripping_letters(): void
    {
        $this->assertSame('6281234567890', IndonesianPhone::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', IndonesianPhone::normalize('+62 (812) 3456 7890'));
        $this->assertSame('6281234567890', IndonesianPhone::normalize('0062 81234567890'));
        $this->assertMatchesRegularExpression(IndonesianPhone::PATTERN, IndonesianPhone::normalize('812 3456 7890'));
        $this->assertDoesNotMatchRegularExpression(IndonesianPhone::PATTERN, IndonesianPhone::normalize('08abc1234567890'));
        $this->assertDoesNotMatchRegularExpression(IndonesianPhone::PATTERN, IndonesianPhone::normalize('021234567890'));
    }

    public function test_pricing_uses_exact_hundredths_and_whole_rupiah(): void
    {
        $this->assertSame(15038, PricingService::total('2.50', 6015));
        $this->assertSame(0, PricingService::total('0.01', 49));
        $this->assertSame(1, PricingService::total('0.01', 50));
        $this->assertSame(1_000_000_000_000, PricingService::total('1000.00', 1_000_000_000));
    }

    public function test_pricing_rejects_nonrepresentable_weight(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PricingService::total('1.234', 8000);
    }

    #[DataProvider('workflows')]
    public function test_only_a_service_specific_processing_step_can_follow(string $service, array $expected): void
    {
        $this->assertSame($expected, WorkflowService::stages($service));
        foreach (array_slice($expected, 0, -2) as $index => $stage) {
            $this->assertSame($expected[$index + 1], WorkflowService::nextStage($service, $stage));
        }
        $this->assertNull(WorkflowService::nextStage($service, WorkflowService::READY));
        $this->assertNull(WorkflowService::nextStage($service, WorkflowService::COMPLETED));
    }

    public static function workflows(): array
    {
        return [
            ['cuci-saja', ['Diterima', 'Dicuci', 'Dikeringkan', 'Siap Diambil', 'Selesai']],
            ['setrika-saja', ['Diterima', 'Disetrika', 'Siap Diambil', 'Selesai']],
            ['cuci-setrika', ['Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Siap Diambil', 'Selesai']],
        ];
    }
}
