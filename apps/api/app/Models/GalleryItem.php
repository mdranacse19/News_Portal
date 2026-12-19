<?php

namespace App\Models;

use App\Enums\VideoProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $gallery_id
 * @property int|null $media_file_id
 * @property string|null $video_url
 * @property VideoProvider|null $video_provider
 * @property string|null $video_id
 * @property array<string, string|null>|null $caption
 * @property int $sort_order
 */
class GalleryItem extends Model
{
    protected $fillable = ['media_file_id', 'video_url', 'video_provider', 'video_id', 'caption', 'sort_order'];

    protected function casts(): array
    {
        return [
            'video_provider' => VideoProvider::class,
            'caption' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Gallery, $this>
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }
}
