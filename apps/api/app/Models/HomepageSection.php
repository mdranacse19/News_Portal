<?php

namespace App\Models;

use App\Enums\HomepageSectionType;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property HomepageSectionType $type
 * @property array<string, string|null>|null $title
 * @property int|null $category_id
 * @property array<string, mixed>|null $settings
 * @property int $sort_order
 * @property bool $is_active
 */
class HomepageSection extends Model
{
    use LogsActivity;

    protected $fillable = ['type', 'title', 'category_id', 'settings', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => HomepageSectionType::class,
            'title' => 'array',
            'settings' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function titleFor(?string $locale = null): ?string
    {
        $locale = Locales::resolve($locale);

        return $this->title[$locale] ?? $this->title[Locales::default()] ?? null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('content')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
