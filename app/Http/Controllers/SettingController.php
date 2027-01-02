<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Models\Setting;
use Spatie\Permission\Models\Role;

class SettingController extends Controller
{
    public function index(Request $req)
    {
        $setting = Setting::latest()->first();
        return view('settings.index', compact('setting'));
    }

    public function store(Request $req)
    {
        $req->validate([
            'site_name' => 'required|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'logo_white' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        $setting = Setting::latest()->first();

        $brandingDir = storage_path('app/public/branding');

        if ($req->hasFile('logo')) {
            File::ensureDirectoryExists($brandingDir);
            $logoFile = $req->file('logo');
            $logoPath = $brandingDir . DIRECTORY_SEPARATOR . 'logo.webp';
            $logoEmailPngPath = $brandingDir . DIRECTORY_SEPARATOR . 'logo-email.png';

            $this->saveBrandLogo($logoFile, $logoPath, $logoEmailPngPath);

            if ($setting) {
                $setting->update([
                    'logo' => 'storage/branding/logo.webp',
                ]);
            }
        }

        if ($req->hasFile('logo_white')) {
            File::ensureDirectoryExists($brandingDir);
            $logoWhiteFile = $req->file('logo_white');
            $logoWhitePath = $brandingDir . DIRECTORY_SEPARATOR . 'logo-white.webp';
            $logoWhiteEmailPngPath = $brandingDir . DIRECTORY_SEPARATOR . 'logo-white-email.png';

            $this->saveBrandLogo($logoWhiteFile, $logoWhitePath, $logoWhiteEmailPngPath);

            if ($setting) {
                $setting->update([
                    'logo_white' => 'storage/branding/logo-white.webp',
                ]);
            }
        }

        $siteName = trim((string) $req->input('site_name'));

        if ($setting) {
            $setting->update([
                'site_name' => $siteName,
            ]);
        }

        if (! app()->runningUnitTests()) {
            $envPath = base_path('.env');
            if (File::exists($envPath)) {
                $escaped = str_replace(['\\', '"', '$'], ['\\\\', '\"', '\$'], $siteName);
                $envContent = File::get($envPath);
                $envContent = preg_replace('/^APP_NAME=.*/m', "APP_NAME=\"{$escaped}\"", $envContent);
                $envContent = preg_replace('/^APP_FRONT_NAME=.*/m', "APP_FRONT_NAME=\"{$escaped}\"", $envContent);
                File::put($envPath, $envContent);
            }
        }

        brand()->refresh();

        return redirect()->back()->with('success', 'Settings updated successfully');
    }

    public function themeSettings(Request $request)
    {
        $setting = Setting::latest()->first();
        $defaults = \App\Support\BrandSettings::DEFAULTS;

        if ($request->boolean('reset_defaults')) {
            $colors = $defaults;
        } else {
            $hexRule = ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $validated = $request->validate([
                'navColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'navTextColor' => $hexRule,
                'navBrandTextColor' => $hexRule,
                'accentColor' => $hexRule,
                'sitePrimaryColor' => $hexRule,
                'siteAccentColor' => $hexRule,
                'siteNavbarBg' => $hexRule,
                'siteBrandNameColor' => $hexRule,
                'emailHeaderBg' => $hexRule,
                'emailHeaderText' => $hexRule,
                'emailAccentColor' => $hexRule,
            ]);

            $colors = [
                'nav_bg_color' => strtoupper($validated['navColor']),
                'nav_text_color' => strtoupper($validated['navTextColor'] ?? ($setting?->nav_text_color ?: $defaults['nav_text_color'])),
                'nav_brand_text_color' => strtoupper($validated['navBrandTextColor'] ?? ($setting?->nav_brand_text_color ?: $defaults['nav_brand_text_color'])),
                'accent_color' => strtoupper($validated['accentColor'] ?? ($setting?->accent_color ?: $defaults['accent_color'])),
                'site_primary_color' => strtoupper($validated['sitePrimaryColor'] ?? ($setting?->site_primary_color ?: $defaults['site_primary_color'])),
                'site_accent_color' => strtoupper($validated['siteAccentColor'] ?? ($setting?->site_accent_color ?: $defaults['site_accent_color'])),
                'site_navbar_bg' => strtoupper($validated['siteNavbarBg'] ?? ($setting?->site_navbar_bg ?: $defaults['site_navbar_bg'])),
                'site_brand_name_color' => strtoupper($validated['siteBrandNameColor'] ?? ($setting?->site_brand_name_color ?: $defaults['site_brand_name_color'])),
                'email_header_bg' => strtoupper($validated['emailHeaderBg'] ?? ($setting?->email_header_bg ?: $defaults['email_header_bg'])),
                'email_header_text' => strtoupper($validated['emailHeaderText'] ?? ($setting?->email_header_text ?: $defaults['email_header_text'])),
                'email_accent_color' => strtoupper($validated['emailAccentColor'] ?? ($setting?->email_accent_color ?: $defaults['email_accent_color'])),
            ];
        }

        if ($setting) {
            $setting->update($colors);
        }

        brand()->refresh();

        $msg = $request->boolean('reset_defaults')
            ? 'Theme colors reset to defaults.'
            : 'Theme & branding colors updated successfully!';

        return redirect()->back()->with('success', $msg);
    }


    public function modulesettings(Request $request)
    {
        $request->validate([
            'self_registration' => 'required|boolean',
            'forgot_password' => 'required|boolean',
            'admin_approvel_for_new_user' => 'required|boolean',
            'delete_own_profile' => 'required|boolean',
            'restore_users' => 'required|boolean',
            'customer_reviews' => 'required|boolean',
        ]);

        $setting = Setting::latest()->first();

        if ($setting) {
            $setting->update([
                'self_registration_enable' => $request->input('self_registration'),
                'forgot_password_enable' => $request->input('forgot_password'),
                'admin_approvel_for_new_user' => $request->input('admin_approvel_for_new_user'),
                'delete_own_profile' => $request->input('delete_own_profile'),
                'restore_users' => $request->input('restore_users'),
                'customer_reviews' => $request->input('customer_reviews'),
            ]);

            if ($request->input('restore_users') == 0) {
                $role = $roles = Role::all();
                foreach ($roles as $role) {
                    $role->revokePermissionTo('restore_user_management');
                }
            }
            return redirect()->back()->with('success', 'Module settings updated successfully!');
        } else {
            return redirect()->back()->with('danger', 'Settings not found!');
        }

    }

    public function authSettings(Request $request)
    {
        $request->validate([
            'enable_recaptcha' => 'required|boolean',
            'recaptcha_site_key' => 'nullable|string',
            'recaptcha_secret_key' => 'nullable|string',
        ]);

        $setting = Setting::latest()->first();

        if ($setting) {
            $setting->update([
                'enable_recaptcha' => $request->input('enable_recaptcha'),
                'recaptcha_site_key' => $request->input('recaptcha_site_key'),
                'recaptcha_secret_key' => $request->input('recaptcha_secret_key'),
            ]);
            return redirect()->back()->with('success', 'Auth settings updated successfully!');
        } else {
            return redirect()->back()->with('danger', 'Settings not found!');
        }
    }

    public function googleAuthSettings(Request $request)
    {
        $request->validate([
            'google_signin_enable' => 'required|boolean',
            'google_client_id' => 'nullable|string',
            'google_client_secret' => 'nullable|string',
            'google_redirect_uri' => 'nullable|string',
        ]);

        $setting = Setting::latest()->first();

        if ($setting) {
            $setting->update([
                'google_signin_enable' => $request->input('google_signin_enable'),
                'google_client_id' => $request->input('google_client_id'),
                'google_client_secret' => $request->input('google_client_secret'),
                'google_redirect_uri' => $request->input('google_redirect_uri'),
            ]);
            return redirect()->back()->with('success', 'Google Auth settings updated successfully!');
        } else {
            return redirect()->back()->with('danger', 'Settings not found!');
        }
    }

    private function saveBrandLogo($file, string $webpOutputPath, string $pngOutputPath): void
    {
        $imageInfo = @getimagesize($file->getPathname());
        $mimeType = $imageInfo['mime'] ?? $file->getMimeType();

        $image = match ($mimeType) {
            'image/jpeg' => imagecreatefromjpeg($file->getPathname()),
            'image/png' => imagecreatefrompng($file->getPathname()),
            'image/gif' => imagecreatefromgif($file->getPathname()),
            'image/webp' => imagecreatefromwebp($file->getPathname()),
            default => throw new \Exception('Unsupported image format'),
        };

        if (! $image) {
            throw new \Exception('Could not process uploaded image');
        }

        if (function_exists('imagepalettetotruecolor')) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        imagewebp($image, $webpOutputPath, 90);
        imagepng($image, $pngOutputPath);
        imagedestroy($image);
    }
}
