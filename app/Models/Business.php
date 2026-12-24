<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    
use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'company_name',
        // NOT NULL with a foreign key, and it was missing from this list, so
        // every Business::create() dropped it and died on the constraint: both
        // the admin business form and the paid-signup approval could never
        // create a business at all.
        'business_category_id',
        'address',
        'phone_number',
        'picture_url',
        'will_expire',
        'subscription_date',

        // The subscription this business is currently paying for. The column has
        // existed and been indexed since 2014, and five call sites write it
        // through $business->update([...]) — SubscriptionReport::paid(),
        // ZSystManualPaymentReportController::paid(), ZSystBusinessController
        // (three places) and Api/BusinessController — but it was missing from
        // $fillable, so Eloquent's mass-assignment protection dropped it
        // silently in every one of them. The updates still "succeeded": the
        // subscription_date and will_expire beside it were written, so the
        // business looked subscribed with no record of which request paid for
        // it. Api/BusinessController wrote nothing but this key, making that
        // whole update a no-op.
        //
        // It matters now because manual approval is the live path for granting a
        // subscription (config/payments.php): this is the audit trail from a
        // business back to the payment request a superadmin approved.
        'plan_subscribe_id',
        'remaining_shop_balance',
        'shop_opening_balance',
        'status',
        'store_slug',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    
    public function getCompanyNameAttribute(): ?string { return $this->attributes['company_name'] ?? null; }
    public function setCompanyNameAttribute($v): void { $this->attributes['company_name'] = $v; }
    public function getPhoneNumberAttribute(): ?string { return $this->attributes['phone_number'] ?? null; }
    public function setPhoneNumberAttribute($v): void { $this->attributes['phone_number'] = $v; }
    public function getPictureUrlAttribute(): ?string { return $this->attributes['picture_url'] ?? null; }
    public function setPictureUrlAttribute($v): void { $this->attributes['picture_url'] = $v; }
    public function getSubscriptionDateAttribute() { return $this->attributes['subscription_date'] ?? null; }
    public function setSubscriptionDateAttribute($v): void { $this->attributes['subscription_date'] = $v; }
    public function getRemainingShopBalanceAttribute() { return $this->attributes['remaining_shop_balance'] ?? null; }
    public function setRemainingShopBalanceAttribute($v): void { $this->attributes['remaining_shop_balance'] = $v; }
    public function getShopOpeningBalanceAttribute() { return $this->attributes['shop_opening_balance'] ?? null; }
    public function setShopOpeningBalanceAttribute($v): void { $this->attributes['shop_opening_balance'] = $v; }

    protected $casts = [
        'status' => 'boolean',
    ];

    public function enrolled_plan()
    {
        return $this->belongsTo(PlanSubscribe::class, 'plan_subscribe_id');
    }

    public function category()
    {
        return $this->belongsTo(BusinessCategory::class, 'business_category_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'business_id');
    }
}
