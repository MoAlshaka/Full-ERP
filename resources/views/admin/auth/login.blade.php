<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ___('Admin Portal') }} | ERP System</title>
    <!-- Local Font: Cairo -->
    <style>
        @font-face {
            font-family: 'Cairo';
            src: url('{{ asset('assets/fonts/Cairo/Cairo-VariableFont_slnt,wght.ttf') }}') format('truetype');
            font-weight: 200 1000;
            font-style: normal;
        }
    </style>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome-free/css/all.min.css') }}">
    
    <style>
        :root {
            --primary: #4F46E5;
            --primary-hover: #4338CA;
            --bg-color: #F3F4F6;
            --text-main: #111827;
            --text-muted: #6B7280;
            --border-color: #D1D5DB;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Cairo', sans-serif;
            background-color: var(--bg-color);
            direction: {{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }};
            height: 100vh;
            display: flex;
            overflow: hidden;
        }

        .split-layout {
            display: flex;
            width: 100vw;
            height: 100vh;
        }

        /* Enforce form on the LEFT and image on the RIGHT, overriding RTL natural flex row order if necessary */
        .split-layout {
            flex-direction: {{ app()->getLocale() == 'ar' ? 'row-reverse' : 'row' }};
        }

        .form-side {
            flex: 1;
            max-width: 50%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 2rem;
            box-shadow: 10px 0 30px rgba(0,0,0,0.05);
            z-index: 10;
        }

        .image-side {
            flex: 1;
            background: url("{{ asset('assets/img/login-bg.png') }}") center/cover no-repeat;
            position: relative;
        }

        .image-side::after {
            content: '';
            position: absolute;
            top:0; left:0; width:100%; height:100%;
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.4), rgba(17, 24, 39, 0.8));
        }

        .login-container {
            width: 100%;
            max-width: 420px;
        }

        .brand-logo {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-logo i {
            color: var(--primary);
        }

        .login-subtitle {
            font-size: 1rem;
            color: var(--text-muted);
            margin-bottom: 2.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            padding-{{ app()->getLocale() == 'ar' ? 'right' : 'left' }}: 2.75rem; /* Space for icon */
            font-size: 1rem;
            color: var(--text-main);
            background-color: #F9FAFB;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background-color: #fff;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        .input-icon {
            position: absolute;
            top: 2.4rem;
            {{ app()->getLocale() == 'ar' ? 'right: 1.1rem;' : 'left: 1.1rem;' }}
            color: var(--text-muted);
            font-size: 1.1rem;
            transition: color 0.3s ease;
        }

        .form-control:focus + .input-icon {
            color: var(--primary);
        }

        .flex-between {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            font-size: 0.875rem;
            color: var(--text-muted);
        }

        .checkbox-container input {
            accent-color: var(--primary);
            width: 1rem;
            height: 1rem;
            cursor: pointer;
        }

        .btn-submit {
            width: 100%;
            padding: 0.875rem;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 0.5rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.1s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit:hover {
            background-color: var(--primary-hover);
        }
        
        .btn-submit:active {
            transform: scale(0.98);
        }

        .alert-error {
            background-color: #FEE2E2;
            color: #B91C1C;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            border: 1px solid #F87171;
        }

        .alert-error ul {
            margin: 0;
            padding-{{ app()->getLocale() == 'ar' ? 'right' : 'left' }}: 1.5rem;
        }

        /* Language Switcher */
        .lang-switch {
            position: absolute;
            top: 2rem;
            {{ app()->getLocale() == 'ar' ? 'left: 2rem;' : 'right: 2rem;' }}
            display: flex;
            gap: 0.5rem;
        }

        .lang-btn {
            padding: 0.5rem 1rem;
            background: #F3F4F6;
            color: var(--text-main);
            text-decoration: none;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            transition: background 0.2s;
            border: 1px solid var(--border-color);
        }

        .lang-btn:hover {
            background: #E5E7EB;
        }

        @media (max-width: 992px) {
            .split-layout {
                flex-direction: column;
            }
            .form-side {
                max-width: 100%;
                flex: none;
                height: 100vh;
            }
            .image-side {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="split-layout">
        <!-- Form Side -->
        <div class="form-side">
            <!-- Language Switcher -->
            <div class="lang-switch">
                @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    @if($localeCode != app()->getLocale())
                        <a rel="alternate" hreflang="{{ $localeCode }}" href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}" class="lang-btn">
                            <i class="fas fa-globe"></i> {{ $properties['native'] }}
                        </a>
                    @endif
                @endforeach
            </div>

            <div class="login-container">
                <div class="brand-logo">
                    <i class="fas fa-shield-alt"></i> ERP Admin
                </div>
                <div class="login-subtitle">{{ ___('System Administrator Portal') }}</div>

                @if($errors->any())
                    <div class="alert-error">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.login.submit') }}" method="post">
                    @csrf
                    
                    <div class="form-group">
                        <label class="form-label" for="email">{{ ___('Email') }}</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="admin@erp.com" value="{{ old('email') }}" required autofocus>
                        <i class="fas fa-envelope input-icon"></i>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">{{ ___('Password') }}</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                        <i class="fas fa-lock input-icon"></i>
                    </div>

                    <div class="flex-between">
                        <label class="checkbox-container">
                            <input type="checkbox" id="remember" name="remember">
                            <span>{{ ___('Remember Me') }}</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-submit">
                        {{ ___('Sign In') }} <i class="fas fa-arrow-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Image Side -->
        <div class="image-side"></div>
    </div>

</body>
</html>
