<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PrivateStorage
{
    /**
     * Direktori dokumen sensitif yang wajib disimpan di disk privat (`local`).
     */
    public const PRIVATE_DIRECTORIES = [
        'contracts',
        'payment_proofs',
        'reimbursements',
        'expenses',
        'chat_attachments',
        'employees/photos',
    ];

    public const DISK = 'local';

    public static function normalize(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return null;
        }

        // Normalize slashes and strip leading /storage/ or /private-files/ if accidentally stored
        $trimmed = ltrim(str_replace('\\', '/', $trimmed), '/');
        foreach (['storage/', 'private-files/'] as $prefix) {
            if (str_starts_with($trimmed, $prefix)) {
                $trimmed = substr($trimmed, strlen($prefix));
            }
        }

        return $trimmed;
    }

    public static function isSafePrivatePath(?string $path): bool
    {
        $normalized = self::normalize($path);
        if ($normalized === null || str_contains($normalized, "\0") || str_contains($normalized, '..')) {
            return false;
        }

        return self::directoryOf($normalized) !== null;
    }

    public static function directoryOf(string $normalizedPath): ?string
    {
        foreach (self::PRIVATE_DIRECTORIES as $dir) {
            if (str_starts_with($normalizedPath, $dir . '/') && strlen($normalizedPath) > strlen($dir) + 1) {
                return $dir;
            }
        }

        return null;
    }

    public static function url(?string $path): ?string
    {
        $normalized = self::normalize($path);
        if ($normalized === null) {
            return null;
        }

        return '/private-files/' . $normalized;
    }

    public static function resolveDisk(?string $path): ?string
    {
        $normalized = self::normalize($path);
        if ($normalized === null) {
            return null;
        }

        if (Storage::disk(self::DISK)->exists($normalized)) {
            return self::DISK;
        }

        // Dual-disk fallback for legacy files not yet migrated from public disk
        if (Storage::disk('public')->exists($normalized)) {
            return 'public';
        }

        return null;
    }

    public static function exists(?string $path): bool
    {
        return self::resolveDisk($path) !== null;
    }

    public static function delete(?string $path): void
    {
        $normalized = self::normalize($path);
        if ($normalized === null) {
            return;
        }

        if (Storage::disk(self::DISK)->exists($normalized)) {
            Storage::disk(self::DISK)->delete($normalized);
        }

        if (Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }
}
