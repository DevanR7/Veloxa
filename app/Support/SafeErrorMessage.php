<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use PDOException;
use Throwable;

class SafeErrorMessage
{
    public const DEFAULT_MESSAGE = 'Terjadi kesalahan pada sistem. Silakan coba lagi atau hubungi administrator.';

    /**
     * Pola string teknis yang tidak boleh bocor ke pengguna akhir.
     */
    private const TECHNICAL_PATTERNS = [
        '/SQLSTATE\[/i',
        '/\b(Base table|Column not found|Integrity constraint|Duplicate entry|Syntax error or access violation|Unknown column|Deadlock found)\b/i',
        '/\b(PDOException|QueryException|ErrorException|TypeError|BindingResolutionException)\b/i',
        '/\b(Call to undefined|Undefined array key|Undefined variable|Undefined property|Attempt to read property|Attempt to assign property|Argument #\d+|must be of type)\b/i',
        '/\b(failed to open stream|No such file or directory|Permission denied|fopen\(|file_get_contents\(|unlink\()\b/i',
        '/\b(cURL error|Connection refused|Connection timed out|Could not resolve host|SSL certificate)\b/i',
        '/\bStack trace:/i',
        '/(?:[A-Z]:\\\\|\/(?:var|home|usr|etc|srv|opt)\/|vendor[\/\\\\])/i',
        '/\bClass "[^"]+" not found\b/i',
    ];

    /**
     * Kembalikan pesan error yang aman ditampilkan ke user dari sebuah Throwable.
     * Pesan bisnis/domain yang bersih tetap diteruskan; error teknis diganti fallback.
     */
    public static function fromException(Throwable $e, string $fallback = self::DEFAULT_MESSAGE): string
    {
        if (
            $e instanceof QueryException
            || $e instanceof PDOException
            || $e instanceof \Error
            || $e instanceof \ErrorException
            || $e instanceof \GuzzleHttp\Exception\GuzzleException
            || $e instanceof \League\Flysystem\FilesystemException
        ) {
            return $fallback;
        }

        return self::sanitizeText($e->getMessage(), $fallback) ?? $fallback;
    }

    /**
     * Catat detail lengkap exception ke log dan kembalikan pesan aman untuk user.
     */
    public static function reportAndMessage(Throwable $e, string $context, string $fallback = self::DEFAULT_MESSAGE): string
    {
        Log::error($context . ': ' . $e->getMessage(), [
            'exception_class' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        return self::fromException($e, $fallback);
    }

    /**
     * Sanitasi teks error bebas (flash message / JSON message) sebelum dikirim ke client.
     */
    public static function sanitizeText(?string $message, string $fallback = self::DEFAULT_MESSAGE): ?string
    {
        if ($message === null) {
            return null;
        }

        $trimmed = trim($message);
        if ($trimmed === '') {
            return $fallback;
        }

        if (self::looksTechnical($trimmed)) {
            return $fallback;
        }

        return $trimmed;
    }

    public static function looksTechnical(string $message): bool
    {
        if (strlen($message) > 400 && (str_contains($message, '#0 ') || str_contains($message, 'SQL:'))) {
            return true;
        }

        foreach (self::TECHNICAL_PATTERNS as $pattern) {
            if (preg_match($pattern, $message) === 1) {
                return true;
            }
        }

        return false;
    }
}
