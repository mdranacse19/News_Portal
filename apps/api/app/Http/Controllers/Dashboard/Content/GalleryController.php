<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\GalleryRequest;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Support\Locales;
use App\Support\PublicUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    private const FIELDS = ['title', 'slug', 'description'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Gallery::class);

        $types = array_values(array_filter(
            [Gallery::TYPE_PHOTO, Gallery::TYPE_VIDEO],
            fn (string $type) => Gate::allows('viewType', [Gallery::class, $type]),
        ));

        abort_if($types === [], 403);

        $type = in_array($request->query('type'), $types, true) ? (string) $request->query('type') : $types[0];
        $search = $request->string('search')->trim()->value();
        $trashed = $request->boolean('trashed');

        $galleries = Gallery::query()
            ->where('type', $type)
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->with(['translations', 'cover'])
            ->withCount('items')
            ->searchTranslations($search, 'title')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Gallery $gallery): array => [
                'id' => $gallery->id,
                'translations' => $gallery->translationsForForm(['title']),
                'cover_url' => $gallery->cover?->variantUrl('thumb'),
                'items_count' => $gallery->items_count ?? 0,
                'status' => $gallery->status,
                'is_featured' => $gallery->is_featured,
                'published_at' => $gallery->published_at?->toIso8601String(),
                'public_url' => $gallery->status === 'published'
                    ? PublicUrl::absolute(PublicUrl::gallery(Locales::default(), (string) $gallery->translated('slug')))
                    : null,
            ]);

        return Inertia::render('dashboard/galleries/Index', [
            'galleries' => $galleries,
            'type' => $type,
            'types' => $types,
            'filters' => ['search' => $search, 'trashed' => $trashed],
        ]);
    }

    public function create(Request $request): Response
    {
        $type = $request->query('type') === Gallery::TYPE_VIDEO ? Gallery::TYPE_VIDEO : Gallery::TYPE_PHOTO;

        Gate::authorize('create', [Gallery::class, $type]);

        return Inertia::render('dashboard/galleries/Create', ['type' => $type]);
    }

    public function store(GalleryRequest $request): RedirectResponse
    {
        $gallery = DB::transaction(function () use ($request): Gallery {
            $gallery = Gallery::query()->create([
                ...$this->attributes($request),
                'type' => $request->galleryType(),
                'created_by' => $request->user()?->id,
            ]);
            $gallery->syncTranslations($request->translationsFor('gallery_translations', 'gallery_id', $gallery->id, 'title'), 'title');
            $gallery->items()->createMany($request->items());

            return $gallery;
        });

        $this->toast('"'.$gallery->translated('title').'" was created.');

        return to_route('galleries.index', ['type' => $gallery->type]);
    }

    public function edit(Gallery $gallery): Response
    {
        Gate::authorize('update', $gallery);

        $gallery->load(['translations', 'cover', 'items.media']);

        return Inertia::render('dashboard/galleries/Edit', [
            'gallery' => [
                'id' => $gallery->id,
                'type' => $gallery->type,
                'cover_media_id' => $gallery->cover_media_id,
                'cover' => $gallery->cover?->toAdminArray(),
                'status' => $gallery->status,
                'published_at' => $gallery->published_at?->toIso8601String(),
                'is_featured' => $gallery->is_featured,
                'translations' => $gallery->translationsForForm(self::FIELDS),
                'items' => $gallery->items->map(fn (GalleryItem $item): array => [
                    'media_file_id' => $item->media_file_id,
                    'media' => $item->media?->toAdminArray(),
                    'video_url' => $item->video_url,
                    'caption' => array_merge(array_fill_keys(Locales::all(), null), $item->caption ?? []),
                ])->all(),
            ],
        ]);
    }

    public function update(GalleryRequest $request, Gallery $gallery): RedirectResponse
    {
        DB::transaction(function () use ($request, $gallery): void {
            $gallery->update($this->attributes($request, $gallery));
            $gallery->syncTranslations($request->translationsFor('gallery_translations', 'gallery_id', $gallery->id, 'title'), 'title');
            $gallery->items()->delete();
            $gallery->items()->createMany($request->items());
        });

        $this->toast('"'.$gallery->refresh()->translated('title').'" was saved.');

        return to_route('galleries.index', ['type' => $gallery->type]);
    }

    public function restore(int $id): RedirectResponse
    {
        $gallery = Gallery::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $gallery);

        $gallery->restore();

        $this->toast('Gallery was restored.');

        return back();
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        Gate::authorize('delete', $gallery);

        $gallery->delete();

        $this->toast('Gallery was moved to trash.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(GalleryRequest $request, ?Gallery $gallery = null): array
    {
        $status = (string) $request->validated('status');
        $publishedAt = $request->validated('published_at') ?? $gallery?->published_at;
        $cover = $request->validated('cover_media_id');

        if ($cover === null && $request->galleryType() === Gallery::TYPE_PHOTO) {
            $cover = $request->items()[0]['media_file_id'] ?? null;
        }

        return [
            'cover_media_id' => $cover,
            'status' => $status,
            'published_at' => $status === 'published' ? ($publishedAt ?? now()) : $publishedAt,
            'is_featured' => $request->boolean('is_featured'),
        ];
    }
}
