<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Blog photos: saving uploads and making cover images with Google Gemini.
 * Every photo is re-encoded as JPEG (max 2000 px wide), which also strips camera data such as GPS.
 */
final class BlogImage
{
    public const AI_CREDIT = 'AI-generated image (Google Gemini)';

    /** Saves a GD image to storage/media/b and records it. Returns ['file', 'width', 'height'] or null. */
    public static function save(\GdImage $img, ?int $userId): ?array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w > 2000) {
            $nh = (int) round($h * 2000 / $w);
            $small = imagecreatetruecolor(2000, $nh);
            imagecopyresampled($small, $img, 0, 0, 0, 0, 2000, $nh, $w, $h);
            $img = $small;
            [$w, $h] = [2000, $nh];
        } elseif (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        $dir = STORAGE_PATH . '/media/b';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(10));
        imageinterlace($img, true);
        if (!imagejpeg($img, "{$dir}/{$name}.jpg", 82)) {
            return null;
        }
        DB::run('INSERT INTO blog_images (file, width, height, uploaded_by) VALUES (?, ?, ?, ?)', [$name, $w, $h, $userId]);
        return ['file' => $name, 'width' => $w, 'height' => $h];
    }

    /** The Gemini key: its own key if saved, otherwise the AI key when the AI provider is Gemini */
    public static function key(): string
    {
        $k = (string) Settings::get('gemini_image_key');
        if ($k === '' && Settings::get('ai_provider') === 'gemini') {
            $k = (string) Settings::get('ai_api_key');
        }
        return $k;
    }

    public static function ready(): bool
    {
        return self::key() !== '';
    }

    /** A photo-style prompt for a post: bright, colourful, realistic, no text */
    public static function prompt(string $subject): string
    {
        $subject = trim(preg_replace('/\s+/', ' ', $subject));
        return 'Photorealistic travel photograph for a blog cover: ' . $subject . '. '
            . 'Shot on a full-frame camera in natural light, bright high-key exposure, vivid saturated colours, clear blue sky for daytime outdoor scenes, modern and inviting, sharp detail, wide 16:9 composition with the main subject slightly off centre. '
            . 'No text, no captions, no logos, no watermarks, no borders, no illustration or cartoon style. People only small in the scene, never close-up faces.';
    }

    /**
     * Asks Gemini for one 16:9 image. Returns ['ok' => true, 'file', 'width', 'height'] or ['ok' => false, 'error'].
     * Gemini adds an invisible SynthID watermark to every image it makes.
     */
    public static function generate(string $prompt, ?int $userId): array
    {
        $key = self::key();
        if ($key === '') {
            return ['ok' => false, 'error' => 'No Gemini key saved. Add one in Integrations, Cover images.'];
        }
        $model = (string) (Settings::get('gemini_image_model') ?: 'gemini-3.1-flash-image');
        $base = rtrim((string) (getenv('GEMINI_API_TEST_URL') ?: 'https://generativelanguage.googleapis.com'), '/');
        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => ['responseModalities' => ['TEXT', 'IMAGE'], 'imageConfig' => ['aspectRatio' => '16:9', 'imageSize' => '2K']],
        ];
        $tries = [$model];
        if (!str_ends_with($model, '-preview')) {
            $tries[] = $model . '-preview'; // some models are still listed as previews in the Gemini API
        }
        $err = 'Gemini did not answer.';
        foreach ($tries as $m) {
            [$code, $body] = Http::postJson($base . '/v1beta/models/' . rawurlencode($m) . ':generateContent', $payload, ['x-goog-api-key: ' . $key], 120);
            $data = json_decode((string) $body, true);
            if ($code === 404) {
                $err = 'Gemini does not know the model ' . $model . '. Pick another in Integrations, Cover images.';
                continue;
            }
            if ($code !== 200 || !is_array($data)) {
                $msg = (string) ($data['error']['message'] ?? '');
                return ['ok' => false, 'error' => 'Gemini said: ' . ($msg !== '' ? mb_substr($msg, 0, 200) : 'error ' . $code)];
            }
            $bin = null;
            foreach (($data['candidates'][0]['content']['parts'] ?? []) as $p) { // take the last image: some models send a small one first
                $d = $p['inlineData'] ?? $p['inline_data'] ?? null;
                if (is_array($d) && str_starts_with((string) ($d['mimeType'] ?? $d['mime_type'] ?? ''), 'image/')) {
                    $bin = base64_decode((string) ($d['data'] ?? ''), true);
                }
            }
            if (!$bin) {
                $why = (string) ($data['candidates'][0]['finishReason'] ?? $data['promptFeedback']['blockReason'] ?? '');
                return ['ok' => false, 'error' => 'Gemini sent no image' . ($why !== '' ? ' (' . strtolower($why) . ')' : '') . '. Try rewording the description.'];
            }
            $img = @imagecreatefromstring($bin);
            if (!$img) {
                return ['ok' => false, 'error' => 'The image from Gemini could not be read.'];
            }
            $saved = self::save($img, $userId);
            return $saved ? ['ok' => true] + $saved : ['ok' => false, 'error' => 'The image could not be saved on the server.'];
        }
        return ['ok' => false, 'error' => $err];
    }
}
