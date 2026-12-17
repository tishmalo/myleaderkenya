<?php

namespace App\Support;

/**
 * Reads a pasted video link: which provider hosts it, the id used to embed
 * it, and the player URL. Links the site cannot embed are kept as "other"
 * and shown as a link out.
 */
final class VideoSource
{
    public const YOUTUBE = 'youtube';

    public const VIMEO = 'vimeo';

    public const FACEBOOK = 'facebook';

    public const TIKTOK = 'tiktok';

    public const FILE = 'file';

    public const OTHER = 'other';

    private const FILE_EXTENSIONS = ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'm4v'];

    /**
     * @return array{provider: string, embed_id: ?string}
     */
    public static function parse(string $url): array
    {
        $url = trim($url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.|mobile\.)/', '', $host);
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (in_array($host, ['youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true)) {
            $id = $query['v'] ?? null;

            if (! $id && preg_match('#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{6,})#', $path, $match)) {
                $id = $match[1];
            }

            return self::result(self::YOUTUBE, $id, '/^[A-Za-z0-9_-]{6,20}$/');
        }

        if ($host === 'youtu.be') {
            return self::result(self::YOUTUBE, trim($path, '/'), '/^[A-Za-z0-9_-]{6,20}$/');
        }

        if ($host === 'vimeo.com' || $host === 'player.vimeo.com') {
            preg_match('#/(\d{5,})#', $path, $match);

            return self::result(self::VIMEO, $match[1] ?? null, '/^\d+$/');
        }

        if (in_array($host, ['facebook.com', 'fb.watch', 'web.facebook.com'], true)) {
            // Facebook embeds take the whole post URL.
            return ['provider' => self::FACEBOOK, 'embed_id' => null];
        }

        if ($host === 'tiktok.com' || str_ends_with($host, '.tiktok.com')) {
            preg_match('#/video/(\d+)#', $path, $match);

            return self::result(self::TIKTOK, $match[1] ?? null, '/^\d+$/');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, self::FILE_EXTENSIONS, true)) {
            return ['provider' => self::FILE, 'embed_id' => null];
        }

        return ['provider' => self::OTHER, 'embed_id' => null];
    }

    /**
     * The iframe player URL, or null when the video plays in a <video> tag
     * or can only be linked to.
     */
    public static function embedUrl(?string $provider, ?string $embedId, ?string $url): ?string
    {
        return match ($provider) {
            self::YOUTUBE => $embedId ? 'https://www.youtube-nocookie.com/embed/'.$embedId.'?rel=0' : null,
            self::VIMEO => $embedId ? 'https://player.vimeo.com/video/'.$embedId : null,
            self::TIKTOK => $embedId ? 'https://www.tiktok.com/embed/v2/'.$embedId : null,
            self::FACEBOOK => $url ? 'https://www.facebook.com/plugins/video.php?show_text=false&href='.rawurlencode($url) : null,
            default => null,
        };
    }

    public static function thumbnailUrl(?string $provider, ?string $embedId): ?string
    {
        return $provider === self::YOUTUBE && $embedId
            ? 'https://i.ytimg.com/vi/'.$embedId.'/hqdefault.jpg'
            : null;
    }

    public static function label(?string $provider): string
    {
        return match ($provider) {
            self::YOUTUBE => 'YouTube',
            self::VIMEO => 'Vimeo',
            self::FACEBOOK => 'Facebook',
            self::TIKTOK => 'TikTok',
            self::FILE => 'Video file',
            null, '' => 'Uploaded video',
            default => 'External link',
        };
    }

    /**
     * @return array{provider: string, embed_id: ?string}
     */
    private static function result(string $provider, ?string $id, string $pattern): array
    {
        $id = $id !== null ? trim($id) : null;

        // A link that names the provider but not a valid video is linked out.
        if ($id === null || $id === '' || ! preg_match($pattern, $id)) {
            return ['provider' => self::OTHER, 'embed_id' => null];
        }

        return ['provider' => $provider, 'embed_id' => $id];
    }
}
