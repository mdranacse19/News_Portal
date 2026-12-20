<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Developer\DeveloperActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/**
 * Read-only "who changed what" for the desk: content, settings and account
 * changes. Developer Console actions stay in the console.
 */
class ActivityLogController extends Controller
{
    private const AREAS = [
        'content' => 'Content',
        'settings' => 'Settings',
        'users' => 'Users',
    ];

    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'area' => ['nullable', 'in:'.implode(',', array_keys(self::AREAS))],
            'user' => ['nullable', 'integer'],
        ]);

        $entries = Activity::query()
            ->with(['causer', 'subject'])
            ->where(fn (Builder $query) => $query->whereNull('log_name')->orWhere('log_name', '!=', DeveloperActivity::LOG_NAME))
            ->when($filters['area'] ?? null, fn (Builder $query, string $area) => $query->where('log_name', $area))
            ->when($filters['user'] ?? null, fn (Builder $query, int|string $id) => $query
                ->where('causer_type', (new User)->getMorphClass())->where('causer_id', $id))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $this->loadSubjectTranslations($entries->getCollection());

        $entries = $entries->through(fn (Activity $activity): array => [
            'id' => $activity->id,
            'area' => self::AREAS[$activity->log_name ?? ''] ?? 'Other',
            'event' => $activity->event,
            'description' => $activity->description,
            'subject' => $this->subjectLabel($activity),
            'user' => $activity->causer instanceof User ? $activity->causer->name : null,
            'changes' => array_keys((array) data_get($activity->attribute_changes, 'attributes', [])),
            'created_at' => $activity->created_at?->toIso8601String(),
        ]);

        return Inertia::render('dashboard/activity/Index', [
            'entries' => $entries,
            'filters' => ['area' => $filters['area'] ?? null, 'user' => isset($filters['user']) ? (int) $filters['user'] : null],
            'areas' => collect(self::AREAS)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values(),
            'users' => User::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $user): array => ['value' => $user->id, 'label' => $user->name]),
        ]);
    }

    /**
     * Lazy loading is disabled, so load the translations of every translatable
     * subject in one query per model type.
     *
     * @param  Collection<int, Activity>  $activities
     */
    private function loadSubjectTranslations(Collection $activities): void
    {
        $activities->pluck('subject')
            ->filter(fn (mixed $subject): bool => $subject instanceof Model && method_exists($subject, 'translations'))
            ->groupBy(fn (Model $subject): string => $subject::class)
            ->each(fn (Collection $subjects) => $subjects->first()->newCollection($subjects->all())->load('translations'));
    }

    private function subjectLabel(Activity $activity): ?string
    {
        if ($activity->subject_type === null) {
            return null;
        }

        $type = str(class_basename($activity->subject_type))->headline()->value();
        $subject = $activity->subject;
        $name = null;

        if ($subject instanceof Model) {
            $name = method_exists($subject, 'translated')
                ? ($subject->translated('title') ?? $subject->translated('name'))
                : ($subject->getAttribute('name') ?? $subject->getAttribute('key'));
        }

        return trim($type.' '.($name ? "“{$name}”" : "#{$activity->subject_id}"));
    }
}
