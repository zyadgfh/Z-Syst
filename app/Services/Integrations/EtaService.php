<?php

namespace App\Services\Integrations;

use App\Models\Sale;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * EtaService — Egyptian Tax Authority e-invoicing (eReceipt/eInvoice).
 *
 * Scope here: build the ETA document JSON for a POS sale and submit it
 * when credentials are configured. There are two regimes:
 *   - B2C eReceipt  (POS receipts, simpler document)
 *   - B2B eInvoice  (registered buyers, requires buyer tax ID)
 * The payload builder below targets the B2B eInvoice document shape
 * (the strictest one); B2C eReceipt can reuse the item mapping.
 *
 * Config: config/integrations.php (ETA_* envs). Disabled by default.
 */
class EtaService
{
    public function enabled(): bool
    {
        return (bool) config('integrations.eta.enabled')
            && config('integrations.eta.client_id')
            && config('integrations.eta.client_secret');
    }

    /**
     * Map a pharmacy unit name (Arabic or English) to an official Egyptian Tax
     * Authority EGS unitType code (UN/ECE Rec 20 subset accepted by ETA).
     */
    public function mapUnitToEtaUnitType(?string $unitName): string
    {
        if ($unitName === null || trim($unitName) === '') {
            return 'EA';
        }

        $normalized = mb_strtolower(trim($unitName));

        $map = [
            'كجم' => 'KGM',
            'كيلو' => 'KGM',
            'كيلوجرام' => 'KGM',
            'kg' => 'KGM',
            'kgm' => 'KGM',
            'kilogram' => 'KGM',
            'جم' => 'GRM',
            'جرام' => 'GRM',
            'غم' => 'GRM',
            'g' => 'GRM',
            'gm' => 'GRM',
            'grm' => 'GRM',
            'gram' => 'GRM',
            'لتر' => 'LTR',
            'l' => 'LTR',
            'ltr' => 'LTR',
            'liter' => 'LTR',
            'litre' => 'LTR',
            'مل' => 'MLT',
            'ملل' => 'MLT',
            'ml' => 'MLT',
            'mlt' => 'MLT',
            'milliliter' => 'MLT',
            'علبة' => 'BOX',
            'علبه' => 'BOX',
            'عبوة' => 'BOX',
            'عبوة' => 'BOX',
            'كرتونة' => 'BOX',
            'باكت' => 'BOX',
            'box' => 'BOX',
            'pack' => 'BOX',
            'packet' => 'BOX',
            'carton' => 'BOX',
            'شريط' => 'EA',
            'قرص' => 'EA',
            'كبسولة' => 'EA',
            'أمبول' => 'EA',
            'امبول' => 'EA',
            'قطعة' => 'EA',
            'unit' => 'EA',
            'piece' => 'EA',
            'ea' => 'EA',
        ];

        return $map[$normalized] ?? 'EA';
    }

    /**
     * Map a POS sale onto the ETA eInvoice document structure.
     */
    public function buildDocument(Sale $sale, array $buyer = []): array
    {
        $lines = $sale->saleDetails()->with(['product.unit', 'product.tax'])->get();

        $computedLines = [];
        $totalSales = 0.0;

        foreach ($lines as $line) {
            $qty = (float) ($line->quantities ?? $line->qty ?? 0);
            $unitPrice = (float) $line->price;
            $net = round($qty * $unitPrice, 5);
            $totalSales += $net;

            $computedLines[] = [
                'line' => $line,
                'qty' => $qty,
                'unitPrice' => $unitPrice,
                'net' => $net,
            ];
        }

        $items = [];
        $taxTotalsByType = [];
        $saleTaxAmount = max(0.0, (float) ($sale->tax_amount ?? 0));

        foreach ($computedLines as $entry) {
            /** @var \App\Models\SaleDetail $line */
            $line = $entry['line'];
            $product = $line->product;
            $net = $entry['net'];
            $qty = $entry['qty'];
            $unitPrice = $entry['unitPrice'];

            $taxableItems = [];
            $lineTaxTotal = 0.0;

            $productTax = $product?->tax;
            $hasProductTax = $productTax !== null
                && (bool) ($productTax->status ?? true)
                && (float) $productTax->rate > 0;

            if ($hasProductTax) {
                $rate = (float) $productTax->rate;
                $taxAmount = round($net * ($rate / 100), 5);
                $taxableItems[] = [
                    'taxType' => 'T1',
                    'amount' => $taxAmount,
                    'subType' => 'V009',
                    'rate' => $rate,
                ];
                $lineTaxTotal += $taxAmount;
            } elseif ($saleTaxAmount > 0.0 && $totalSales > 0.0 && $net > 0.0) {
                $taxAmount = round($saleTaxAmount * ($net / $totalSales), 5);
                $rate = round(($taxAmount / $net) * 100, 2);
                $taxableItems[] = [
                    'taxType' => 'T1',
                    'amount' => $taxAmount,
                    'subType' => 'V009',
                    'rate' => $rate,
                ];
                $lineTaxTotal += $taxAmount;
            }

            foreach ($taxableItems as $taxLine) {
                $type = $taxLine['taxType'];
                $taxTotalsByType[$type] = round(($taxTotalsByType[$type] ?? 0.0) + $taxLine['amount'], 5);
            }

            $items[] = [
                'description' => $product?->product_name ?? $product?->name ?? ('item-' . $line->product_id),
                'itemType' => 'GS1',
                'itemCode' => $product?->product_code ?? ('P-' . $line->product_id),
                'unitType' => $this->mapUnitToEtaUnitType($product?->unit?->unit_name),
                'quantity' => $qty,
                'unitPrice' => $unitPrice,
                'salesTotal' => $net,
                'total' => round($net + $lineTaxTotal, 5),
                'valueDifference' => 0,
                'totalTaxableFees' => 0,
                'netTotal' => $net,
                'itemsDiscount' => 0,
                'taxableItems' => $taxableItems,
            ];
        }

        $taxTotals = [];
        foreach ($taxTotalsByType as $taxType => $amount) {
            $taxTotals[] = [
                'taxType' => $taxType,
                'amount' => $amount,
            ];
        }

        $discount = max(0.0, $totalSales - (float) $sale->total_amount);

        return [
            'issuer' => [
                'type' => 'B',
                'id' => (string) config('integrations.eta.issuer_tax_id'),
                'name' => (string) config('integrations.eta.issuer_name', 'Pharmacy'),
                'address' => [
                    'country' => 'EG',
                    'governate' => (string) config('integrations.eta.issuer_governate', 'Cairo'),
                    'regionCity' => (string) config('integrations.eta.issuer_city', 'Cairo'),
                    'street' => (string) config('integrations.eta.issuer_street', '-'),
                    'buildingNumber' => '0',
                ],
            ],
            'receiver' => [
                'type' => ($buyer['tax_id'] ?? null) ? 'B' : 'P',
                'id' => $buyer['tax_id'] ?? null,
                'name' => $buyer['name'] ?? 'Walk-in Customer',
                'address' => [
                    'country' => 'EG',
                    'governate' => $buyer['governate'] ?? 'Cairo',
                    'regionCity' => $buyer['city'] ?? 'Cairo',
                    'street' => $buyer['street'] ?? '-',
                    'buildingNumber' => '0',
                ],
            ],
            'documentType' => 'I', // Invoice
            'documentTypeVersion' => '1.0',
            'dateTimeIssued' => ($sale->created_at ?? now())->toIso8601String(),
            'taxpayerActivityCode' => (string) config('integrations.eta.activity_code', '4772'), // pharmacy retail
            'invoiceLines' => $items,
            'totalDiscountAmount' => round($discount, 5),
            'totalSalesAmount' => round($totalSales, 5),
            'netAmount' => round($totalSales - $discount, 5),
            'taxTotals' => $taxTotals,
            'total_amount' => round((float) $sale->total_amount, 5),
            'extraDiscountAmount' => 0,
            'totalItemsDiscountAmount' => 0,
        ];
    }

    /**
     * Submit a document for signature/submission through the ETA API.
     * Returns [ok, submissionUuid|error].
     */
    public function submit(array $document): array
    {
        if (! $this->enabled()) {
            return [false, 'ETA not configured (integrations.eta.*)'];
        }

        $base = rtrim(config('integrations.eta.base_url', 'https://api.invoicing.eta.gov.eg/api/v1'), '/');

        try {
            $tokenResponse = Http::asForm()->timeout(config('integrations.http_timeout', 20))->post($base . '/token', [
                'grant_type' => 'client_credentials',
                'client_id' => config('integrations.eta.client_id'),
                'client_secret' => config('integrations.eta.client_secret'),
                'scope' => 'InvoicingAPI',
            ]);
            if (! $tokenResponse->successful()) {
                return [false, 'token: HTTP ' . $tokenResponse->status()];
            }
            $token = $tokenResponse->json('access_token');

            // Production requires a pre-signed document (CSR/USB token);
            // the sandbox accepts raw documents — kept configurable.
            $submitResponse = Http::withToken($token)
                ->timeout(config('integrations.http_timeout', 20))
                ->post($base . '/documents' . (config('integrations.eta.sandbox') ? '/sandbox' : ''), [
                    'documents' => [$document],
                ]);

            if (! $submitResponse->successful()) {
                Log::warning('ETA submit failed', ['status' => $submitResponse->status()]);
                return [false, 'submit: HTTP ' . $submitResponse->status()];
            }

            return [true, $submitResponse->json('submissionUUID')];
        } catch (\Throwable $e) {
            Log::warning('ETA submit error', ['error' => $e->getMessage()]);
            return [false, $e->getMessage()];
        }
    }
}
