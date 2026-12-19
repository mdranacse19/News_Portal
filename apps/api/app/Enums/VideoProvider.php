<?php

namespace App\Enums;

enum VideoProvider: string
{
    case YOUTUBE = 'youtube';
    case FACEBOOK = 'facebook';
    case UPLOAD = 'upload';

    /**
     * Recognise a YouTube or Facebook video URL.
     *
     * @return array{provider: self, id: string}|null
     */
    public static function parse(?string $url): ?array
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = trim($url);

        $youtube = '~^(?:https?://)?(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~';

        if (preg_match($youtube, $url, $matches) === 1) {
            return ['provider' => self::YOUTUBE, 'id' => $matches[1]];
        }

        $facebook = '~^(?:https?://)?(?:www\.|m\.|web\.)?(?:facebook\.com|fb\.watch)/(?:.+/videos/(?:[^/]+/)?(\d+)|watch/?\?v=(\d+)|reel/(\d+)|([A-Za-z0-9_-]+)/?$)~';

        if (preg_match($facebook, $url, $matches) === 1) {
            $id = collect(array_slice($matches, 1))->first(fn (string $part) => $part !== '');

            return $id === null ? null : ['provider' => self::FACEBOOK, 'id' => $id];
        }

        return null;
    }

    public function embedUrl(string $id, ?string $sourceUrl = null): ?string
    {
        return match ($this) {
            self::YOUTUBE => "https://www.youtube-nocookie.com/embed/{$id}",
            self::FACEBOOK => $sourceUrl
                ? 'https://www.facebook.com/plugins/video.php?href='.rawurlencode($sourceUrl).'&show_text=false'
                : null,
            self::UPLOAD => null,
        };
    }
}
