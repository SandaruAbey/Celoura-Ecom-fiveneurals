<div id="general-settings" class="content col-12">
    <form action="{{ route('settings.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="col-md-12">
            <div class="content-header mb-3">
                <h6 class="mb-0">General Settings</h6>
                <small class="text-muted">Branding applied across the Admin Dashboard, Storefront Website, and all Emails.</small>
            </div>
            <div class="row g-3">
                <div class="col-sm-12">
                    <label class="form-label" for="site_name">Site Name</label>
                    <input type="text" id="site_name" name="site_name" class="form-control" required
                        placeholder="Serendib Aromas" value="{{ brand()->siteName() }}" />
                    <p class="form-text">
                        Displayed in the Admin Dashboard sidebar, Website header &amp; footer, and all outgoing emails.
                    </p>
                    @if ($errors->has('site_name'))
                        <div class="text-danger mt-1" style="font-size: 13px;">
                            <span>{{ $errors->first('site_name') }}</span>
                        </div>
                    @endif
                </div>

                <div class="col-sm-12 col-md-6">
                    <label class="form-label" for="logo">Logo (Light Backgrounds)</label>
                    <input type="file" id="logo" name="logo" class="form-control" accept="image/*" />
                    <p class="form-text">
                        Used on the Admin Dashboard top logo (light sidebar), light website headers, and light email headers. PNG or WebP recommended (max 2MB).
                    </p>
                    <div class="mt-2 p-3 rounded-3 d-inline-block" style="background: #FAFAFA; border: 1px solid #EBEBED;">
                        <img src="{{ brand()->logoUrl() }}" alt="Current Logo" style="max-height: 44px; width: auto; display: block;">
                        <small class="text-muted d-block mt-1">Current light-background logo</small>
                    </div>
                    @if ($errors->has('logo'))
                        <div class="text-danger mt-1" style="font-size: 13px;">
                            <span>{{ $errors->first('logo') }}</span>
                        </div>
                    @endif
                </div>

                <div class="col-sm-12 col-md-6">
                    <label class="form-label" for="logo_white">Logo White (Dark Backgrounds)</label>
                    <input type="file" id="logo_white" name="logo_white" class="form-control" accept="image/*" />
                    <p class="form-text">
                        Used on the Website dark header &amp; footer, dark Admin sidebars, and dark email headers. PNG or WebP recommended (max 2MB).
                    </p>
                    <div class="mt-2 p-3 rounded-3 d-inline-block" style="background-color: {{ brand()->emailHeaderBg() }}; border: 1px solid #27272A;">
                        <img src="{{ brand()->logoWhiteUrl() }}" alt="Current White Logo" style="max-height: 44px; width: auto; display: block;">
                        <small class="d-block mt-1" style="color: rgba(255,255,255,0.75);">Current dark-background logo</small>
                    </div>
                    @if ($errors->has('logo_white'))
                        <div class="text-danger mt-1" style="font-size: 13px;">
                            <span>{{ $errors->first('logo_white') }}</span>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-12 d-flex justify-content-end mt-4">
                <button class="btn btn-primary" type="submit">Update General Settings</button>
            </div>
        </div>
    </form>
</div>
