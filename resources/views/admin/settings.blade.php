@extends('admin.layout')

@section('title', 'Website settings')
@section('content')
    <div class="admin-heading">
        <div>
            <span class="eyebrow">SITE CONFIGURATION</span>
            <h1>Website settings</h1>
        </div>
        <span class="admin-status-pill is-live"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Configuration</span>
    </div>

    <section class="admin-settings-overview" aria-label="Current website configuration">
        <article><span>Company</span><strong>{{ $settings->get('company_name') ?: 'MatechGrid Softwares' }}</strong></article>
        <article><span>Public email</span><strong>{{ $settings->get('email') ?: 'Not set' }}</strong></article>
        <article><span>Phone</span><strong>{{ $settings->get('phone') ?: 'Not set' }}</strong></article>
        <article><span>Brand assets</span><strong>{{ $settings->get('logo') ? 'Custom logo' : 'Built-in logo' }} · {{ $settings->get('favicon') ? 'Custom favicon' : 'Built-in favicon' }}</strong></article>
    </section>

    <form method="post" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}" class="admin-settings-form">
        @csrf
        @method('PUT')
        <section class="admin-box">
            <div class="admin-settings-section-heading"><span class="admin-settings-icon"><i class="fa-solid fa-image" aria-hidden="true"></i></span><div><h2>Brand assets</h2><p>Set the corporate logo, favicon, and hero images used on the public website.</p></div></div>
            <div class="admin-form">
                <label>Company logo<input type="file" name="logo_upload" accept="image/*"><img src="{{ $settings->get('logo') ? \Illuminate\Support\Facades\Storage::disk('public')->url($settings->get('logo')) : asset(config('brand.default_logo')) }}" alt="Active company logo" class="admin-settings-logo">@if($settings->get('logo'))<span class="admin-settings-remove"><input type="checkbox" name="remove_logo" value="1"> Restore built-in logo</span>@else<small>Built-in logo is currently active. Upload a new image to replace it.</small>@endif</label>
                <label>Favicon image<input type="file" name="favicon_upload" accept="image/png,image/jpeg,image/webp"><img src="{{ $settings->get('favicon') ? \Illuminate\Support\Facades\Storage::disk('public')->url($settings->get('favicon')) : asset(config('brand.default_favicon')) }}" alt="Active favicon" class="admin-settings-favicon">@if($settings->get('favicon'))<span class="admin-settings-remove"><input type="checkbox" name="remove_favicon" value="1"> Restore built-in favicon</span>@else<small>Built-in favicon is currently active. Upload a new image to replace it.</small>@endif</label>
                <label class="full">About page hero image<input type="file" name="about_hero_image_upload" accept="image/*"><small>Upload an image to use on the About page.</small><img src="{{ $settings->get('about_hero_image') ? \Illuminate\Support\Facades\Storage::disk('public')->url($settings->get('about_hero_image')) : config('brand.default_about_hero') }}" alt="Active About page hero image" class="admin-settings-hero-preview">@if($settings->get('about_hero_image'))<span class="admin-settings-remove"><input type="checkbox" name="remove_about_hero_image" value="1"> Restore built-in About image</span>@else<small>Built-in About image is currently active. Upload a new image to replace it.</small>@endif</label>
                <label class="full">Services page hero image<input type="file" name="services_hero_image_upload" accept="image/*"><small>Upload an image to use on the Services page.</small><img src="{{ $settings->get('services_hero_image') ? \Illuminate\Support\Facades\Storage::disk('public')->url($settings->get('services_hero_image')) : config('brand.default_services_hero') }}" alt="Active Services page hero image" class="admin-settings-hero-preview">@if($settings->get('services_hero_image'))<span class="admin-settings-remove"><input type="checkbox" name="remove_services_hero_image" value="1"> Restore built-in Services image</span>@else<small>Built-in Services image is currently active. Upload a new image to replace it.</small>@endif</label>
            </div>
        </section>

        <section class="admin-box">
            <div class="admin-settings-section-heading"><span class="admin-settings-icon"><i class="fa-solid fa-building" aria-hidden="true"></i></span><div><h2>Company profile</h2><p>These details identify the company across the website.</p></div></div>
            <div class="admin-form">
                <label>Company name<input name="company_name" value="{{ old('company_name', $settings->get('company_name', 'MatechGrid Softwares')) }}" required></label>
                <label>Tagline<input name="tagline" value="{{ old('tagline', $settings->get('tagline', 'Building Technology. Powering Businesses.')) }}"></label>
                <label class="full">Address<textarea name="address">{{ old('address', $settings->get('address')) }}</textarea></label>
            </div>
        </section>

        <section class="admin-box">
            <div class="admin-settings-section-heading"><span class="admin-settings-icon"><i class="fa-solid fa-address-card" aria-hidden="true"></i></span><div><h2>Contact details</h2><p>Public contact methods and the address used for new inquiry notifications.</p></div></div>
            <div class="admin-form">
                <label>Public email<input type="email" name="email" value="{{ old('email', $settings->get('email')) }}"></label>
                <label>Phone<input name="phone" value="{{ old('phone', $settings->get('phone')) }}"></label>
                <label>WhatsApp number<input name="whatsapp" value="{{ old('whatsapp', $settings->get('whatsapp')) }}"></label>
                <label>Inquiry notification email<input type="email" name="inquiry_notification_email" value="{{ old('inquiry_notification_email', $settings->get('inquiry_notification_email')) }}"></label>
            </div>
        </section>

        <section class="admin-box">
            <div class="admin-settings-section-heading"><span class="admin-settings-icon"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i></span><div><h2>Footer and social links</h2><p>Manage the public footer description, copyright line, and social profiles.</p></div></div>
            <div class="admin-form">
                <label class="full">Footer description<textarea name="footer_description">{{ old('footer_description', $settings->get('footer_description')) }}</textarea></label>
                <label class="full">Copyright text <small>Available tokens: {year}, {company}</small><input name="copyright_text" value="{{ old('copyright_text', $settings->get('copyright_text')) }}"></label>
                <label>LinkedIn URL<input type="url" name="linkedin_url" value="{{ old('linkedin_url', $settings->get('linkedin_url')) }}"></label>
                <label>Facebook URL<input type="url" name="facebook_url" value="{{ old('facebook_url', $settings->get('facebook_url')) }}"></label>
                <label>Instagram URL<input type="url" name="instagram_url" value="{{ old('instagram_url', $settings->get('instagram_url')) }}"></label>
            </div>
        </section>

        <div class="admin-settings-save"><p>Mail server credentials remain in the app environment configuration.</p><button class="button"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save website settings</button></div>
    </form>
@endsection
