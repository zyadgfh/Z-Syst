<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\HasUploader;
use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ZSystLanguageController extends Controller
{
    use HasUploader;

    public function index(Request $request)
    {
        $languages = Language::when($request->filled('search'), function ($q) use ($request) {
            $q->where('name', 'like', '%'.$request->search.'%');
        })
            ->latest();

        if ($request->ajax()) {
            $languages = $languages->get();

            return response()->json([
                'data' => view('admin.website-setting.languages.datas', compact('languages'))->render(),
            ]);
        }

        $languages = $languages->paginate(10);

        return view('admin.website-setting.languages.index', compact('languages'));
    }

    public function create()
    {
        return view('admin.website-setting.languages.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|boolean',
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:10',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $payload = [
            'name' => $validated['name'],
            'status' => (bool) $validated['status'],
            'icon' => $request->hasFile('icon') ? $this->upload($request, 'icon') : null,
        ];

        if (Schema::hasColumn('languages', 'code')) {
            $payload['code'] = $validated['code'] ?? strtolower(substr($validated['name'], 0, 2));
        }

        Language::create($payload);

        return response()->json([
            'message' => __('Language created successfully'),
            'redirect' => route('admin.website-setting.languages.index'),
        ]);
    }

    public function edit(Language $language)
    {
        return view('admin.website-setting.languages.edit', compact('language'));
    }

    public function update(Request $request, Language $language)
    {
        $validated = $request->validate([
            'status' => 'required|boolean',
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:10',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $payload = [
            'name' => $validated['name'],
            'status' => (bool) $validated['status'],
            'icon' => $request->hasFile('icon') ? $this->upload($request, 'icon', $language->icon) : $language->icon,
        ];

        if (Schema::hasColumn('languages', 'code')) {
            $payload['code'] = $validated['code'] ?? $language->code;
        }

        $language->update($payload);

        return response()->json([
            'message' => __('Language updated successfully'),
            'redirect' => route('admin.website-setting.languages.index'),
        ]);
    }

    public function destroy(Language $language)
    {
        $this->deleteIconIfPresent($language->icon);
        $language->delete();

        return response()->json([
            'message' => __('Language deleted successfully'),
            'redirect' => route('admin.website-setting.languages.index'),
        ]);
    }

    public function status(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $language = Language::findOrFail($id);
        $language->update(['status' => (bool) $request->status]);

        return response()->json(['message' => __('Language status updated successfully')]);
    }

    public function deleteAll(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:languages,id',
        ]);

        $languages = Language::whereIn('id', $request->ids)->get();
        foreach ($languages as $language) {
            $this->deleteIconIfPresent($language->icon);
            $language->delete();
        }

        return response()->json([
            'message' => __('Selected Language deleted successfully'),
            'redirect' => route('admin.website-setting.languages.index'),
        ]);
    }

    private function deleteIconIfPresent(?string $icon): void
    {
        if (! $icon || str_starts_with($icon, 'http://') || str_starts_with($icon, 'https://')) {
            return;
        }

        if (Storage::exists($icon)) {
            Storage::delete($icon);
        } elseif (Storage::disk('public')->exists($icon)) {
            Storage::disk('public')->delete($icon);
        }
    }
}
