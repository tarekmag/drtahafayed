<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>دخول حجوزات العيادات</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <script src="{{ asset('backendtheme/assets/js/layout.js') }}"></script>
    <link href="{{ asset('backendtheme/assets/css/bootstrap-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/app-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/custom-rtl.min.css') }}" rel="stylesheet" type="text/css">
</head>
<body>
    <div class="auth-page-wrapper pt-5">
        <div class="auth-one-bg-position auth-one-bg" id="auth-particles">
            <div class="bg-overlay"></div>
            <div class="shape">
                <svg xmlns="http://www.w3.org/2000/svg" version="1.1" viewBox="0 0 1440 120">
                    <path d="M 0,36 C 144,53.6 432,123.2 720,124 C 1008,124.8 1296,56.8 1440,40L1440 140L0 140z"></path>
                </svg>
            </div>
        </div>
        <div class="auth-page-content">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6 col-xl-5">
                        <div class="card mt-4">
                            <div class="card-body p-4">
                                <div class="text-center mt-2">
                                    <h5 class="text-primary">حجوزات العيادات</h5>
                                    <p class="text-muted">دخول السكرتارية والدكتور. هذه الصفحة مستقلة عن لوحة الموقع.</p>
                                </div>
                                <div class="p-2 mt-4">
                                    <form method="POST" action="{{ route('desk.login') }}">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label" for="email">البريد الإلكتروني</label>
                                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" for="password">كلمة المرور</label>
                                            <input type="password" class="form-control" id="password" name="password" required>
                                        </div>
                                        @error('email') <div class="alert alert-danger">{{ $message }}</div> @enderror
                                        <div class="mt-4">
                                            <button class="btn btn-success w-100" type="submit">دخول</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <footer class="footer">
            <div class="container">
                <div class="text-center">
                    <p class="mb-0 text-muted">حجوزات العيادات</p>
                </div>
            </div>
        </footer>
    </div>
    <script src="{{ asset('backendtheme/assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/libs/particles.js/particles.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/js/pages/particles.app.js') }}"></script>
</body>
</html>
