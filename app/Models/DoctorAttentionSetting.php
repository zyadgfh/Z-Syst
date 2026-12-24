<?php

namespace App\Models;

/**
 * Alias for DoctorAttentionSettings.
 *
 * `DoctorAttentionSetting` and `DoctorAttentionSettings` were two divergent
 * models over the same `doctor_attention_settings` table. This file is now a
 * pure backward-compatible alias so there is a single source of truth.
 *
 * @deprecated use DoctorAttentionSettings
 */
class DoctorAttentionSetting extends DoctorAttentionSettings
{
}
