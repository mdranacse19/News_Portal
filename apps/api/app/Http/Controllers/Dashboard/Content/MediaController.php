<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Http\Requests\MediaUploadRequest;
use App\Models\MediaFile;
use App\Models\User;
use App\Services\Media\MediaUploader;
use App\Support\Locales;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', MediaFile::class);

        $trashed = $request->boolean('trashed');

        return Inertia::render('dashboard/media/Index', [
            'media' => $this->query($request, 24, $trashed),
            'filters' => [
                'search' => $request->string('search')->trim()->value(),
                'type' => $request->string('type')->value() ?: null,
                'trashed' => $trashed,
            ],
            'trashDays' => MediaFile::TRASH_DAYS,
            'limits' => [
                'image_kb' => config('news.media.max_upload_kb'),
                'video_kb' => config('news.media.max_video_upload_kb'),
                'accept' => collect([
                    ...config('news.media.image_mimes'),
                    ...config('news.media.video_mimes'),
                    ...config('news.media.document_mimes'),
                ])->map(fn (string $ext): string => ".{$ext}")->implode(','),
            ],
        ]);
    }

    /**
     * JSON listing for the media picker used inside editors.
     */
    public function browse(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', MediaFile::class);

        return response()->json($this->query($request, 18));
    }

    public function store(MediaUploadRequest $request, MediaUploader $uploader): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{alt?: array<string, string|null>, caption?: array<string, string|null>, credit?: string|null} $meta */
        $meta = $request->safe()->only(['alt', 'caption', 'credit']);
        $media = $uploader->store($request->file('file'), $user, $meta);

        if ($request->expectsJson()) {
            return response()->json(['data' => $media->toAdminArray()], 201);
        }

        $this->toast("{$media->original_name} was uploaded.");

        return back();
    }

    public function update(Request $request, MediaFile $medium): RedirectResponse
    {
        Gate::authorize('update', $medium);

        $rules = ['credit' => ['nullable', 'string', 'max:150']];

        foreach (Locales::all() as $locale) {
            $rules["alt.{$locale}"] = ['nullable', 'string', 'max:255'];
            $rules["caption.{$locale}"] = ['nullable', 'string', 'max:500'];
        }

        $medium->update($request->validate($rules));

        $this->toast('Media details were saved.');

        return back();
    }

    public function destroy(MediaFile $medium): RedirectResponse
    {
        Gate::authorize('delete', $medium);

        $medium->delete();

        $this->toast("{$medium->original_name} was moved to trash. It is removed for good after ".MediaFile::TRASH_DAYS.' days.');

        return back();
    }

    /**
     * Where a file is used, shown before it is deleted.
     */
    public function usage(MediaFile $medium): JsonResponse
    {
        Gate::authorize('delete', $medium);

        return response()->json($medium->usage());
    }

    public function restore(int $id): RedirectResponse
    {
        $medium = MediaFile::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $medium);

        $medium->restore();

        $this->toast("{$medium->original_name} was restored.");

        return back();
    }

    public function forceDestroy(int $id): RedirectResponse
    {
        $medium = MediaFile::onlyTrashed()->findOrFail($id);
        Gate::authorize('forceDelete', $medium);

        $medium->forceDelete();

        $this->toast("{$medium->original_name} was deleted for good.");

        return back();
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function query(Request $request, int $perPage, bool $trashed = false): LengthAwarePaginator
    {
        $request->validate([
            'type' => ['nullable', Rule::enum(MediaType::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = $request->string('search')->trim()->value();
        $type = $request->string('type')->value();
        $user = $request->user();
        $viewer = $user instanceof User ? $user : null;

        return MediaFile::query()
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->when($type, fn (Builder $query) => $query->where('type', $type))
            ->when($search, fn (Builder $query) => $query->where('original_name', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (MediaFile $media): array => $this->row($media, $viewer));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(MediaFile $media, ?User $viewer): array
    {
        return [
            ...$media->toAdminArray($viewer),
            'deleted_at' => $media->deleted_at?->toIso8601String(),
        ];
    }
}
