<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SkillMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    private const MODEL_MAP = [
        'weapon-skill' => \App\Models\WeaponSkill::class,
        'armor-skill' => \App\Models\ArmorSkill::class,
        'line-skill' => \App\Models\LineSkill::class,
    ];

    private const FILE_RULES = [
        'image' => ['mimes:png,jpg,jpeg,webp', 'max:10240'],
        'gif' => ['mimes:gif', 'max:20480'],
        'video' => ['mimes:mp4,webm,ogv,ogg', 'max:51200'],
    ];

    /**
     * Upload skill media (image, gif, or video)
     */
    public function upload(Request $request)
    {
        $this->authorizeAdmin($request);

        $fileRules = self::FILE_RULES[(string) $request->input('type')] ?? [];

        $validated = $request->validate([
            'file' => ['nullable', 'file', ...$fileRules],
            'type' => 'required|in:image,gif,video',
            'media_url' => 'nullable|url:http,https|max:2048',
            'skillable_id' => 'required|integer',
            'skillable_type' => 'required|in:weapon-skill,armor-skill,line-skill',
        ]);

        $file = $request->file('file');
        $type = $validated['type'];
        $mediaUrl = $validated['media_url'] ?? null;

        if (! $file && ! $mediaUrl) {
            return response()->json(['message' => 'File or media_url is required'], 422);
        }

        $modelClass = self::MODEL_MAP[$validated['skillable_type']];

        // Verify skillable exists
        $skillable = $modelClass::findOrFail($validated['skillable_id']);

        if ($mediaUrl) {
            $link = SkillMedia::parseLink($mediaUrl);

            if (! $link || $link['type'] !== $type) {
                return response()->json(['message' => 'Подходят только ссылки на YouTube, Giphy или файл .gif'], 422);
            }

            $media = $skillable->media()->create([
                'path' => $link['path'],
                'disk' => 'url',
                'original_name' => $mediaUrl,
                'type' => $type,
                'is_private' => false,
            ]);
        } else {
            // Generate unique filename
            $filename = Str::uuid() . '.' . $file->extension();
            
            // Store based on type
            $path = match($type) {
                'image' => $file->storeAs('media/images', $filename, 'local'),
                'gif' => $file->storeAs('media/gifs', $filename, 'local'),
                'video' => $file->storeAs('media/videos', $filename, 'local'),
            };

            // Create SkillMedia record
            $media = $skillable->media()->create([
                'path' => $path,
                'disk' => 'local',
                'original_name' => $file->getClientOriginalName(),
                'type' => $type,
                'is_private' => true,
            ]);
        }

        return response()->json($this->present($media), 201);
    }

    /**
     * Delete skill media
     */
    public function destroy(Request $request, SkillMedia $media)
    {
        $this->authorizeAdmin($request);

        // Links have no file behind them
        if ($media->disk !== 'url' && Storage::disk($media->disk)->exists($media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }

        // Delete database record
        $media->delete();

        return response()->json(['message' => 'Media deleted successfully']);
    }

    /**
     * Get media for a skillable
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'skillable_id' => 'required|integer',
            'skillable_type' => 'required|in:'.implode(',', array_keys(self::MODEL_MAP)),
        ]);

        $skillable = self::MODEL_MAP[$validated['skillable_type']]::findOrFail($validated['skillable_id']);

        return response()->json(
            $skillable->media()->latest()->get()->map(fn (SkillMedia $item) => $this->present($item))
        );
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403);
    }

    private function present(SkillMedia $media): array
    {
        return [
            'id' => $media->id,
            'type' => $media->type,
            'original_name' => $media->original_name ?? $media->path,
            'preview' => $media->previewUrl(),
        ];
    }
}
