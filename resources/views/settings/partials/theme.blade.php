<div id="theme-settings" class="content">
    <form action="{{ route('settings.themesettings') }}" method="POST" id="themeSettingsForm">
        @csrf
        <div>
            <div class="content-header mb-4">
                <h6 class="mb-1">Theme &amp; Brand Colors</h6>
                <small class="text-muted">Customize colors for the Admin Dashboard, Storefront Website, and all Outgoing Emails.</small>
            </div>

            {{-- Section 1: Admin Dashboard --}}
            <div class="p-3 rounded-3 mb-4" style="background: #FAFAFA; border: 1px solid #EBEBED;">
                <div class="fw-semibold text-dark mb-1" style="font-size: 14px;">Admin Dashboard Sidebar &amp; Accent</div>
                <p class="text-muted mb-3" style="font-size: 12.5px;">Controls the left menu background, navigation text, top brand title, and active highlights.</p>

                <div class="row g-3">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="hexInput">Side Menu Background</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="hexInput" value="{{ brand()->navBgColor() }}" aria-label="Pick side menu background color">
                            <input id="hexInput" type="text" class="form-control adm-color-hex" name="navColor" value="{{ brand()->navBgColor() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="navTextColor">Side Menu Text</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="navTextColor" value="{{ brand()->navTextColor() }}" aria-label="Pick side menu text color">
                            <input id="navTextColor" type="text" class="form-control adm-color-hex" name="navTextColor" value="{{ brand()->navTextColor() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="navBrandTextColor">Top Brand Title Text</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="navBrandTextColor" value="{{ brand()->navBrandTextColor() }}" aria-label="Pick top brand title text color">
                            <input id="navBrandTextColor" type="text" class="form-control adm-color-hex" name="navBrandTextColor" value="{{ brand()->navBrandTextColor() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="accentColor">Admin Accent Color</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="accentColor" value="{{ brand()->accentColor() }}" aria-label="Pick admin accent color">
                            <input id="accentColor" type="text" class="form-control adm-color-hex" name="accentColor" value="{{ brand()->accentColor() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Website (Storefront) --}}
            <div class="p-3 rounded-3 mb-4" style="background: #FAFAFA; border: 1px solid #EBEBED;">
                <div class="fw-semibold text-dark mb-1" style="font-size: 14px;">Website (Storefront) Theme</div>
                <p class="text-muted mb-3" style="font-size: 12.5px;">Controls the customer-facing navbar, footer, headings, buttons, and highlights.</p>

                <div class="row g-3">
                    <div class="col-12 col-sm-4">
                        <label class="form-label" for="sitePrimaryColor">Website Footer &amp; Headings</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="sitePrimaryColor" value="{{ brand()->sitePrimaryColor() }}" aria-label="Pick website primary color">
                            <input id="sitePrimaryColor" type="text" class="form-control adm-color-hex" name="sitePrimaryColor" value="{{ brand()->sitePrimaryColor() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>

                    <div class="col-12 col-sm-4">
                        <label class="form-label" for="siteAccentColor">Website Buttons &amp; Highlights</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="siteAccentColor" value="{{ brand()->siteAccentColor() }}" aria-label="Pick website accent color">
                            <input id="siteAccentColor" type="text" class="form-control adm-color-hex" name="siteAccentColor" value="{{ brand()->siteAccentColor() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>

                    <div class="col-12 col-sm-4">
                        <label class="form-label" for="siteNavbarBg">Website Navbar Background</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="siteNavbarBg" value="{{ brand()->siteNavbarBg() }}" aria-label="Pick website navbar background color">
                            <input id="siteNavbarBg" type="text" class="form-control adm-color-hex" name="siteNavbarBg" value="{{ brand()->siteNavbarBg() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 3: Email Template Branding --}}
            <div class="p-3 rounded-3 mb-4" style="background: #FAFAFA; border: 1px solid #EBEBED;">
                <div class="fw-semibold text-dark mb-1" style="font-size: 14px;">Email Templates Branding</div>
                <p class="text-muted mb-3" style="font-size: 12.5px;">Applied automatically to all Order, Account, Invitation, Cart Reminder, and Promotion emails.</p>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-4">
                        <label class="form-label" for="emailHeaderBg">Email Header Background</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="emailHeaderBg" value="{{ brand()->emailHeaderBg() }}" aria-label="Pick email header background">
                            <input id="emailHeaderBg" type="text" class="form-control adm-color-hex" name="emailHeaderBg" value="{{ brand()->emailHeaderBg() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>

                    <div class="col-12 col-sm-4">
                        <label class="form-label" for="emailHeaderText">Email Header Text</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="emailHeaderText" value="{{ brand()->emailHeaderText() }}" aria-label="Pick email header text color">
                            <input id="emailHeaderText" type="text" class="form-control adm-color-hex" name="emailHeaderText" value="{{ brand()->emailHeaderText() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>

                    <div class="col-12 col-sm-4">
                        <label class="form-label" for="emailAccentColor">Email Buttons &amp; Accents</label>
                        <div class="adm-color-field">
                            <input type="color" class="adm-color-swatch" data-sync-target="emailAccentColor" value="{{ brand()->emailAccentColor() }}" aria-label="Pick email accent color">
                            <input id="emailAccentColor" type="text" class="form-control adm-color-hex" name="emailAccentColor" value="{{ brand()->emailAccentColor() }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                    </div>
                </div>

                {{-- Live Mini Email Preview --}}
                <div class="rounded-3 overflow-hidden" style="border: 1px solid #EBEBED; background: #FFFFFF; max-width: 480px;">
                    <div id="themeEmailPreviewHeader" class="d-flex align-items-center justify-content-between px-3 py-2" style="background: {{ brand()->emailHeaderBg() }}; color: {{ brand()->emailHeaderText() }};">
                        <div class="d-flex align-items-center gap-2">
                            <img id="themeEmailPreviewLogo"
                                src="{{ brand()->emailLogoUrl() }}"
                                data-logo-light="{{ brand()->logoUrl() }}"
                                data-logo-dark="{{ brand()->logoWhiteUrl() }}"
                                alt="" style="max-height: 26px; width: auto;">
                            <span class="fw-semibold" style="font-size: 14px;">{{ brand()->siteName() }}</span>
                        </div>
                        <span id="themeEmailPreviewBadge" style="font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; padding: 3px 8px; border-radius: 999px; background: {{ brand()->rgba(brand()->emailAccentColor(), 0.2) }}; color: {{ brand()->emailAccentColor() }};">Order Confirmation</span>
                    </div>
                    <div class="p-3 d-flex align-items-center justify-content-between gap-2">
                        <span class="text-muted" style="font-size: 12.5px;">Live preview of your email header &amp; button style</span>
                        <span id="themeEmailPreviewBtn" style="font-size: 12px; font-weight: 600; padding: 6px 12px; border-radius: 8px; background: {{ brand()->emailAccentColor() }}; color: #FFFFFF; white-space: nowrap;">View Order</span>
                    </div>
                </div>
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between gap-2 mt-3">
                <button type="submit" name="reset_defaults" value="1" class="btn btn-secondary">
                    <i class="bx bx-reset me-1" aria-hidden="true"></i>Reset to Defaults
                </button>
                <button class="btn btn-primary" type="submit">Save Theme &amp; Colors</button>
            </div>
        </div>
    </form>
</div>
