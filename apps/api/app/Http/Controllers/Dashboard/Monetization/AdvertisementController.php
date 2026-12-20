<?php

namespace App\Http\Controllers\Dashboard\Monetization;

use App\Enums\AdPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdvertisementRequest;
use App\Models\Advertisement;
use App\Support\AdSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdvertisementController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Advertisement::class);

        $filters = $request->validate([
            'placement' => ['nullable', Rule::enum(AdPlacement::class)],
            'type' => ['nullable', Rule::in(Advertisement::TYPES)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $ads = Advertisement::query()
            ->with('media')
            ->when($filters['placement'] ?? null, fn ($query, $placement) => $query->where('placement', $placement))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('placement')
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Advertisement $ad): array => [
                'id' => $ad->id,
                'name' => $ad->name,
                'type' => $ad->type,
                'placement' => $ad->placement->label(),
                'device' => $ad->device,
                'locale' => $ad->locale,
                'thumb_url' => $ad->type === 'image' ? $ad->media?->variantUrl('thumb') : null,
                'priority' => $ad->priority,
                'impressions' => $ad->impressions,
                'clicks' => $ad->clicks,
                'ctr' => $ad->impressions > 0 ? round($ad->clicks / $ad->impressions * 100, 2) : null,
                'starts_at' => $ad->starts_at?->toIso8601String(),
                'ends_at' => $ad->ends_at?->toIso8601String(),
                'is_active' => $ad->is_active,
                'status' => AdSchedule::status($ad->is_active, $ad->starts_at, $ad->ends_at),
            ]);

        return Inertia::render('dashboard/advertisements/Index', [
            'ads' => $ads,
            'filters' => [
                'placement' => $filters['placement'] ?? null,
                'type' => $filters['type'] ?? null,
                'search' => $filters['search'] ?? null,
            ],
            ...$this->options(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Advertisement::class);

        return Inertia::render('dashboard/advertisements/Create', $this->options());
    }

    public function store(AdvertisementRequest $request): RedirectResponse
    {
        $ad = Advertisement::query()->create($request->attributesForType());

        $this->toast("Ad \"{$ad->name}\" was added.");

        return to_route('advertisements.index');
    }

    public function edit(Advertisement $advertisement): Response
    {
        Gate::authorize('update', $advertisement);

        $advertisement->load('media');

        return Inertia::render('dashboard/advertisements/Edit', [
            'ad' => [
                'id' => $advertisement->id,
                'name' => $advertisement->name,
                'placement' => $advertisement->placement->value,
                'type' => $advertisement->type,
                'media_file_id' => $advertisement->media_file_id,
                'media' => $advertisement->media?->toAdminArray(),
                'link_url' => $advertisement->link_url,
                'html_code' => $advertisement->html_code,
                'adsense_slot' => $advertisement->adsense_slot,
                'locale' => $advertisement->locale,
                'device' => $advertisement->device,
                'starts_at' => $advertisement->starts_at?->toIso8601String(),
                'ends_at' => $advertisement->ends_at?->toIso8601String(),
                'is_active' => $advertisement->is_active,
                'priority' => $advertisement->priority,
                'impressions' => $advertisement->impressions,
                'clicks' => $advertisement->clicks,
            ],
            ...$this->options(),
        ]);
    }

    public function update(AdvertisementRequest $request, Advertisement $advertisement): RedirectResponse
    {
        $advertisement->update($request->attributesForType());

        $this->toast("Ad \"{$advertisement->name}\" was saved.");

        return to_route('advertisements.index');
    }

    public function toggle(Advertisement $advertisement): RedirectResponse
    {
        Gate::authorize('update', $advertisement);

        $advertisement->update(['is_active' => ! $advertisement->is_active]);

        $this->toast($advertisement->is_active
            ? "Ad \"{$advertisement->name}\" is switched on."
            : "Ad \"{$advertisement->name}\" is switched off.");

        return back();
    }

    public function destroy(Advertisement $advertisement): RedirectResponse
    {
        Gate::authorize('delete', $advertisement);

        $advertisement->delete();

        $this->toast('Ad was deleted.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'placements' => AdPlacement::options(),
            'types' => [
                ['value' => 'image', 'label' => 'Image + link'],
                ['value' => 'html', 'label' => 'Ad code from an ad network'],
                ['value' => 'adsense', 'label' => 'Google AdSense unit'],
            ],
            'devices' => [
                ['value' => 'all', 'label' => 'All devices'],
                ['value' => 'desktop', 'label' => 'Desktop only'],
                ['value' => 'mobile', 'label' => 'Mobile only'],
            ],
        ];
    }
}
