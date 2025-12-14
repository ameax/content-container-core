<?php

namespace Ameax\ContentContainerCore\Helpers;

use Illuminate\Support\Str;

/**
 * Helper class for YouTube URL parsing and ID extraction.
 */
class YouTubeHelper
{
    /**
     * Extract the YouTube video ID from various URL formats.
     *
     * Supports:
     * - Standard URL: https://www.youtube.com/watch?v=VIDEO_ID
     * - Short URL: https://youtu.be/VIDEO_ID
     * - Shorts URL: https://www.youtube.com/shorts/VIDEO_ID
     * - Embed URL: https://www.youtube.com/embed/VIDEO_ID
     *
     * @param  string  $url  The YouTube URL
     * @return string|null The video ID or null if not found
     */
    public static function extractId(string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        // Extract from standard URL: https://www.youtube.com/watch?v=VIDEO_ID
        if (Str::contains($url, 'v=')) {
            $urlStr = Str::of($url)->after('v=')->before('&');
            if ($urlStr->length() >= 11) {
                return (string) $urlStr->substr(0, 11);
            }
        }

        // Extract from short URL: https://youtu.be/VIDEO_ID
        if (Str::contains($url, 'youtu.be/')) {
            $urlStr = Str::of($url)->after('youtu.be/')->before('?');
            if ($urlStr->length() >= 11) {
                return (string) $urlStr->substr(0, 11);
            }
        }

        // Extract from shorts URL: https://www.youtube.com/shorts/VIDEO_ID
        if (Str::contains($url, '/shorts/')) {
            $urlStr = Str::of($url)->after('/shorts/')->before('?');
            if ($urlStr->length() >= 11) {
                return (string) $urlStr->substr(0, 11);
            }
        }

        // Extract from embed URL: https://www.youtube.com/embed/VIDEO_ID
        if (Str::contains($url, '/embed/')) {
            $urlStr = Str::of($url)->after('/embed/')->before('?');
            if ($urlStr->length() >= 11) {
                return (string) $urlStr->substr(0, 11);
            }
        }

        return null;
    }

    /**
     * Generate the YouTube embed URL for a video ID.
     *
     * @param  string  $videoId  The YouTube video ID
     * @param  array<string, mixed>  $params  Optional query parameters
     * @return string The embed URL
     */
    public static function getEmbedUrl(string $videoId, array $params = []): string
    {
        $url = 'https://www.youtube.com/embed/'.$videoId;

        if (! empty($params)) {
            $url .= '?'.http_build_query($params);
        }

        return $url;
    }

    /**
     * Generate the YouTube thumbnail URL for a video ID.
     *
     * @param  string  $videoId  The YouTube video ID
     * @param  string  $quality  The thumbnail quality (default, mqdefault, hqdefault, sddefault, maxresdefault)
     * @return string The thumbnail URL
     */
    public static function getThumbnailUrl(string $videoId, string $quality = 'hqdefault'): string
    {
        return 'https://img.youtube.com/vi/'.$videoId.'/'.$quality.'.jpg';
    }

    /**
     * Check if a URL is a valid YouTube URL.
     *
     * @param  string  $url  The URL to check
     */
    public static function isYouTubeUrl(string $url): bool
    {
        return self::extractId($url) !== null;
    }
}
