<?php

namespace App\Models;

/**
 * Alias for PurchaseDetails.
 *
 * `PurchaseDetail` and `PurchaseDetails` were two divergent models over the
 * same `purchase_details` table. This file is now a pure backward-compatible
 * alias so there is a single source of truth (preserving casts, tenant-boot
 * hook, and relations on `PurchaseDetails`).
 *
 * @deprecated use PurchaseDetails
 */
class PurchaseDetail extends PurchaseDetails
{
}
