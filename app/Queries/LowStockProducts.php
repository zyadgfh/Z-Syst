<?php

namespace App\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Products whose stock across all batches has fallen below their alert quantity.
 *
 * The comparison has to live in HAVING (it is an aggregate over joined stock
 * rows), and PostgreSQL cannot resolve a SELECT alias there — MySQL and sqlite
 * can. `havingRaw('totalStock < alert_qty')` therefore returned HTTP 500 on the
 * Supabase Postgres target for both the stock screen and the low-stock report;
 * the aggregate and the threshold are written out in full instead.
 *
 * The default SELECT and GROUP BY are the minimum both callers share: the report
 * replaces the select list and adds the extra columns it displays, because
 * PostgreSQL requires every non-aggregated selected column to be grouped.
 */
class LowStockProducts
{
    public static function forBusiness(int $businessId): Builder
    {
        return DB::table('products')
            ->where('products.business_id', $businessId)
            ->join('stocks', 'products.id', '=', 'stocks.product_id')
            ->select('products.id', 'products.alert_qty', DB::raw('SUM(stocks.product_stock) as totalStock'))
            ->groupBy('products.id', 'products.alert_qty')
            ->havingRaw('SUM(stocks.product_stock) < products.alert_qty');
    }
}
