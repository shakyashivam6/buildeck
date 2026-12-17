<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    /**
     * Display the promotional banners management page.
     */
    public function index(): Response
    {
        $banners = Banner::query()
            ->orderBy('placement')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);

        return Inertia::render('Admin/Master/Banners/index', [
            'banners' => $banners,
            'categories' => $categories,
            'products' => $products,
        ]);
    }

    /**
     * Store a newly created promotional banner.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBanner($request);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('banners', 'public');
        } elseif (! empty($validated['image_url_input'])) {
            $imagePath = trim((string) $validated['image_url_input']);
        }

        Banner::create([
            'placement' => $validated['placement'],
            'title' => $validated['title'],
            'subtitle' => $this->nullableTrim($validated['subtitle'] ?? null),
            'cta_text' => $this->nullableTrim($validated['cta_text'] ?? null),
            'image' => $imagePath,
            'highlights' => $this->normalizeHighlights($validated['highlights'] ?? null),
            'action_type' => $validated['action_type'],
            'action_target' => $validated['action_type'] === 'none'
                ? null
                : $this->nullableTrim($validated['action_target'] ?? null),
            'display_order' => $validated['display_order'] ?? 0,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', 'Banner created successfully!');
    }

    /**
     * Update an existing promotional banner.
     */
    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $validated = $this->validateBanner($request, isUpdate: true);

        $imagePath = $banner->image;

        if ($request->boolean('remove_image')) {
            $this->deleteStoredImageIfLocal($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteStoredImageIfLocal($imagePath);
            $imagePath = $request->file('image')->store('banners', 'public');
        } elseif (! empty($validated['image_url_input'])) {
            $newUrl = trim((string) $validated['image_url_input']);
            if ($newUrl !== $imagePath) {
                $this->deleteStoredImageIfLocal($imagePath);
            }
            $imagePath = $newUrl;
        }

        $banner->update([
            'placement' => $validated['placement'],
            'title' => $validated['title'],
            'subtitle' => $this->nullableTrim($validated['subtitle'] ?? null),
            'cta_text' => $this->nullableTrim($validated['cta_text'] ?? null),
            'image' => $imagePath,
            'highlights' => $this->normalizeHighlights($validated['highlights'] ?? null),
            'action_type' => $validated['action_type'],
            'action_target' => $validated['action_type'] === 'none'
                ? null
                : $this->nullableTrim($validated['action_target'] ?? null),
            'display_order' => $validated['display_order'] ?? $banner->display_order,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $banner->is_active,
        ]);

        return back()->with('success', 'Banner updated successfully!');
    }

    /**
     * Toggle active/inactive status of a banner.
     */
    public function toggleStatus(Banner $banner): RedirectResponse
    {
        $banner->update([
            'is_active' => ! $banner->is_active,
        ]);

        $statusText = $banner->is_active ? 'Activated' : 'Deactivated';

        return back()->with('success', "Banner '{$banner->title}' has been {$statusText}!");
    }

    /**
     * Delete a promotional banner.
     */
    public function destroy(Banner $banner): RedirectResponse
    {
        $this->deleteStoredImageIfLocal($banner->image);
        $banner->delete();

        return back()->with('success', 'Banner deleted successfully!');
    }

    /**
     * Validate banner store/update request payload.
     *
     * @return array<string, mixed>
     */
    protected function validateBanner(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            'placement' => ['required', Rule::in(['hero', 'mid_banner'])],
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'max:5120'],
            'image_url_input' => ['nullable', 'url', 'max:500'],
            'highlights' => ['nullable', 'array'],
            'highlights.*' => ['nullable', 'string', 'max:120'],
            'action_type' => ['required', Rule::in(['category', 'product', 'url', 'none'])],
            'action_target' => ['nullable', 'string', 'max:255'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if ($isUpdate) {
            $rules['remove_image'] = ['nullable', 'boolean'];
        }

        return $request->validate($rules);
    }

    /**
     * Delete a stored banner image from the public disk if it is a local path.
     */
    protected function deleteStoredImageIfLocal(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * Normalize highlights array by trimming and removing empty entries.
     *
     * @param  array<int, mixed>|null  $highlights
     * @return list<string>|null
     */
    protected function normalizeHighlights(?array $highlights): ?array
    {
        if (! is_array($highlights)) {
            return null;
        }

        $cleaned = array_values(array_filter(
            array_map(fn ($item) => trim((string) $item), $highlights),
            fn (string $item) => $item !== ''
        ));

        return $cleaned !== [] ? $cleaned : null;
    }

    /**
     * Trim a string value and convert empty string to null.
     */
    protected function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
