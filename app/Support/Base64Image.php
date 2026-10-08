<?php

namespace App\Support;

final class Base64Image
{
    // A 1.5 MB image uses at most 2,000,000 Base64 characters.
    public const MAX_BYTES = 1_500_000;
    public const MAX_ENCODED_LENGTH = 2_000_100;

    /** Decode and validate JPEG, PNG, or WebP data sent as Base64. */
    public static function decode(string $payload): ?string
    {
        if (str_starts_with($payload, 'data:')) {
            if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+\/]+={0,2})$/i', $payload, $matches)) {
                return null;
            }
            $payload = $matches[2];
        }

        if ($payload === '' || strlen($payload) > self::MAX_ENCODED_LENGTH) {
            return null;
        }

        $bytes = base64_decode($payload, true);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }

        $image = @getimagesizefromstring($bytes);
        if (!$image || !in_array($image['mime'] ?? null, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $width = (int) ($image[0] ?? 0);
        $height = (int) ($image[1] ?? 0);
        if ($width < 1 || $height < 1 || $width > 4000 || $height > 4000 || $width * $height > 12_000_000) {
            return null;
        }

        return $bytes;
    }

    public static function extension(string $bytes): string
    {
        $image = @getimagesizefromstring($bytes);

        return match ($image['mime'] ?? null) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }
}
