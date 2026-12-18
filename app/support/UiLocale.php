<?php

namespace App\Support;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;

class UiLocale
{
    public const MODE_DEFAULT = 'default';
    public const MODE_MANDARIN = 'zh_TW';

    public static function isMandarin(): bool
    {
        return App::getLocale() === self::MODE_MANDARIN;
    }

    public static function t(string $key, string $default): string
    {
        if (! self::isMandarin()) {
            return $default;
        }

        $fullKey = "ui.{$key}";

        return Lang::has($fullKey, self::MODE_MANDARIN)
            ? (string) __($fullKey, [], self::MODE_MANDARIN)
            : $default;
    }

    public static function category(?string $code, ?string $defaultName = null): string
    {
        $fallback = $defaultName ?? ($code ?? '-');
        if (! self::isMandarin() || empty($code)) {
            return $fallback;
        }

        return self::t("categories.{$code}", $fallback);
    }

    public static function department(?string $code, ?string $defaultName = null): string
    {
        $fallback = $defaultName ?? ($code ?? '-');
        if (! self::isMandarin() || empty($code)) {
            return $fallback;
        }

        return self::t("departments.{$code}", $fallback);
    }

    public static function status(?string $status, ?string $defaultLabel = null): string
    {
        $fallback = $defaultLabel ?? ($status ?? '-');
        if (! self::isMandarin() || empty($status)) {
            return $fallback;
        }

        return self::t("statuses." . strtolower(trim($status)), $fallback);
    }

    public static function relationType(?string $type): string
    {
        if (! self::isMandarin() || empty($type)) {
            return $type ?? '-';
        }

        return self::t("relation_types.{$type}", $type);
    }

    public static function semanticRole(?string $role, ?string $defaultLabel = null): ?string
    {
        if ($role === null || $role === '') {
            return $defaultLabel;
        }

        $fallback = $defaultLabel ?? $role;
        if (! self::isMandarin()) {
            return $fallback;
        }

        return self::t("semantic_roles.{$role}", $fallback);
    }

    public static function origin(?string $origin): string
    {
        if (! self::isMandarin() || empty($origin)) {
            return $origin ?? '-';
        }

        return self::t("origins.{$origin}", $origin);
    }
}
