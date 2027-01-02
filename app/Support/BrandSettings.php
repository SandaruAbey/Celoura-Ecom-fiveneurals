<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BrandSettings
{
    public const DEFAULTS = [
        'nav_bg_color' => '#FAFAFA',
        'nav_text_color' => '#52525B',
        'nav_brand_text_color' => '#17171A',
        'accent_color' => '#F82BA9',
        'site_primary_color' => '#160E4B',
        'site_accent_color' => '#F82BA9',
        'site_navbar_bg' => '#FFFFFF',
        'site_brand_name_color' => '#F82BA9',
        'email_header_bg' => '#160E4B',
        'email_header_text' => '#FFFFFF',
        'email_accent_color' => '#F82BA9',
    ];

    protected ?Setting $cachedSetting = null;

    protected bool $loaded = false;

    public function setting(): ?Setting
    {
        if (! $this->loaded) {
            $this->loaded = true;
            try {
                if (Schema::hasTable('settings')) {
                    $this->cachedSetting = Setting::latest()->first();
                }
            } catch (Throwable) {
                $this->cachedSetting = null;
            }
        }

        return $this->cachedSetting;
    }

    public function refresh(): self
    {
        $this->loaded = false;
        $this->cachedSetting = null;

        return $this;
    }

    public function siteName(): string
    {
        $name = trim((string) ($this->setting()?->site_name ?? ''));

        return $name !== '' ? $name : (string) config('app.name', 'CelouraOnline');
    }

    public function navBgColor(): string
    {
        return $this->hexColor($this->setting()?->nav_bg_color, self::DEFAULTS['nav_bg_color']);
    }

    public function navTextColor(): string
    {
        return $this->hexColor($this->setting()?->nav_text_color, self::DEFAULTS['nav_text_color']);
    }

    public function navBrandTextColor(): string
    {
        return $this->hexColor($this->setting()?->nav_brand_text_color, self::DEFAULTS['nav_brand_text_color']);
    }

    public function accentColor(): string
    {
        return $this->hexColor($this->setting()?->accent_color, self::DEFAULTS['accent_color']);
    }

    public function sitePrimaryColor(): string
    {
        return $this->hexColor($this->setting()?->site_primary_color, self::DEFAULTS['site_primary_color']);
    }

    public function siteAccentColor(): string
    {
        return $this->hexColor($this->setting()?->site_accent_color, self::DEFAULTS['site_accent_color']);
    }

    public function siteNavbarBg(): string
    {
        return $this->hexColor($this->setting()?->site_navbar_bg, self::DEFAULTS['site_navbar_bg']);
    }

    public function siteBrandNameColor(): string
    {
        $raw = $this->setting()?->site_brand_name_color;
        if (is_string($raw) && preg_match('/^#[0-9A-Fa-f]{6}$/', trim($raw)) === 1) {
            return strtoupper(trim($raw));
        }

        return $this->siteAccentColor();
    }

    public function siteNavbarTextColor(): string
    {
        return $this->isDarkColor($this->siteNavbarBg()) ? '#FFFFFF' : $this->sitePrimaryColor();
    }

    public function emailHeaderBg(): string
    {
        $val = strtoupper($this->hexColor($this->setting()?->email_header_bg, self::DEFAULTS['email_header_bg']));

        return $val === '#17171A' ? '#160E4B' : $val;
    }

    public function emailHeaderText(): string
    {
        return $this->hexColor($this->setting()?->email_header_text, self::DEFAULTS['email_header_text']);
    }

    public function emailAccentColor(): string
    {
        $val = strtoupper($this->hexColor($this->setting()?->email_accent_color, self::DEFAULTS['email_accent_color']));

        return in_array($val, ['#F26B1D', '#A26831', '#3BB77E'], true) ? '#F82BA9' : $val;
    }

    /** The software the store runs on, and the company that develops it. Shown on every page, email, receipt and export. */
    public const PRODUCT_NAME = 'Vendra';

    public const DEVELOPER_NAME = 'FiveNeurals';

    public const DEVELOPER_URL = 'https://www.fiveneurals.com/';

    public function productName(): string
    {
        return self::PRODUCT_NAME;
    }

    public function developerName(): string
    {
        return self::DEVELOPER_NAME;
    }

    public function developerUrl(): string
    {
        return self::DEVELOPER_URL;
    }

    /** "© 2026 My Store. All rights reserved." */
    public function copyrightText(): string
    {
        return '© '.now()->year.' '.$this->siteName().'. All rights reserved.';
    }

    /** "Powered by Vendra • Developed by FiveNeurals" (plain text, for exports and PDFs). */
    public function creditText(): string
    {
        return 'Powered by '.self::PRODUCT_NAME.' • Developed by '.self::DEVELOPER_NAME;
    }

    public function logoUrl(): string
    {
        return $this->versionedBrandAsset('logo.webp');
    }

    public function logoWhiteUrl(): string
    {
        return $this->versionedBrandAsset('logo-white.webp');
    }

    /**
     * Use the white logo only when the background is dark AND the admin has not uploaded a newer main logo.
     * This ensures uploading a new main Logo in Settings immediately updates the website, sidebar, and emails
     * even if a separate white logo was not uploaded.
     */
    public function shouldUseWhiteLogo(string $bgHex): bool
    {
        if (! $this->isDarkColor($bgHex)) {
            return false;
        }

        [$logoPath] = $this->resolveBrandFile('logo.webp');
        [$whitePath] = $this->resolveBrandFile('logo-white.webp');

        if (! file_exists($whitePath)) {
            return false;
        }

        if (file_exists($logoPath) && filemtime($logoPath) > filemtime($whitePath) + 5) {
            return false;
        }

        return true;
    }

    /**
     * Automatically picks the regular logo on light sidebars and white logo on dark sidebars.
     */
    public function sidebarLogoUrl(): string
    {
        return $this->shouldUseWhiteLogo($this->navBgColor())
            ? $this->logoWhiteUrl()
            : $this->logoUrl();
    }

    /**
     * Picks white logo on dark storefront header/footer (when up-to-date), or the configured main logo.
     */
    public function storefrontLogoUrl(): string
    {
        return $this->shouldUseWhiteLogo($this->sitePrimaryColor())
            ? $this->logoWhiteUrl()
            : $this->logoUrl();
    }

    /**
     * Returns an email-client-safe PNG file path for embedding via CID ($message->embed()).
     */
    public function emailLogoPath(): ?string
    {
        $useWhite = $this->shouldUseWhiteLogo($this->emailHeaderBg());
        $webpName = $useWhite ? 'logo-white.webp' : 'logo.webp';
        $pngName = $useWhite ? 'logo-white-email.png' : 'logo-email.png';

        [$webpPath] = $this->resolveBrandFile($webpName);
        [$pngPath] = $this->resolveBrandFile($pngName);

        if (! file_exists($webpPath)) {
            [$webpPath] = $this->resolveBrandFile('logo.webp');
            [$pngPath] = $this->resolveBrandFile('logo-email.png');
        }

        if (! file_exists($webpPath)) {
            return null;
        }

        if (! file_exists($pngPath) || filemtime($pngPath) < filemtime($webpPath)) {
            $pngTarget = dirname($webpPath) . DIRECTORY_SEPARATOR . basename($pngPath);
            $this->ensurePngFromWebp($webpPath, $pngTarget);
            $pngPath = $pngTarget;
        }

        return file_exists($pngPath) ? $pngPath : $webpPath;
    }

    public function emailLogoUrl(): string
    {
        $useWhite = $this->shouldUseWhiteLogo($this->emailHeaderBg());
        $pngName = $useWhite ? 'logo-white-email.png' : 'logo-email.png';
        $webpName = $useWhite ? 'logo-white.webp' : 'logo.webp';

        [$webpFull] = $this->resolveBrandFile($webpName);
        [$pngFull, $pngRel] = $this->resolveBrandFile($pngName);

        if (file_exists($webpFull) && (! file_exists($pngFull) || filemtime($pngFull) < filemtime($webpFull))) {
            $pngTarget = dirname($webpFull) . DIRECTORY_SEPARATOR . $pngName;
            $this->ensurePngFromWebp($webpFull, $pngTarget);
            [$pngFull, $pngRel] = $this->resolveBrandFile($pngName);
        }

        if (file_exists($pngFull)) {
            return asset($pngRel) . '?v=' . filemtime($pngFull);
        }

        return $useWhite ? $this->logoWhiteUrl() : $this->logoUrl();
    }

    /**
     * Prefer uploaded logos in storage/app/public/branding (git-ignored, per-environment)
     * and fall back to the default tracked assets in public/assets/img/branding.
     *
     * @return array{0: string, 1: string}
     */
    protected function resolveBrandFile(string $filename): array
    {
        $storageFull = storage_path('app/public/branding/' . $filename);
        if (file_exists($storageFull)) {
            return [$storageFull, 'storage/branding/' . $filename];
        }

        return [public_path('assets/img/branding/' . $filename), 'assets/img/branding/' . $filename];
    }

    protected function versionedBrandAsset(string $filename): string
    {
        [$fullPath, $relativePath] = $this->resolveBrandFile($filename);
        $version = file_exists($fullPath) ? filemtime($fullPath) : 1;

        return asset($relativePath) . '?v=' . $version;
    }

    public function isDarkColor(string $hex): bool
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;

        return $yiq < 145;
    }

    public function rgba(string $hex, float $alpha = 0.12): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);

        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }

    public function darken(string $hex, float $factor = 0.18): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $r = max(0, (int) round($r * (1 - $factor)));
        $g = max(0, (int) round($g * (1 - $factor)));
        $b = max(0, (int) round($b * (1 - $factor)));

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }

    public function mixWithWhite(string $hex, float $tint = 0.12): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $r = (int) round($r * $tint + 255 * (1 - $tint));
        $g = (int) round($g * $tint + 255 * (1 - $tint));
        $b = (int) round($b * $tint + 255 * (1 - $tint));

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }

    protected function hexColor(?string $value, string $fallback): string
    {
        $value = trim((string) $value);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1 ? strtoupper($value) : $fallback;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    protected function hexToRgb(string $hex): array
    {
        $hex = ltrim($this->hexColor($hex, '#17171A'), '#');

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    protected function versionedAsset(string $relativePath): string
    {
        $fullPath = public_path($relativePath);
        $version = file_exists($fullPath) ? filemtime($fullPath) : 1;

        return asset($relativePath) . '?v=' . $version;
    }

    protected function ensurePngFromWebp(string $webpPath, string $pngPath): void
    {
        if (! function_exists('imagecreatefromwebp') || ! function_exists('imagepng')) {
            return;
        }

        try {
            $img = @imagecreatefromwebp($webpPath);
            if (! $img) {
                return;
            }
            imagealphablending($img, false);
            imagesavealpha($img, true);
            @imagepng($img, $pngPath);
            imagedestroy($img);
        } catch (Throwable) {
            // Fall back silently to webp if GD fails
        }
    }
}
