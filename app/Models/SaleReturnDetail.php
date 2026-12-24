<?php

namespace App\Models;

/**
 * Alias for SaleReturnDetails.
 *
 * `SaleReturnDetail` and `SaleReturnDetails` were two divergent models over
 * the same `sale_return_details` table. This file is now a pure
 * backward-compatible alias so there is a single source of truth.
 *
 * @deprecated use SaleReturnDetails
 */
class SaleReturnDetail extends SaleReturnDetails
{
}
