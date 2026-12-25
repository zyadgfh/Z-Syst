<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Business;
use App\Models\Plan;
use App\Models\PlanSubscribe;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Stock;
use App\Queries\LowStockProducts;
use App\Services\PurchaseReportService;
use App\Support\SqlDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Portable-SQL regression tests.
 *
 * These run on whatever driver the suite is pointed at: sqlite in the PHPUnit
 * job, PostgreSQL 17 in the `schema-drift-pgsql` CI job. They exist because
 * three screens returned HTTP 500 in production (Supabase Postgres) while the
 * sqlite suite stayed green — MySQL-only functions (MONTHNAME, DATE_FORMAT,
 * YEAR) and a MySQL-only HAVING alias are not errors sqlite reports the same way.
 *
 * Each test is written to fail before its fix and pass after it.
 */
class SqlPortabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_postgres_branch_never_emits_mysql_date_functions(): void
    {
        $this->assertSame(
            "to_char(sale_date, 'YYYY-MM-DD')",
            SqlDate::formatFor('pgsql', 'sale_date', '%Y-%m-%d')
        );
        $this->assertSame(
            "to_char(order_date, 'YYYY-MM')",
            SqlDate::formatFor('pgsql', 'order_date', '%Y-%m')
        );
        $this->assertStringNotContainsString('DATE_FORMAT', SqlDate::formatFor('pgsql', 'sale_date', '%Y-%m-%d'));

        $this->assertSame('EXTRACT(YEAR FROM order_date)::int', SqlDate::year('order_date', 'pgsql'));
        $this->assertSame('EXTRACT(MONTH FROM created_at)::int', SqlDate::month('created_at', 'pgsql'));
    }

    public function test_date_format_expression_runs_on_the_current_driver(): void
    {
        $sale = Sale::factory()->create(['sale_date' => '2026-03-04']);

        $row = DB::table('sales')
            ->where('id', $sale->id)
            ->selectRaw(SqlDate::format('sale_date', '%Y-%m-%d').' as bucket')
            ->first();

        $this->assertSame('2026-03-04', (string) $row->bucket);
    }

    public function test_year_and_month_expressions_are_numeric_on_the_current_driver(): void
    {
        $sale = Sale::factory()->create(['sale_date' => '2026-03-04']);

        $row = DB::table('sales')
            ->where('id', $sale->id)
            ->selectRaw(SqlDate::year('sale_date').' as y, '.SqlDate::month('sale_date').' as m')
            ->first();

        $this->assertSame(2026, (int) $row->y);
        $this->assertSame(3, (int) $row->m);
    }

    public function test_yearly_subscription_chart_returns_month_names(): void
    {
        $business = Business::factory()->create();
        $plan = Plan::factory()->create();

        $this->subscriptionIn($business, $plan, '2026-01-15 10:00:00', 100);
        $this->subscriptionIn($business, $plan, '2026-02-10 10:00:00', 250);
        // A different year: the chart is per-year, so this must not leak in.
        $this->subscriptionIn($business, $plan, '2025-02-10 10:00:00', 999);

        $payload = (new DashboardController)
            ->yearlySubscriptions(new Request(['year' => 2026]))
            ->getData(true);

        $this->assertSame(['January', 'February'], array_column($payload, 'month'));
        $this->assertEquals(
            [100.0, 250.0],
            array_map(fn ($row) => round((float) $row['total_amount'], 2), $payload)
        );
    }

    public function test_purchase_trends_group_by_month_and_by_year(): void
    {
        $business = Business::factory()->create();

        $this->purchaseOrderOn($business, '2026-01-15', 100);
        $this->purchaseOrderOn($business, '2026-02-15', 50);
        $this->purchaseOrderOn($business, '2025-05-15', 25);

        $service = app(PurchaseReportService::class);

        $yearly = $service->getPurchaseTrends($business->id, 'yearly');
        $this->assertSame([2025, 2026], array_map(fn ($row) => (int) $row['period'], $yearly));

        $monthly = $service->getPurchaseTrends($business->id, 'monthly');
        $this->assertSame(['2025-05', '2026-01', '2026-02'], array_map(fn ($row) => (string) $row['period'], $monthly));
        $this->assertEquals([25.0, 100.0, 50.0], array_map(fn ($row) => round((float) $row['amount'], 2), $monthly));
    }

    public function test_low_stock_query_only_returns_products_below_their_alert_quantity(): void
    {
        $business = Business::factory()->create();

        $low = Product::factory()->create(['business_id' => $business->id, 'alert_qty' => 10]);
        Stock::factory()->create(['business_id' => $business->id, 'product_id' => $low->id, 'product_stock' => 3]);

        $healthy = Product::factory()->create(['business_id' => $business->id, 'alert_qty' => 10]);
        Stock::factory()->create(['business_id' => $business->id, 'product_id' => $healthy->id, 'product_stock' => 50]);

        $rows = LowStockProducts::forBusiness($business->id)->get();

        $this->assertSame([$low->id], $rows->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_low_stock_report_select_list_runs_on_the_current_driver(): void
    {
        // The report selects extra columns and groups by them, which PostgreSQL
        // requires and MySQL tolerates. This asserts the combined query runs.
        $business = Business::factory()->create();
        $product = Product::factory()->create(['business_id' => $business->id, 'alert_qty' => 10]);
        Stock::factory()->create(['business_id' => $business->id, 'product_id' => $product->id, 'product_stock' => 2]);

        $rows = LowStockProducts::forBusiness($business->id)
            ->select(
                'products.id',
                'products.product_name',
                'products.product_code',
                'products.alert_qty',
                'products.sales_price',
                DB::raw('SUM(stocks.product_stock) as totalStock')
            )
            ->groupBy('products.product_name', 'products.product_code', 'products.sales_price')
            ->get();

        $this->assertCount(1, $rows);
        $this->assertSame($product->product_name, $rows->first()->product_name);
    }

    private function subscriptionIn(Business $business, Plan $plan, string $createdAt, float $price): void
    {
        $subscription = PlanSubscribe::factory()->create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'price' => $price,
        ]);

        DB::table('plan_subscribes')->where('id', $subscription->id)->update(['created_at' => $createdAt]);
    }

    private function purchaseOrderOn(Business $business, string $createdAt, float $total): void
    {
        $order = PurchaseOrder::factory()->create([
            'business_id' => $business->id,
            'total_amount' => $total,
        ]);

        // purchase_orders has no order_date column: the trend buckets on the
        // row's created_at, so that is what this pins.
        DB::table('purchase_orders')->where('id', $order->id)->update([
            'created_at' => $createdAt,
            'total_amount' => $total,
        ]);
    }
}
