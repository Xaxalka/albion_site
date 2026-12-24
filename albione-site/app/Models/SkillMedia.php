<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class SkillMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'path',
        'disk',
        'original_name',
        'is_private',
        'type',
    ];

    protected $casts = [
        'type' => 'string',
        'is_private' => 'boolean',
    ];

    public function skillable()
    {
        return $this->morphTo();
    }

    /**
     * Address the browser can load: the link itself, or a temporary signed URL for a stored file.
     */
    public function previewUrl(): string
    {
        return $this->disk === 'url'
            ? $this->path
            : URL::temporarySignedRoute('media.show', now()->addMinutes(30), ['media' => $this]);
    }

    /**
     * Recognise a YouTube, GIF or image link. Returns null for anything else.
     *
     * @return array{type: string, path: string}|null
     */
    public static function parseLink(string $url): ?array
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if ($host === 'youtu.be' || $host === 'youtube.com' || str_ends_with($host, '.youtube.com')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            $id = match (true) {
                $host === 'youtu.be' => $path,
                $path === 'watch' => $query['v'] ?? '',
                default => preg_replace('#^(embed|shorts|live)/#', '', $path),
            };

            return is_string($id) && preg_match('/^[\w-]{6,20}$/', $id)
                ? ['type' => 'video', 'path' => "https://www.youtube.com/embed/{$id}"]
                : null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === 'gif' || str_ends_with($host, '.giphy.com')) {
            return ['type' => 'gif', 'path' => $url];
        }

        return in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)
            ? ['type' => 'image', 'path' => $url]
            : null;
    }
}
