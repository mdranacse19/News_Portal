<?php

namespace App\Http\Controllers\Dashboard\Monetization;

use App\Enums\AdPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\BannerRequest;
use App\Models\Banner;
use App\Support\AdSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Banner::class);

        $filters = $request->validate([
            'placement' => ['nullable', Rule::enum(AdPlacement::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $banners = Banner::query()
            ->with('media')
            ->when($filters['placement'] ?? null, fn ($query, $placement) => $query->where('placement', $placement))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->orderBy('placement')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Banner $banner): array => [
                'id' => $banner->id,
                'title' => $banner->title,
                'placement' => $banner->placement->label(),
                'thumb_url' => $banner->media?->variantUrl('thumb'),
                'link_url' => $banner->link_url,
                'locale' => $banner->locale,
                'starts_at' => $banner->starts_at?->toIso8601String(),
                'ends_at' => $banner->ends_at?->toIso8601String(),
                'sort_order' => $banner->sort_order,
                'is_active' => $banner->is_active,
                'status' => AdSchedule::status($banner->is_active, $banner->starts_at, $banner->ends_at),
            ]);

        return Inertia::render('dashboard/banners/Index', [
            'banners' => $banners,
            'filters' => ['placement' => $filters['placement'] ?? null, 'search' => $filters['search'] ?? null],
            'placements' => AdPlacement::options(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Banner::class);

        return Inertia::render('dashboard/banners/Create', ['placements' => AdPlacement::options()]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $banner = Banner::query()->create([...$request->validated(), 'is_active' => $request->boolean('is_active')]);

        $this->toast("Banner \"{$banner->title}\" was added.");

        return to_route('banners.index');
    }

    public function edit(Banner $banner): Response
    {
        Gate::authorize('update', $banner);

        $banner->load('media');

        return Inertia::render('dashboard/banners/Edit', [
            'banner' => [
                'id' => $banner->id,
                'title' => $banner->title,
                'placement' => $banner->placement->value,
                'media_file_id' => $banner->media_file_id,
                'media' => $banner->media?->toAdminArray(),
                'link_url' => $banner->link_url,
                'open_in_new_tab' => $banner->open_in_new_tab,
                'locale' => $banner->locale,
                'starts_at' => $banner->starts_at?->toIso8601String(),
                'ends_at' => $banner->ends_at?->toIso8601String(),
                'is_active' => $banner->is_active,
                'sort_order' => $banner->sort_order,
            ],
            'placements' => AdPlacement::options(),
        ]);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $banner->update([...$request->validated(), 'is_active' => $request->boolean('is_active')]);

        $this->toast("Banner \"{$banner->title}\" was saved.");

        return to_route('banners.index');
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        Gate::authorize('update', $banner);

        $banner->update(['is_active' => ! $banner->is_active]);

        $this->toast($banner->is_active
            ? "Banner \"{$banner->title}\" is switched on."
            : "Banner \"{$banner->title}\" is switched off.");

        return back();
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        Gate::authorize('delete', $banner);

        $banner->delete();

        $this->toast('Banner was deleted.');

        return back();
    }
}
