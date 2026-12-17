<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f3f1">

    <title>Sign in | MHIS HUB</title>

    <style>
        :root {
            color-scheme: light;
            --ink: #252a2e;
            --muted: #737a7f;
            --accent: #922b49;
            --accent-dark: #76213a;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            min-height: 100svh;
            margin: 0;
            padding: 0;
            display: grid;
            place-items: stretch;
            background: #f4f3f1;
            color: var(--ink);
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .login-card {
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(400px, .92fr);
            width: 100%;
            min-height: 100vh;
            min-height: 100svh;
            overflow: hidden;
            border: 0;
            border-radius: 0;
            background: #fff;
            box-shadow: none;
        }

        .visual-panel {
            position: relative;
            display: flex;
            min-height: 100vh;
            min-height: 100svh;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: 34px 38px 42px;
            isolation: isolate;
            background: #344a4b;
            color: #fff;
        }

        .visual-image,
        .visual-panel::after {
            position: absolute;
            z-index: -1;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        .visual-image {
            object-fit: cover;
            object-position: center;
        }

        .visual-panel::after {
            background: linear-gradient(180deg, rgba(20, 33, 37, .30) 0%, rgba(20, 33, 37, .08) 36%, rgba(20, 33, 37, .77) 100%);
            content: "";
        }

        .brand,
        .visual-copy {
            position: relative;
            z-index: 1;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo {
            display: grid;
            flex: 0 0 46px;
            width: 46px;
            height: 46px;
            place-items: center;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, .72);
            border-radius: 12px;
            background: #fff;
        }

        .brand-logo img {
            display: block;
            width: 90%;
            height: 90%;
            object-fit: contain;
        }

        .brand-name {
            display: block;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .13em;
        }

        .brand-caption {
            display: block;
            margin-top: 4px;
            color: rgba(255, 255, 255, .8);
            font-size: 10px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .visual-copy {
            max-width: 440px;
        }

        .visual-copy .eyebrow {
            margin: 0 0 12px;
            color: rgba(255, 255, 255, .86);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .visual-copy h1 {
            margin: 0 0 13px;
            color: #fff;
            font-size: clamp(30px, 3.8vw, 44px);
            font-weight: 650;
            letter-spacing: -.04em;
            line-height: 1.08;
        }

        .visual-copy p:last-child {
            max-width: 350px;
            margin: 0;
            color: rgba(255, 255, 255, .88);
            font-size: 14px;
            line-height: 1.65;
        }

        .login-form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 58px clamp(36px, 5vw, 64px);
            background: #fff;
        }

        .login-form-content {
            width: 100%;
            max-width: 360px;
        }

        .form-heading {
            margin-bottom: 32px;
        }

        .form-heading .eyebrow {
            margin: 0 0 12px;
            color: var(--accent);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .form-heading h2 {
            margin: 0 0 9px;
            color: var(--ink);
            font-size: clamp(27px, 3vw, 33px);
            font-weight: 650;
            letter-spacing: -.035em;
            line-height: 1.2;
        }

        .form-heading p:last-child {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .login-field {
            margin-bottom: 20px;
        }

        .login-field label {
            display: block;
            margin-bottom: 8px;
            color: #41474b;
            font-size: 13px;
            font-weight: 600;
        }

        .login-field input {
            display: block;
            width: 100%;
            height: 49px;
            padding: 0 14px;
            border: 1px solid #dfe2e3;
            border-radius: 8px;
            outline: none;
            background: #fff;
            color: var(--ink);
            font: inherit;
            font-size: 14px;
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .login-field input::placeholder {
            color: #a0a5a8;
        }

        .login-field input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(146, 43, 73, .1);
        }

        .login-field input.is-invalid {
            border-color: #c94040;
        }

        .invalid-feedback {
            display: block;
            margin-top: 6px;
            color: #b42318;
            font-size: 12px;
        }

        .login-submit {
            width: 100%;
            height: 50px;
            margin-top: 5px;
            border: 0;
            border-radius: 8px;
            background: var(--accent);
            color: #fff;
            font: inherit;
            font-size: 14px;
            font-weight: 650;
            cursor: pointer;
            transition: background .2s ease, box-shadow .2s ease;
        }

        .login-submit:hover {
            background: var(--accent-dark);
            box-shadow: 0 7px 18px rgba(118, 33, 58, .16);
        }

        .login-submit:focus-visible,
        .forgot-password a:focus-visible {
            outline: 3px solid rgba(146, 43, 73, .28);
            outline-offset: 3px;
        }

        .login-error,
        .login-status {
            margin: 14px 0 0;
            padding: 10px 12px;
            border-radius: 7px;
            font-size: 13px;
            line-height: 1.5;
        }

        .login-error {
            border: 1px solid #f1c8c6;
            background: #fff5f4;
            color: #a93632;
        }

        .login-status {
            border: 1px solid #b7dfc8;
            background: #f0fff4;
            color: #276749;
        }

        .forgot-password {
            margin: 20px 0 0;
            text-align: center;
        }

        .forgot-password a {
            color: var(--accent);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .forgot-password a:hover {
            color: var(--accent-dark);
            text-decoration: underline;
        }

        @media (max-width: 860px) {
            body {
                padding: 0;
            }

            .login-card {
                grid-template-columns: minmax(0, 1fr);
                width: 100%;
                min-height: 100vh;
                min-height: 100svh;
            }

            .visual-panel {
                min-height: clamp(250px, 34vh, 340px);
                min-height: clamp(250px, 34svh, 340px);
                padding: 26px 30px 30px;
            }

            .visual-copy h1 {
                font-size: 34px;
            }

            .login-form-panel {
                padding: 40px 42px 44px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 0;
                place-items: stretch;
            }

            .login-card {
                border-radius: 0;
            }

            .visual-panel {
                min-height: clamp(210px, 30vh, 260px);
                min-height: clamp(210px, 30svh, 260px);
                padding: 20px 22px 24px;
            }

            .brand-logo {
                flex-basis: 40px;
                width: 40px;
                height: 40px;
                border-radius: 10px;
            }

            .visual-copy .eyebrow {
                margin-bottom: 8px;
                font-size: 9px;
            }

            .visual-copy h1 {
                margin-bottom: 8px;
                font-size: 28px;
            }

            .visual-copy p:last-child {
                font-size: 12px;
            }

            .login-form-panel {
                padding: 32px 24px 34px;
            }

            .form-heading {
                margin-bottom: 26px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>
    <main class="login-card">
        <section class="visual-panel" aria-label="MHIS campus">
            <img class="visual-image" src="/images/big_field.jpeg" alt="MHIS campus sports field">
            <div class="brand">
                <div class="brand-logo">
                    <img src="/images/logo-mh.png" alt="">
                </div>
                <div>
                    <span class="brand-name">MHIS HUB</span>
                    <span class="brand-caption">Human resources</span>
                </div>
            </div>
            <div class="visual-copy">
                <p class="eyebrow">MHIS HUB</p>
                <h1>People first.<br>Always connected.</h1>
                <p>Your workplace, your people, all in one place.</p>
            </div>
        </section>

        <section class="login-form-panel" aria-labelledby="login-title">
            <div class="login-form-content">
                <header class="form-heading">
                    <p class="eyebrow">Welcome back</p>
                    <h2 id="login-title">Sign in</h2>
                    <p>Enter your account details to continue.</p>
                </header>

                <form action="/login" method="post">
                    @csrf
                    <div class="login-field">
                        <label for="email">Email</label>
                        <input id="email" type="email"
                            class="@error('email') is-invalid @enderror" value="{{ old('email') }}"
                            name="email" placeholder="name@email.com" autocomplete="username" required
                            @if ($errors->has('email')) aria-describedby="email-error" aria-invalid="true" @endif>
                        @error('email')
                            <div class="invalid-feedback" id="email-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="login-field">
                        <label for="password">Password</label>
                        <input id="password" type="password"
                            class="@error('password') is-invalid @enderror" name="password"
                            placeholder="Enter your password" autocomplete="current-password" required
                            @if ($errors->has('password')) aria-describedby="password-error" aria-invalid="true" @endif>
                        @error('password')
                            <div class="invalid-feedback" id="password-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="login-submit">Sign in</button>
                    @if (session('status'))
                        <p class="login-status" role="status">{{ session('status') }}</p>
                    @endif
                    @if (session()->has('LoginError'))
                        <p class="login-error" role="alert">{{ session('LoginError') }}</p>
                    @endif
                    <p class="forgot-password">
                        <a href="{{ route('password.request') }}">Forgot your password?</a>
                    </p>
                </form>
            </div>
        </section>
    </main>
</body>

</html>
