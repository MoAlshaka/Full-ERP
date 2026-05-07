<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ___('Admin Portal') }} | ERP System</title>
    
    @include('admin.layouts.header')
    
    <style>
        :root {
            --primary: #6366f1;
            --primary-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        }

        body {
            background-color: #f8fafc;
            height: 100vh;
            display: flex;
            overflow: hidden;
            font-family: 'Cairo', sans-serif !important;
        }

        .split-layout {
            display: flex;
            width: 100vw;
            height: 100vh;
            flex-direction: {{ app()->getLocale() == 'ar' ? 'row-reverse' : 'row' }};
        }

        .form-side {
            flex: 1;
            max-width: 450px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 3rem;
            box-shadow: 0 0 50px rgba(0,0,0,0.05);
            z-index: 10;
        }

        .image-side {
            flex: 1;
            background: url("https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&q=80&w=2069") center/cover no-repeat;
            position: relative;
        }

        .image-side::after {
            content: '';
            position: absolute;
            top:0; left:0; width:100%; height:100%;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.4), rgba(30, 41, 59, 0.85));
            backdrop-filter: blur(2px);
        }

        .login-container {
            width: 100%;
        }

        .brand-logo {
            font-size: 2.2rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Outfit', sans-serif !important;
        }

        .brand-logo i {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .login-subtitle {
            font-size: 1rem;
            color: #64748b;
            margin-bottom: 2.5rem;
            font-weight: 500;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.6rem;
        }

        .input-group-modern {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .form-control-modern {
            width: 100%;
            padding: 0.875rem 1rem;
            padding-{{ app()->getLocale() == 'ar' ? 'right' : 'left' }}: 3rem;
            font-size: 1rem;
            color: #1e293b;
            background-color: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .form-control-modern:focus {
            outline: none;
            border-color: #6366f1;
            background-color: #fff;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .input-icon {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            {{ app()->getLocale() == 'ar' ? 'right: 1.2rem;' : 'left: 1.2rem;' }}
            color: #94a3b8;
            font-size: 1.1rem;
            transition: color 0.3s ease;
        }

        .form-control-modern:focus + .input-icon {
            color: #6366f1;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            {{ app()->getLocale() == 'ar' ? 'left: 1.2rem;' : 'right: 1.2rem;' }}
            color: #94a3b8;
            cursor: pointer;
            z-index: 10;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: #6366f1;
        }

        .btn-submit-premium {
            width: 100%;
            padding: 1rem;
            background: var(--primary-gradient);
            color: white !important;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
            font-family: 'Outfit', sans-serif !important;
        }

        .btn-submit-premium:hover {
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.5);
            transform: translateY(-2px);
        }

        .alert-error {
            background-color: #fef2f2;
            color: #b91c1c;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            border: 1px solid #fee2e2;
        }

        .lang-switch {
            position: absolute;
            top: 2rem;
            {{ app()->getLocale() == 'ar' ? 'left: 2rem;' : 'right: 2rem;' }}
        }

        .lang-btn {
            padding: 0.6rem 1.2rem;
            background: #fff;
            color: #1e293b;
            text-decoration: none;
            border-radius: 50rem;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }

        .lang-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        @media (max-width: 992px) {
            .form-side { max-width: 100%; flex: 1; padding: 2rem; }
            .image-side { display: none; }
        }
    </style>
</head>
<body>

    <div class="split-layout animate-fade-in">
        <div class="form-side">
            <div class="lang-switch">
                @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    @if($localeCode != app()->getLocale())
                        <a rel="alternate" hreflang="{{ $localeCode }}" href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}" class="lang-btn">
                            <i class="fas fa-globe mr-1"></i> {{ $properties['native'] }}
                        </a>
                    @endif
                @endforeach
            </div>

            <div class="login-container">
                <div class="brand-logo">
                    <i class="fas fa-shield-alt"></i> ERP ADMIN
                </div>
                <div class="login-subtitle">{{ ___('Secure Access to Management Portal') }}</div>

                @if($errors->any())
                    <div class="alert-error">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.login.submit') }}" method="post" id="loginForm">
                    @csrf
                    
                    <div class="form-group mb-3">
                        <label class="form-label">{{ ___('Email Account') }}</label>
                        <div class="input-group-modern">
                            <input type="email" name="email" class="form-control-modern" placeholder="admin@erp.com" value="{{ old('email') }}" required autofocus>
                            <i class="fas fa-envelope input-icon"></i>
                        </div>
                    </div>

                    <div class="form-group mb-4">
                        <label class="form-label">{{ ___('Password') }}</label>
                        <div class="input-group-modern">
                            <input type="password" name="password" id="password" class="form-control-modern" placeholder="••••••••" required>
                            <i class="fas fa-lock input-icon"></i>
                            <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="custom-control custom-checkbox custom-checkbox-modern">
                            <input type="checkbox" class="custom-control-input" id="remember" name="remember">
                            <label class="custom-control-label text-muted small" for="remember">{{ ___('Remember my session') }}</label>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit-premium" id="submitBtn">
                        <span class="btn-text">{{ ___('Sign Into Dashboard') }}</span>
                        <i class="fas fa-arrow-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }} btn-icon"></i>
                    </button>
                </form>
                
                <p class="text-center mt-5 text-muted small">
                    &copy; {{ date('Y') }} ERP System. {{ ___('All rights reserved.') }}
                </p>
            </div>
        </div>

        <div class="image-side"></div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const text = btn.querySelector('.btn-text');
            const icon = btn.querySelector('.btn-icon');
            
            btn.disabled = true;
            btn.style.opacity = '0.8';
            btn.style.cursor = 'not-allowed';
            
            text.innerText = "{{ ___('Signing In...') }}";
            icon.className = 'fas fa-spinner fa-spin';
        });

        // Toggle Password Visibility
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');

        togglePassword.addEventListener('click', function (e) {
            // toggle the type attribute
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            // toggle the eye / eye slash icon
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>
