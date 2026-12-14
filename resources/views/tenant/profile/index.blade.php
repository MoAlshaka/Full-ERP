@extends('tenant.layouts.master')

@section('title', ___('My Profile'))

@section('content')
<div class="container-fluid animate-fade-in pt-3 px-0">
    <div class="row no-gutters">
        <div class="col-12">
            <!-- Profile Card -->
            <div class="card card-modern shadow-lg border-0 overflow-hidden">
                    <!-- Header with Immersive Design -->
                    <div class="card-header bg-gradient-primary text-white py-5 px-4 px-md-5 position-relative overflow-hidden"
                        style="min-height: 200px;">
                        <div class="header-decoration"></div>
                    </div>

                    <div class="card-body p-0 position-relative">
                        <form action="{{ route('tenant.profile.update') }}" method="POST" class="p-4 p-md-5 pt-0"
                            enctype="multipart/form-data">
                            @csrf

                            <!-- Avatar Upload Section (Floating) -->
                            <div class="row justify-content-center mb-5" style="margin-top: -75px;">
                                <div class="col-auto text-center" style="z-index: 5;">
                                    <div class="position-relative d-inline-block">
                                        <div class="avatar-preview-wrapper shadow-lg bg-white p-2"
                                            style="border-radius: 50%;">
                                            @if ($user->avatar_url)
                                                <img id="avatar-preview" src="{{ $user->avatar_url }}" alt="Profile"
                                                    class="rounded-circle"
                                                    style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #fff;">
                                            @else
                                                <div id="avatar-placeholder"
                                                    class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow-lg"
                                                    style="width: 140px; height: 140px; font-size: 60px; font-weight: 700; border: 4px solid #fff;">
                                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                                </div>
                                                <img id="avatar-preview" src="" alt="Profile"
                                                    class="rounded-circle d-none"
                                                    style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #fff;">
                                            @endif

                                            <label for="avatar-input" class="avatar-edit-badge"
                                                title="{{ ___('Change Photo') }}">
                                                <i class="fas fa-camera"></i>
                                                <input type="file" id="avatar-input" name="avatar" class="d-none"
                                                    accept="image/*">
                                            </label>
                                        </div>
                                        <div class="mt-3">
                                            <h2 class="font-weight-bold text-dark mb-0">{{ $user->name }}</h2>
                                            <p class="text-muted small mb-0">{{ $user->email }}</p>
                                            @if ($user->is_owner)
                                                <span
                                                    class="badge badge-soft-warning px-3 py-1 mt-2">{{ ___('System Owner') }}</span>
                                            @endif
                                        </div>
                                        @error('avatar')
                                            <span class="text-danger small d-block mt-2">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <!-- Left Column: Basic Info -->
                                <div class="col-lg-6 mb-5 mb-lg-0 border-right-desktop">
                                    <h5 class="font-weight-bold text-muted mb-4 text-uppercase small tracking-widest">
                                        <i class="fas fa-id-card mr-2 text-primary"></i> {{ ___('Personal Details') }}
                                    </h5>

                                    <div class="form-group mb-4">
                                        <label
                                            class="font-weight-600 text-dark mb-2 tracking-wide">{{ ___('Full Name') }}</label>
                                        <div class="fancy-input-group">
                                            <i class="fas fa-user icon"></i>
                                            <input type="text" name="name"
                                                class="form-control @error('name') is-invalid @enderror"
                                                value="{{ old('name', $user->name) }}" required>
                                        </div>
                                        @error('name')
                                            <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="form-group mb-4">
                                        <label
                                            class="font-weight-600 text-dark mb-2 tracking-wide">{{ ___('Email Address') }}</label>
                                        <div class="fancy-input-group">
                                            <i class="fas fa-envelope icon"></i>
                                            <input type="email" name="email"
                                                class="form-control @error('email') is-invalid @enderror"
                                                value="{{ old('email', $user->email) }}" required>
                                        </div>
                                        @error('email')
                                            <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Right Column: Security -->
                                <div class="col-lg-6 px-lg-5">
                                    <h5 class="font-weight-bold text-muted mb-4 text-uppercase small tracking-widest">
                                        <i class="fas fa-shield-alt mr-2 text-danger"></i> {{ ___('Security Gate') }}
                                    </h5>

                                    <div class="form-group mb-4">
                                        <label
                                            class="font-weight-600 text-dark mb-2 tracking-wide">{{ ___('Verify Current Password') }}</label>
                                        <div class="fancy-input-group">
                                            <i class="fas fa-lock icon"></i>
                                            <input type="password" name="current_password"
                                                class="form-control @error('current_password') is-invalid @enderror"
                                                placeholder="{{ ___('Type current password to save') }}">
                                        </div>
                                        @error('current_password')
                                            <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-4">
                                                <label
                                                    class="font-weight-600 text-dark mb-2 tracking-wide">{{ ___('New Password') }}</label>
                                                <input type="password" name="new_password"
                                                    class="form-control px-4 py-3 bg-light border-0" placeholder="••••••••">
                                                @error('new_password')
                                                    <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-4">
                                                <label
                                                    class="font-weight-600 text-dark mb-2 tracking-wide">{{ ___('Confirm') }}</label>
                                                <input type="password" name="new_password_confirmation"
                                                    class="form-control px-4 py-3 bg-light border-0" placeholder="••••••••">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-5 text-right">
                                        <button type="submit" class="btn btn-modern-primary btn-block py-3 shadow-lg">
                                            <i class="fas fa-save mr-2"></i> {{ ___('Update My Records') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.getElementById('avatar-input').onchange = function(evt) {
                const file = this.files[0];
                if (file) {
                    const preview = document.getElementById('avatar-preview');
                    const placeholder = document.getElementById('avatar-placeholder');
                    const secondaryPreview = document.getElementById('avatar-preview-new');

                    const url = URL.createObjectURL(file);

                    if (preview) {
                        preview.src = url;
                        preview.classList.remove('d-none');
                    }

                    if (secondaryPreview) {
                        secondaryPreview.src = url;
                        secondaryPreview.classList.remove('d-none');
                    }

                    if (placeholder) {
                        placeholder.classList.remove('d-flex');
                        placeholder.classList.add('d-none');
                        placeholder.style.display = 'none';
                    }
                }
            }
        </script>
    @endpush

    <style>
        /* Hide the default content header to prevent overlap and save space */
        .content-header {
            display: none !important;
        }

        .avatar-preview-wrapper {
            position: relative;
            display: inline-block;
            border-radius: 50%;
            padding: 5px;
            background: #fff;
        }

        .avatar-edit-badge {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 40px;
            height: 40px;
            background: #4e73df;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 3px solid #fff;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .avatar-edit-badge:hover {
            background: #224abe;
            transform: scale(1.1);
        }

        .bg-gradient-primary {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            position: relative;
            min-height: 180px;
        }

        @media (max-width: 767.98px) {
            .mt-n5-mobile {
                margin-top: -60px;
            }
        }

        .header-decoration {
            position: absolute;
            top: -20%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            z-index: 1;
        }

        .card-modern {
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1) !important;
            background: #fff;
        }

        .profile-avatar {
            border: 5px solid rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease;
        }

        .profile-avatar:hover {
            transform: scale(1.05);
        }

        .bg-primary-soft {
            background-color: rgba(78, 115, 223, 0.1);
        }

        .bg-danger-soft {
            background-color: rgba(231, 74, 59, 0.1);
        }

        .rounded-xl {
            border-radius: 15px;
        }

        .fancy-input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .fancy-input-group .icon {
            position: absolute;
            left: 15px;
            color: #b7b9cc;
            z-index: 10;
        }

        .fancy-input-group .form-control {
            padding-left: 45px !important;
            height: 55px;
            border: 2px solid #f8f9fc;
            background: #f8f9fc;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .fancy-input-group .form-control:focus {
            background: #fff;
            border-color: #4e73df;
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.1);
        }

        .border-right-desktop {
            border-right: 1px solid #e3e6f0;
        }

        @media (max-width: 991.98px) {
            .border-right-desktop {
                border-right: none;
                border-bottom: 1px solid #e3e6f0;
                padding-bottom: 2rem;
            }
        }

        .btn-modern-primary {
            background: #4e73df;
            border: none;
            color: #fff;
            border-radius: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }

        .btn-modern-primary:hover {
            background: #224abe;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(34, 74, 190, 0.3) !important;
        }

        .tracking-wide {
            letter-spacing: 0.5px;
        }

        .tracking-widest {
            letter-spacing: 2px;
        }
    </style>
@endsection
