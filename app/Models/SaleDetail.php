<?php

namespace App\Models;

/**
 * Alias for SaleDetails.
 *
 * `SaleDetail` and `SaleDetails` were two divergent models over the same
 * `sale_details` table. This file is now a pure backward-compatible alias so
 * there is a single source of truth (preserving casts, tenant-boot hook, and
 * relations on `SaleDetails`).
 *
 * @deprecated use SaleDetails
 */
class SaleDetail extends SaleDetails
{
}
