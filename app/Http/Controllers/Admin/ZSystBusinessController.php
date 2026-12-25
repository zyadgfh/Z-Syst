<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BusinessExport;
use App\Helpers\HasUploader;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Gateway;
use App\Models\Plan;
use App\Models\PlanSubscribe;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;

class ZSystBusinessController extends Controller
{
    use HasUploader;

    public function __construct()
    {
        $this->middleware('permission:business-create')->only('create', 'store');
        $this->middleware('permission:business-read')->only('index');
        $this->middleware('permission:business-update')->only('edit', 'update', 'status');
        $this->middleware('permission:business-delete')->only('destroy', 'deleteAll');
    }

    public function index(Request $request)
    {
        $plans = Plan::latest()->get();
        $gateways = Gateway::latest()->get();
        $businesses = Business::with('enrolled_plan:id,plan_id', 'enrolled_plan.plan:id,subscriptionName', 'category:id,name')->latest()->paginate(10);

        return view('admin.business.index', compact('businesses', 'gateways', 'plans'));
    }

    public function zsystFilter(Request $request)
    {
        $search = $request->input('search');

        $businesses = Business::with('enrolled_plan:id,plan_id', 'enrolled_plan.plan:id,subscriptionName', 'category:id,name')->when($search, function ($q) use ($search) {
            $q->where(function ($q) use ($search) {
                $q->where('company_name', 'like', '%'.$search.'%')
                    ->orWhere('phone_number', 'like', '%'.$search.'%')
                    ->orWhereHas('category', function ($q) use ($search) {
                        $q->where('name', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('enrolled_plan.plan', function ($q) use ($search) {
                        $q->where('subscriptionName', 'like', '%'.$search.'%');
                    });
            });
        })
            ->latest()
            ->paginate($request->per_page ?? 10);

        if ($request->ajax()) {
            return response()->json([
                'data' => view('admin.business.datas', compact('businesses'))->render(),
            ]);
        }

        return redirect(url()->previous());
    }

    public function create()
    {
        $plans = Plan::where('status', 1)->latest()->get();
        $categories = BusinessCategory::whereStatus(1)->latest()->get();

        return view('admin.business.create', compact('plans', 'categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'address' => 'nullable|max:250',
            'company_name' => 'required|max:250',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            'picture_url' => 'nullable|image|max:2024',
            'phone_number' => 'nullable',
            'shop_opening_balance' => 'nullable|numeric',
            'business_category_id' => 'required|exists:business_categories,id',
            'plan_subscribe_id' => 'nullable|exists:plans,id',
        ]);

        DB::beginTransaction();

        try {

            $user = auth()->user();

            $business = Business::create([
                'company_name' => $request->companyName,
                'address' => $request->address,
                'email' => $request->email,
                'password' => $request->password,
                'phone_number' => $request->phoneNumber,
                'shop_opening_balance' => $request->shopOpeningBalance,
                'business_category_id' => $request->business_category_id,
                'picture_url' => $request->pictureUrl ? $this->upload($request, 'picture_url') : null,
                'user_id' => $user->id,
            ]);

            // Provision the owner's app_users row. In production the email and
            // the password live in auth.users (GoTrue), and App\Models\User
            // throws on either setter by design — writing them here used to make
            // this whole endpoint fail with "Something went wrong." after the
            // business had already been created. Only the local fallback mode
            // stores them on the row.
            $owner = [
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'business_id' => $business->id,
                'name' => $request->companyName,
                'phone' => $request->phoneNumber,
                'image' => $request->pictureUrl ? $this->upload($request, 'picture_url') : null,
                'role' => 'shop-owner',
                'status' => 'active',
                'lang' => 'en',
            ];

            if (config('supabase.fallback_eloquent')) {
                $owner['email'] = $request->email;
                $owner['password'] = Hash::make($request->password);
            }

            User::create($owner);

            if ($request->plan_subscribe_id) {
                $plan = Plan::findOrFail($request->plan_subscribe_id);

                $subscribe = PlanSubscribe::create([
                    'plan_id' => $plan->id,
                    'notes' => $request->notes,
                    'duration' => $plan->duration,
                    'business_id' => $business->id,
                    'price' => $plan->subscriptionPrice,
                    'gateway_id' => $request->gateway_id,
                ]);

                $business->update([
                    'subscription_date' => now(),
                    'plan_subscribe_id' => $subscribe->id,
                    'will_expire' => now()->addDays($plan->duration),
                ]);

                sendNotification($subscribe->id, route('admin.subscription-reports.index', ['id' => $subscribe->id]), __('Plan subscribed by '.$user->name));
            }

            DB::commit();

            return response()->json([
                'message' => __('Business created successfully.'),
                'redirect' => route('admin.business.index'),
            ]);
        } catch (\Throwable $th) {
            DB::rollback();

            return response()->json(__('Something went wrong.'), 403);
        }
    }

    public function edit(string $id)
    {
        $plans = Plan::latest()->get();
        $business = Business::findOrFail($id);
        $categories = BusinessCategory::whereStatus(1)->latest()->get();
        $user = User::where('business_id', $business->id)->firstOrFail();

        return view('admin.business.edit', compact('business', 'plans', 'categories', 'user'));
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'address' => 'nullable|max:250',
            'company_name' => 'required|max:250',
            'email' => 'required|email',
            'password' => 'nullable|string|min:8',
            'picture_url' => 'nullable|image|max:2024',
            'phone_number' => 'nullable',
            'shop_opening_balance' => 'nullable|numeric',
            'business_category_id' => 'required|exists:business_categories,id',
            'plan_subscribe_id' => 'nullable|exists:plans,id',
        ]);

        DB::beginTransaction();

        try {
            $business = Business::findOrFail($id);

            $business->update([
                'company_name' => $request->companyName,
                'address' => $request->address,
                'phone_number' => $request->phoneNumber,
                'shop_opening_balance' => $request->shopOpeningBalance,
                'business_category_id' => $request->business_category_id,
                'picture_url' => $request->pictureUrl ? $this->upload($request, 'picture_url', $business->picture_url) : $business->picture_url,
            ]);

            $user = User::where('business_id', $business->id)->firstOrFail();
            $user->update([
                'name' => $request->companyName,
                'email' => $request->email,
                'phone' => $request->phoneNumber,
                'image' => $request->pictureUrl ? $this->upload($request, 'picture_url') : $user->image,
                'password' => $request->password ? Hash::make($request->password) : $user->password,
            ]);

            if ($request->plan_subscribe_id) {
                $plan = Plan::findOrFail($request->plan_subscribe_id);

                $subscribe = PlanSubscribe::create([
                    'plan_id' => $plan->id,
                    'notes' => $request->notes,
                    'duration' => $plan->duration,
                    'business_id' => $business->id,
                    'price' => $plan->subscriptionPrice,
                    'gateway_id' => $request->gateway_id,
                ]);

                $business->update([
                    'subscription_date' => now(),
                    'plan_subscribe_id' => $subscribe->id,
                    'will_expire' => now()->addDays($plan->duration),
                ]);

                sendNotification($subscribe->id, route('admin.subscription-reports.index', ['id' => $subscribe->id]), __('Plan subscribed by '.auth()->user()->name));
            }

            DB::commit();

            return response()->json([
                'message' => __('Business updated successfully.'),
                'redirect' => route('admin.business.index'),
            ]);
        } catch (\Throwable $th) {
            DB::rollback();

            return response()->json(__('Something went wrong.'), 403);
        }
    }

    public function destroy($id)
    {
        $business = Business::findOrFail($id);
        $business->delete();

        return response()->json([
            'message' => __('Business deleted successfully'),
            'redirect' => route('admin.business.index'),
        ]);
    }

    public function deleteAll(Request $request)
    {
        Business::whereIn('id', $request->ids)->delete();

        return response()->json([
            'message' => __('Selected Business deleted successfully'),
            'redirect' => route('admin.business.index'),
        ]);
    }

    /**
     * Toggle the active status of a business.
     */
    public function status(Request $request, $id)
    {
        $business = Business::findOrFail($id);
        $business->update(['status' => $request->status]);

        return response()->json(['message' => __('Business status updated successfully')]);
    }

    // Upgrade plan code

    public function upgradePlan(Request $request)
    {
        $request->validate([
            'price' => 'required|string',
            'notes' => 'required|string',
            'plan_id' => 'required|exists:plans,id',
            'business_id' => 'required|exists:businesses,id',
        ]);

        DB::beginTransaction();
        try {

            $plan = Plan::findOrFail($request->plan_id);
            $business = Business::findOrFail($request->business_id);

            $subscribe = PlanSubscribe::create([
                'plan_id' => $plan->id,
                'payment_status' => 'paid',
                'notes' => $request->notes,
                'duration' => $plan->duration,
                'business_id' => $business->id,
                'price' => $plan->subscriptionPrice,
                'gateway_id' => $request->gateway_id,
            ]);

            $business->update([
                'subscription_date' => now(),
                'plan_subscribe_id' => $subscribe->id,
                'will_expire' => now()->addDays($plan->duration),
            ]);

            sendNotification($subscribe->id, route('admin.subscription-reports.index', ['id' => $subscribe->id]), __('Plan subscribed by '.auth()->user()->name));

            DB::commit();

            return response()->json([
                'message' => __('Subscription enrolled successfully.'),
                'redirect' => route('admin.subscription-reports.index'),
            ]);
        } catch (\Throwable $th) {
            DB::rollback();

            return response()->json(__('Something was wrong.'), 403);
        }
    }

    public function exportExcel()
    {
        return Excel::download(new BusinessExport, 'business.xlsx');
    }

    public function exportCsv()
    {
        return Excel::download(new BusinessExport, 'business.csv');
    }
}
