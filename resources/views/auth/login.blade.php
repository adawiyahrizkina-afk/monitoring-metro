<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">
    <title>Login Admin</title>
    <link rel="stylesheet" href="/css/auth/login.css">
    <link rel="shortcut icon" href="/images/logokomet.png" type="image/x-icon">
</head>

<body>
    <section class="container">
        <section class="parent">
            <section class="satu head" id="head">
                <h1>
                    Monitoring Metro
                </h1>

                <img src="https://upload.wikimedia.org/wikipedia/commons/7/71/LOGO_KOTA_METRO.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=original" alt="logo">

                <div class="subtitle">
                    Monitoring Website Kota Metro
                </div>
            </section>

            <section class="dua login" id="login">
                <h1>
                    Login
                </h1>
                @if(session('error-login'))

                <div class="error" role="alert">
                    {{ session('error-login') }}
                </div>

                @endif
                @if($errors->any())
                <div class="error" role="alert">
                    {{ $errors->first() }}
                </div>
                @endif

                <form
                    action="{{ route('login.process') }}"
                    method="POST">

                    @csrf

                    <label>
                        Email
                    </label>

                    <input
                        type="email"
                        name="email"
                        placeholder="Masukkan email"
                        value="{{ old('email') }}"
                        required>

                    <label>
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Masukkan password"
                        required>

                    <label for="captcha">
                        Captcha
                    </label>
                    <div class="captcha">
                        <img id="captcha-image" src="{{ route('captcha.generate') }}" alt="Gambar captcha" data-refresh-url="{{ route('captcha.refresh') }}">
                        <button type="button" id="captcha-refresh" class="captcha-refresh" aria-label="Muat ulang captcha" title="Muat ulang captcha">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="black" aria-hidden="true">
                            <path d="M12,21q-1.88,0-3.51-0.71T5.64,18.36T3.71,15.51T3,12T3.71,8.49T5.64,5.64Q6.85,4.42 8.49,3.71T12,3q2.05,0 3.89,0.88T19,6.35V4h2v6H15V8h2.75q-1.02-1.4-2.52-2.2T12,5Q9.08,5 7.04,7.04T5,12t2.04,4.96T12,19q2.63,0 4.59-1.7T18.9,13h2.05q-0.38,3.43-2.94,5.71T12,21Zm2.8-4.8L11,12.4V7h2v4.6l3.2,3.2l-1.4,1.4Z" />
                        </svg>
                        </button>
                    </div>
                    <input type="text" name="captcha" id="captcha" placeholder="Masukkan kode captcha" value="{{ old('captcha') }}" autocomplete="off" required>

                    <button type="submit">
                        LOGIN
                    </button>

                </form>
            </section>
        </section>
    </section>
    <script src="/js/login.js"></script>
</body>

</html>