<?php

namespace Tests\Unit;

use Tests\TestCase;

class CashCalculatorCompactLayoutContractTest extends TestCase
{
    public function test_cash_calculator_keeps_a_three_column_numpad_and_compact_summary(): void
    {
        $vue = file_get_contents(resource_path('ts/pages/dashboard/pos/payments/sample-payment.vue'));
        $css = file_get_contents(resource_path('css/_shared/_karlabs-brand.css'));

        $this->assertStringContainsString('karlabs-cash-calculator-recovered', $vue);
        $this->assertStringContainsString('karlabs-cash-calculator-grid', $vue);
        $this->assertStringContainsString('karlabs-cash-shortcut-stack', $vue);

        $this->assertStringContainsString('KAR Labs POS v1.15.4 — Cash Calculator Compact Layout Recovery', $css);
        $this->assertStringContainsString('grid-template-columns: repeat(3, minmax(0, 1fr)) !important;', $css);
        $this->assertStringContainsString('"numpad shortcuts"', $css);
        $this->assertStringContainsString('"full submit"', $css);
        $this->assertStringContainsString('@media (min-width: 768px)', $css);
    }
}
