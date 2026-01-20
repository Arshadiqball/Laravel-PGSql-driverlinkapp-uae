@extends('admin.layout.layout')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0">Settings</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Settings</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Application Settings</h5>
                </div>
                <div class="card-body">
                    <form id="settingsForm" method="POST" action="{{ route('admin.settings.update') }}">
                        @csrf
                        
                        <!-- General Settings -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3"><i class="ri-settings-3-line me-2"></i>General Settings</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="site_name" class="form-label">Site Name</label>
                                <input type="text" class="form-control" id="site_name" name="site_name" 
                                       value="{{ $settings->site_name }}" placeholder="Enter site name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="support_email" class="form-label">Support Email</label>
                                <input type="email" class="form-control" id="support_email" name="support_email" 
                                       value="{{ $settings->support_email }}" placeholder="support@example.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="support_dial_code" class="form-label">Support Dial Code</label>
                                <input type="text" class="form-control" id="support_dial_code" name="support_dial_code" 
                                       value="{{ $settings->support_dial_code }}" placeholder="+971">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="support_phone" class="form-label">Support Phone</label>
                                <input type="text" class="form-control" id="support_phone" name="support_phone" 
                                       value="{{ $settings->support_phone }}" placeholder="Enter phone number">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="site_description" class="form-label">Site Description</label>
                                <textarea class="form-control" id="site_description" name="site_description" 
                                          rows="3" placeholder="Enter site description">{{ $settings->site_description }}</textarea>
                            </div>
                        </div>

                        <hr>

                        <!-- Social Media Links -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3"><i class="ri-share-line me-2"></i>Social Media Links</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="facebook_url" class="form-label"><i class="ri-facebook-fill me-1"></i>Facebook URL</label>
                                <input type="url" class="form-control" id="facebook_url" name="facebook_url" 
                                       value="{{ $settings->facebook_url }}" placeholder="https://facebook.com/...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="twitter_url" class="form-label"><i class="ri-twitter-fill me-1"></i>Twitter URL</label>
                                <input type="url" class="form-control" id="twitter_url" name="twitter_url" 
                                       value="{{ $settings->twitter_url }}" placeholder="https://twitter.com/...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="instagram_url" class="form-label"><i class="ri-instagram-line me-1"></i>Instagram URL</label>
                                <input type="url" class="form-control" id="instagram_url" name="instagram_url" 
                                       value="{{ $settings->instagram_url }}" placeholder="https://instagram.com/...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="linkedin_url" class="form-label"><i class="ri-linkedin-fill me-1"></i>LinkedIn URL</label>
                                <input type="url" class="form-control" id="linkedin_url" name="linkedin_url" 
                                       value="{{ $settings->linkedin_url }}" placeholder="https://linkedin.com/...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="youtube_url" class="form-label"><i class="ri-youtube-fill me-1"></i>YouTube URL</label>
                                <input type="url" class="form-control" id="youtube_url" name="youtube_url" 
                                       value="{{ $settings->youtube_url }}" placeholder="https://youtube.com/...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tiktok_url" class="form-label"><i class="ri-music-2-line me-1"></i>TikTok URL</label>
                                <input type="url" class="form-control" id="tiktok_url" name="tiktok_url" 
                                       value="{{ $settings->tiktok_url }}" placeholder="https://tiktok.com/...">
                            </div>
                        </div>

                        <hr>

                        <!-- Notification Settings -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3"><i class="ri-notification-3-line me-2"></i>Notification Settings</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="notification_radius" class="form-label">Notification Radius (KM)</label>
                                <input type="number" class="form-control" id="notification_radius" name="notification_radius" 
                                       value="{{ $settings->notification_radius }}" min="1" max="100" step="0.1" 
                                       placeholder="5">
                                <small class="form-text text-muted">Radius in kilometers for sending notifications to nearby users</small>
                            </div>
                        </div>

                        <hr>

                        <!-- Contact Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3"><i class="ri-map-pin-line me-2"></i>Contact Information</h6>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="contact_address" class="form-label">Address</label>
                                <textarea class="form-control" id="contact_address" name="contact_address" 
                                          rows="2" placeholder="Enter full address">{{ $settings->contact_address }}</textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_city" class="form-label">City</label>
                                <input type="text" class="form-control" id="contact_city" name="contact_city" 
                                       value="{{ $settings->contact_city }}" placeholder="Enter city">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_state" class="form-label">State/Province</label>
                                <input type="text" class="form-control" id="contact_state" name="contact_state" 
                                       value="{{ $settings->contact_state }}" placeholder="Enter state">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_country" class="form-label">Country</label>
                                <input type="text" class="form-control" id="contact_country" name="contact_country" 
                                       value="{{ $settings->contact_country }}" placeholder="Enter country">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_zipcode" class="form-label">Zipcode</label>
                                <input type="text" class="form-control" id="contact_zipcode" name="contact_zipcode" 
                                       value="{{ $settings->contact_zipcode }}" placeholder="Enter zipcode">
                            </div>
                        </div>

                        <hr>

                        <!-- App Settings -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3"><i class="ri-smartphone-line me-2"></i>App Settings</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="android_app_url" class="form-label"><i class="ri-android-line me-1"></i>Android App URL</label>
                                <input type="url" class="form-control" id="android_app_url" name="android_app_url" 
                                       value="{{ $settings->android_app_url }}" placeholder="https://play.google.com/...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="ios_app_url" class="form-label"><i class="ri-apple-line me-1"></i>iOS App URL</label>
                                <input type="url" class="form-control" id="ios_app_url" name="ios_app_url" 
                                       value="{{ $settings->ios_app_url }}" placeholder="https://apps.apple.com/...">
                            </div>
                            <div class="col-md-6 mb-3 d-none">
                                <label for="app_version" class="form-label">App Version</label>
                                <input type="text" class="form-control" id="app_version" name="app_version" 
                                       value="{{ $settings->app_version }}" placeholder="1.0.0">
                            </div>
                            <div class="col-md-6 mb-3  d-none">
                                <label for="force_update" class="form-label">Force Update</label>
                                <select class="form-select" id="force_update" name="force_update">
                                    <option value="0" {{ $settings->force_update == 0 ? 'selected' : '' }}>No</option>
                                    <option value="1" {{ $settings->force_update == 1 ? 'selected' : '' }}>Yes</option>
                                </select>
                                <small class="form-text text-muted">Force users to update the app to the latest version</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="ri-save-line me-1"></i>Save Settings
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="ri-refresh-line me-1"></i>Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#settingsForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<i class="ri-loader-4-line spinner-border spinner-border-sm me-1"></i>Saving...');
        
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success || response.status === "1") {
                    toastr.success(response.message || 'Settings updated successfully!');
                } else {
                    toastr.error(response.message || 'Failed to update settings');
                }
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors || {};
                let errorMessage = 'Failed to update settings. ';
                
                if (Object.keys(errors).length > 0) {
                    errorMessage += Object.values(errors).flat().join(', ');
                } else {
                    errorMessage += xhr.responseJSON?.message || 'Please try again.';
                }
                
                toastr.error(errorMessage);
            },
            complete: function() {
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
});
</script>
@endpush
