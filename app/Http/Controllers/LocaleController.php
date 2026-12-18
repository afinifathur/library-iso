<?php

namespace App\Http\Controllers;

use App\Support\UiLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function toggle(Request $request): RedirectResponse
    {
        $current = $request->session()->get('ui_mode', UiLocale::MODE_DEFAULT);
        $next = $current === UiLocale::MODE_MANDARIN
            ? UiLocale::MODE_DEFAULT
            : UiLocale::MODE_MANDARIN;

        $request->session()->put('ui_mode', $next);

        $target = $this->resolveSafeRedirect($request);

        return redirect()->to($target);
    }

    protected function resolveSafeRedirect(Request $request): string
    {
        $fallback = route('dashboard.index');
        $candidate = $request->input('redirect_to') ?: url()->previous();

        if (! is_string($candidate)) {
            return $fallback;
        }

        $candidate = trim($candidate);
        if ($candidate === '' || str_contains($candidate, '\\') || preg_match('/[\x00-\x1F\x7F]/', $candidate)) {
            return $fallback;
        }

        $baseUrl = rtrim($request->getBaseUrl(), '/');   // e.g. /Library-ISO/public/index.php
        $basePath = rtrim($request->getBasePath(), '/'); // e.g. /Library-ISO/public

        // Case 1: Internal relative path (must start with single '/' and not '//')
        if (str_starts_with($candidate, '/')) {
            if (str_starts_with($candidate, '//')) {
                return $fallback;
            }

            $parsed = parse_url($candidate);
            if (! is_array($parsed) || ! empty($parsed['host']) || ! empty($parsed['scheme'])) {
                return $fallback;
            }

            $path = $parsed['path'] ?? '/';
            $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
            $routePath = $this->stripBasePrefix($path, $baseUrl, $basePath);

            // Return route-relative path so Laravel prepends $baseUrl exactly once
            return $routePath . $query;
        }

        // Case 2: Absolute URL (must be http/https and same host as request or app.url)
        $parsed = parse_url($candidate);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return $fallback;
        }

        $scheme = strtolower($parsed['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $reqHost = $request->getHost();
        if (! in_array($parsed['host'], array_filter([$reqHost, $appHost]), true)) {
            return $fallback;
        }

        $path = $parsed['path'] ?? '/';
        $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        $routePath = $this->stripBasePrefix($path, $baseUrl, $basePath);

        // Return route-relative path so Laravel's redirect()->to() builds the exact single-prefix URL
        return $routePath . $query;
    }

    protected function stripBasePrefix(string $path, string $baseUrl, string $basePath): string
    {
        if ($baseUrl !== '') {
            while ($path === $baseUrl || str_starts_with($path, $baseUrl . '/')) {
                $path = substr($path, strlen($baseUrl)) ?: '/';
            }
        }

        if ($basePath !== '' && $basePath !== $baseUrl) {
            while ($path === $basePath || str_starts_with($path, $basePath . '/')) {
                $path = substr($path, strlen($basePath)) ?: '/';
            }
        }

        return str_starts_with($path, '/') ? $path : '/' . $path;
    }
}
