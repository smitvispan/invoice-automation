<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Agents\DataValidationAgent;
use App\Agents\DuplicateDetectionAgent;
use App\Agents\ExcelIntelligenceAgent;
use App\Agents\TaxCalculationAgent;
use App\Helpers\DateHelper;
use App\Helpers\Money;
use App\Helpers\Security;
use Mpdf\Mpdf;
use PHPUnit\Framework\TestCase;

class CoreAgentsTest extends TestCase
{
    public function testExcelColumnAliasDetection(): void
    {
        $agent = new ExcelIntelligenceAgent();
        $mapping = $agent->detectColumnMapping([
            'Customer Name',
            'Mail ID',
            'Billing Date',
            'Contact Number',
            'Service Charge',
        ]);

        $this->assertSame('client_name', $mapping['Customer Name']['target_field']);
        $this->assertSame('email', $mapping['Mail ID']['target_field']);
        $this->assertSame('invoice_date', $mapping['Billing Date']['target_field']);
        $this->assertSame('mobile', $mapping['Contact Number']['target_field']);
        $this->assertSame('unit_price', $mapping['Service Charge']['target_field']);
        $this->assertGreaterThanOrEqual(85, $mapping['Customer Name']['confidence']);
    }

    public function testValidationRejectsInvalidDataAndAcceptsValid(): void
    {
        $validator = new DataValidationAgent();
        $map = [
            'Client' => 'client_name',
            'Email' => 'email',
            'GSTIN' => 'gstin',
            'Service' => 'service_name',
            'Qty' => 'quantity',
            'Price' => 'unit_price',
            'Discount' => 'discount',
            'GST' => 'gst_percentage',
            'InvDate' => 'invoice_date',
            'DueDate' => 'due_date',
        ];

        $valid = $validator->validateRow([
            'Client' => 'ABC Pvt Ltd',
            'Email' => 'billing@abc.com',
            'GSTIN' => '24AABCU9603R1ZM',
            'Service' => 'Website Maintenance',
            'Qty' => 1,
            'Price' => 10000,
            'Discount' => 0,
            'GST' => 18,
            'InvDate' => '2026-12-25',
            'DueDate' => '2027-01-09',
        ], $map, 2);
        $this->assertTrue($valid['valid']);

        $invalid = $validator->validateRow([
            'Client' => 'ABC Pvt Ltd',
            'Email' => 'not-an-email',
            'GSTIN' => 'BADGSTIN',
            'Service' => 'Website Maintenance',
            'Qty' => 1,
            'Price' => 100,
            'Discount' => 500,
            'GST' => 18,
            'InvDate' => '2026-12-25',
            'DueDate' => '2026-12-20',
        ], $map, 3);
        $this->assertFalse($invalid['valid']);
        $this->assertGreaterThanOrEqual(4, count($invalid['errors']));
    }

    public function testAmbiguousAndExcelSerialDates(): void
    {
        $serial = DateHelper::parseExcelDate(46381); // 2026-12-25
        $this->assertSame('2026-12-25', $serial['date']);
        $this->assertFalse($serial['ambiguous']);

        $ambig = DateHelper::parseExcelDate('03/04/2026', false);
        $this->assertTrue($ambig['ambiguous']);
        $this->assertNotNull($ambig['error']);

        $confirmed = DateHelper::parseExcelDate('03/04/2026', true);
        $this->assertNull($confirmed['error']);
        $this->assertSame('2026-04-03', $confirmed['date']);
    }

    public function testTaxCalculationIntraInterAndNonGst(): void
    {
        $tax = new TaxCalculationAgent();
        $items = [['service_name' => 'AMC', 'quantity' => 1, 'unit_price' => 10000, 'discount_amount' => 0, 'gst_rate' => 18]];

        $intra = $tax->calculate($items, true, '24', '24', 'INR');
        $this->assertSame('intra_state', $intra['tax_mode']);
        $this->assertSame(900.0, $intra['cgst_amount']);
        $this->assertSame(900.0, $intra['sgst_amount']);
        $this->assertSame(0.0, $intra['igst_amount']);
        $this->assertSame(11800.0, $intra['grand_total']);

        $inter = $tax->calculate($items, true, '24', '27', 'INR');
        $this->assertSame('inter_state', $inter['tax_mode']);
        $this->assertSame(0.0, $inter['cgst_amount']);
        $this->assertSame(1800.0, $inter['igst_amount']);
        $this->assertSame(11800.0, $inter['grand_total']);

        $nonGst = $tax->calculate($items, false, '24', '24', 'INR');
        $this->assertSame('none', $nonGst['tax_mode']);
        $this->assertSame(0.0, $nonGst['tax_total']);
        $this->assertSame(10000.0, $nonGst['grand_total']);
    }

    public function testFinancialYearAndRecurringMonthEnd(): void
    {
        $this->assertSame('2026-27', DateHelper::financialYear('2026-12-17'));
        $this->assertSame('2025-26', DateHelper::financialYear('2026-02-15'));
        $this->assertSame('2026-02-28', DateHelper::nextRecurringDate('2026-01-31', 'monthly'));
    }

    public function testSecurityHelpersAndMoneyWords(): void
    {
        $enc = Security::encrypt('my-smtp-secret');
        $this->assertNotSame('my-smtp-secret', $enc);
        $this->assertSame('my-smtp-secret', Security::decrypt($enc));

        $this->assertSame("'=CMD()", Security::sanitizeCsvCell('=CMD()'));
        $this->assertNull(Security::safePath(STORAGE_PATH, '../../etc/passwd'));
        $this->assertSame('Indian Rupees Ten Thousand Only', Money::inWords(10000, 'INR'));
    }

    public function testDuplicateFingerprintAndMpdfGeneration(): void
    {
        $dup = new DuplicateDetectionAgent();
        $fp1 = $dup->computeRowFingerprint(['email' => 'a@b.com', 'billing_reference' => 'R1', 'service_name' => 'S', 'invoice_date' => '2026-12-25', 'unit_price' => 100, 'quantity' => 1]);
        $fp2 = $dup->computeRowFingerprint(['email' => 'A@B.COM', 'billing_reference' => 'r1', 'service_name' => 's', 'invoice_date' => '2026-12-25', 'unit_price' => 100, 'quantity' => 1]);
        $this->assertSame($fp1, $fp2);

        $tempDir = STORAGE_PATH . '/cache/mpdf';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $mpdf = new Mpdf(['tempDir' => $tempDir]);
        $mpdf->WriteHTML('<h1>Test Invoice INV-2026-0001</h1>');
        $pdfBytes = $mpdf->Output('', 'S');
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
    }
}
