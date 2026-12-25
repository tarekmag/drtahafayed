<!doctype html>
<html lang="ar" dir="rtl" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg" data-sidebar-image="none" data-preloader="disable" data-layout-mode="light" data-layout-width="fluid" data-layout-position="fixed" data-layout-style="default" data-sidebar-visibility="show">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'حجوزات العيادات')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <script src="{{ asset('backendtheme/assets/js/layout.js') }}"></script>
    <link href="{{ asset('backendtheme/assets/css/bootstrap-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/app-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('backendtheme/assets/css/custom-rtl.min.css') }}" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/desk.css') }}?v=20261220e">
    @livewireStyles
</head>
<body @auth data-clinic="{{ \App\Support\Desk\CurrentClinic::get()?->slug }}" @endauth>
    @php($deskHome = auth()->check() ? route(\App\Enums\DeskLanding::for(auth()->user())->routeName()) : route('desk.login'))
    <div id="layout-wrapper">
        <header id="page-topbar">
            <div class="layout-width">
                <div class="navbar-header">
                    <div class="d-flex">
                        <div class="navbar-brand-box horizontal-logo">
                            <a href="{{ $deskHome }}" class="logo logo-dark">
                                <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                                <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-dark.png') }}" alt="" height="17"></span>
                            </a>
                            <a href="{{ $deskHome }}" class="logo logo-light">
                                <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                                <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-light.png') }}" alt="" height="17"></span>
                            </a>
                        </div>
                        <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger" id="topnav-hamburger-icon">
                            <span class="hamburger-icon"><span></span><span></span><span></span></span>
                        </button>
                    </div>
                    @auth
                        <div class="d-flex align-items-center gap-2">
                            <div class="desk-clinic-switcher">
                                <livewire:desk.clinic-switcher />
                            </div>
                            <span class="text-muted d-none d-md-inline">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('desk.logout') }}" class="ms-2">
                                @csrf
                                <button class="btn btn-sm btn-soft-danger" type="submit">خروج</button>
                            </form>
                        </div>
                    @endauth
                </div>
            </div>
        </header>

        <div class="app-menu navbar-menu">
            <div class="navbar-brand-box">
                <a href="{{ $deskHome }}" class="logo logo-dark">
                    <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                    <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-dark.png') }}" alt="" height="17"></span>
                </a>
                <a href="{{ $deskHome }}" class="logo logo-light">
                    <span class="logo-sm"><img src="{{ asset('backendtheme/assets/images/logo-sm.png') }}" alt="" height="22"></span>
                    <span class="logo-lg"><img src="{{ asset('backendtheme/assets/images/logo-light.png') }}" alt="" height="17"></span>
                </a>
                <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover" id="vertical-hover">
                    <i class="ri-record-circle-line"></i>
                </button>
            </div>
            <div id="scrollbar">
                <div class="container-fluid">
                    <div id="two-column-menu"></div>
                    <ul class="navbar-nav" id="navbar-nav">
                        <li class="menu-title"><span>حجوزات العيادات</span></li>
                        @auth
                            @if (\App\Enums\DeskLanding::for(auth()->user()) === \App\Enums\DeskLanding::Dashboard)
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.home') ? 'active' : '' }}" href="{{ route('desk.home') }}">
                                        <i class="ri-dashboard-2-line"></i> <span>اليوم</span>
                                    </a>
                                </li>
                            @endif
                            @can('bookings.view')
                                @foreach (\App\Enums\VisitType::cases() as $type)
                                    <li class="nav-item">
                                        <a class="nav-link menu-link {{ request()->routeIs('desk.bookings') && request()->route('type') === $type->value ? 'active' : '' }}" href="{{ route('desk.bookings', ['type' => $type->value]) }}">
                                            <i class="ri-calendar-check-line"></i> <span>{{ $type->heading() }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            @endcan
                            @can('patients.view')
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.patients') ? 'active' : '' }}" href="{{ route('desk.patients') }}">
                                        <i class="ri-user-heart-line"></i> <span>المرضى</span>
                                    </a>
                                </li>
                            @endcan
                            @can('queue.view')
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.queue') ? 'active' : '' }}" href="{{ route('desk.queue') }}">
                                        <i class="ri-list-ordered"></i> <span>الانتظار</span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.doctor') ? 'active' : '' }}" href="{{ route('desk.doctor') }}">
                                        <i class="ri-stethoscope-line"></i> <span>شاشة الدكتور</span>
                                    </a>
                                </li>
                            @endcan
                            @can('reports.view')
                                <li class="nav-item">
                                    <a class="nav-link menu-link {{ request()->routeIs('desk.reports') ? 'active' : '' }}" href="{{ route('desk.reports') }}">
                                        <i class="ri-file-chart-line"></i> <span>التقارير</span>
                                    </a>
                                </li>
                            @endcan
                            <li class="nav-item">
                                <a class="nav-link menu-link {{ request()->routeIs('desk.profile') ? 'active' : '' }}" href="{{ route('desk.profile') }}">
                                    <i class="ri-user-settings-line"></i> <span>حسابي</span>
                                </a>
                            </li>
                        @endauth
                    </ul>
                </div>
            </div>
        </div>
        <div class="vertical-overlay"></div>

        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                                <h4 class="mb-sm-0">@yield('title', 'حجوزات العيادات')</h4>
                            </div>
                        </div>
                    </div>
                    @yield('content')
                </div>
            </div>
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="text-sm-end d-none d-sm-block">حجوزات العيادات</div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script src="{{ asset('backendtheme/assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/libs/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/libs/feather-icons/feather.min.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/js/plugins.js') }}"></script>
    <script src="{{ asset('backendtheme/assets/js/app.js') }}"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('bookingDraft', (type) => ({
                key: 'desk-booking-draft-' + type,
                pending: false,
                saving: false,
                flushing: false,
                failedOffline: false,
                cleared: false,
                notice: '',
                clientToken: '',
                storedClinicId: null,
                draft: null,
                start() {
                    this.restore();

                    if (this.pending && navigator.onLine) {
                        this.flush();
                    }
                },
                read() {
                    try {
                        return JSON.parse(localStorage.getItem(this.key) || 'null');
                    } catch (error) {
                        return null;
                    }
                },
                write(data) {
                    this.draft = data;

                    try {
                        localStorage.setItem(this.key, JSON.stringify(data));
                    } catch (error) {
                    }
                },
                uuid() {
                    const bytes = new Uint8Array(16);

                    if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
                        window.crypto.getRandomValues(bytes);
                    } else {
                        for (let index = 0; index < bytes.length; index++) {
                            bytes[index] = Math.floor(Math.random() * 256);
                        }
                    }

                    bytes[6] = (bytes[6] & 15) | 64;
                    bytes[8] = (bytes[8] & 63) | 128;

                    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

                    return hex.slice(0, 8) + '-' + hex.slice(8, 12) + '-' + hex.slice(12, 16) + '-' + hex.slice(16, 20) + '-' + hex.slice(20);
                },
                clinicId() {
                    const select = document.getElementById('desk-clinic');
                    const value = select ? select.value : '';

                    return /^\d+$/.test(value) ? Number(value) : this.storedClinicId;
                },
                fields() {
                    const values = {
                        patientName: '',
                        phone: '',
                        age: '',
                        bookingDate: '',
                        source: '',
                        notes: '',
                        formVisitType: '',
                    };
                    const form = this.$root.querySelector('[data-booking-form]');

                    if (! form) {
                        return values;
                    }

                    form.querySelectorAll('[data-draft]').forEach((field) => {
                        if (Object.prototype.hasOwnProperty.call(values, field.dataset.draft)) {
                            values[field.dataset.draft] = field.value || '';
                        }
                    });

                    return values;
                },
                selectedId() {
                    const id = this.$wire.get('selectedPatientId');

                    return Number.isInteger(id) ? id : null;
                },
                snapshot(pending) {
                    return {
                        ...this.fields(),
                        selectedPatientId: this.selectedId(),
                        queuedClinicId: pending ? this.storedClinicId : this.clinicId(),
                        clientToken: this.clientToken,
                        pending: pending,
                    };
                },
                restore() {
                    const data = this.read();

                    if (! data || typeof data !== 'object') {
                        return;
                    }

                    this.draft = data;
                    this.pending = data.pending === true;
                    this.clientToken = typeof data.clientToken === 'string' ? data.clientToken : '';
                    this.storedClinicId = Number.isInteger(data.queuedClinicId) ? data.queuedClinicId : null;

                    const restored = { ...data };

                    if (! this.pending) {
                        delete restored.bookingDate;
                    }

                    this.applyToWire(restored);
                },
                applyToWire(data) {
                    ['patientName', 'phone', 'age', 'bookingDate', 'source', 'notes'].forEach((field) => {
                        if (typeof data[field] === 'string') {
                            this.$wire.set(field, data[field], false);
                        }
                    });

                    if (typeof data.formVisitType === 'string' && data.formVisitType !== '') {
                        this.$wire.set('formVisitType', data.formVisitType, false);
                    }

                    if (Number.isInteger(data.selectedPatientId)) {
                        this.$wire.set('selectedPatientId', data.selectedPatientId, false);
                    }

                    if (typeof data.clientToken === 'string' && data.clientToken !== '') {
                        this.$wire.set('clientToken', data.clientToken, false);
                    }

                    if (Number.isInteger(data.queuedClinicId)) {
                        this.$wire.set('queuedClinicId', data.queuedClinicId, false);
                    }
                },
                persist() {
                    if (this.cleared) {
                        return;
                    }

                    this.write(this.snapshot(this.pending));
                },
                revealPending() {
                    this.pending = true;
                    const current = this.snapshot(true);
                    const storedName = this.draft && typeof this.draft.patientName === 'string' ? this.draft.patientName.trim() : '';

                    if (current.patientName.trim() === '' && storedName !== '') {
                        this.write({
                            ...this.draft,
                            pending: true,
                            clientToken: this.clientToken || this.draft.clientToken || '',
                            queuedClinicId: this.storedClinicId,
                        });
                    } else {
                        this.write(current);
                    }

                    this.$nextTick(() => {
                        const notice = this.$root.querySelector('[data-offline-notice]');

                        if (notice) {
                            notice.scrollIntoView({ block: 'center' });
                        }
                    });
                },
                async submitBooking() {
                    const name = this.fields().patientName.trim();

                    if (name === '') {
                        this.notice = 'اسم المريض مطلوب.';
                        this.revealNotice();

                        return;
                    }

                    this.notice = '';

                    if (this.clientToken === '') {
                        this.clientToken = this.uuid();
                    }

                    this.storedClinicId = this.clinicId();
                    this.failedOffline = false;
                    this.cleared = false;
                    this.applyToWire(this.snapshot(false));

                    if (! navigator.onLine) {
                        this.revealPending();

                        return;
                    }

                    await this.sendSave();
                },
                revealNotice() {
                    this.$nextTick(() => {
                        const notice = this.$root.querySelector('[x-text="notice"]');

                        if (notice) {
                            notice.scrollIntoView({ block: 'center' });
                        }
                    });
                },
                async flush() {
                    if (! this.pending || ! navigator.onLine || this.flushing) {
                        return;
                    }

                    const data = this.draft || this.read();

                    if (! data) {
                        return;
                    }

                    this.flushing = true;
                    this.failedOffline = false;
                    this.cleared = false;
                    this.clientToken = typeof data.clientToken === 'string' ? data.clientToken : this.clientToken;
                    this.storedClinicId = Number.isInteger(data.queuedClinicId) ? data.queuedClinicId : this.storedClinicId;
                    this.applyToWire(data);

                    try {
                        await this.sendSave();
                    } finally {
                        this.flushing = false;
                    }
                },
                isOfflineError(error) {
                    if (! navigator.onLine) {
                        return true;
                    }

                    const status = error && typeof error === 'object' ? error.status : undefined;

                    return status === null || status === undefined || status === 0;
                },
                async sendSave() {
                    this.saving = true;
                    let settled = false;
                    const timer = setTimeout(() => {
                        if (! settled && ! this.cleared) {
                            this.revealPending();
                        }
                    }, 3000);

                    try {
                        await this.$wire.save();
                    } catch (error) {
                        this.failedOffline = this.isOfflineError(error);
                    } finally {
                        settled = true;
                        clearTimeout(timer);
                        this.saving = false;
                    }

                    if (this.cleared) {
                        this.cleared = false;

                        return;
                    }

                    if (this.failedOffline) {
                        this.revealPending();

                        return;
                    }

                    this.pending = false;
                    this.write(this.snapshot(false));
                },
                markOffline() {
                    if (! this.saving) {
                        return;
                    }

                    this.failedOffline = true;
                    this.revealPending();
                },
                clear() {
                    this.pending = false;
                    this.failedOffline = false;
                    this.notice = '';
                    this.clientToken = '';
                    this.storedClinicId = null;
                    this.draft = null;
                    this.cleared = true;

                    try {
                        localStorage.removeItem(this.key);
                    } catch (error) {
                    }
                },
            }));
        });

        document.addEventListener('livewire:init', () => {
            Livewire.hook('request', ({ fail }) => {
                fail(({ status, content }) => {
                    if (status === 503 && content === null) {
                        window.dispatchEvent(new CustomEvent('desk-booking-offline'));
                    }
                });
            });
        });

        document.addEventListener('change', async (event) => {
            const input = event.target;

            if (! (input instanceof HTMLInputElement) || input.type !== 'file' || ! input.hasAttribute('data-compress-image')) {
                return;
            }

            if (input.dataset.compressing === '1') {
                input.dataset.compressing = '';

                return;
            }

            const file = input.files && input.files[0];

            if (! file || ! file.type.startsWith('image/')) {
                return;
            }

            event.stopImmediatePropagation();
            input.dataset.compressing = '1';

            try {
                const smaller = await compressDeskImage(file);
                const transfer = new DataTransfer();
                transfer.items.add(smaller);
                input.files = transfer.files;
            } catch (error) {
                input.dataset.compressing = '';
            }

            input.dispatchEvent(new Event('change', { bubbles: true }));
        }, true);

        function compressDeskImage(file) {
            return new Promise((resolve, reject) => {
                const image = new Image();
                const url = URL.createObjectURL(file);

                image.onload = () => {
                    const max = 1600;
                    let width = image.width;
                    let height = image.height;

                    if (width > max || height > max) {
                        const scale = Math.min(max / width, max / height);
                        width = Math.round(width * scale);
                        height = Math.round(height * scale);
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const context = canvas.getContext('2d');

                    if (! context) {
                        URL.revokeObjectURL(url);
                        reject(new Error('canvas'));

                        return;
                    }

                    context.drawImage(image, 0, 0, width, height);
                    canvas.toBlob((blob) => {
                        URL.revokeObjectURL(url);

                        if (! blob) {
                            reject(new Error('blob'));

                            return;
                        }

                        const name = file.name.replace(/\.\w+$/, '') + '.jpg';
                        resolve(new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() }));
                    }, 'image/jpeg', 0.72);
                };

                image.onerror = () => {
                    URL.revokeObjectURL(url);
                    reject(new Error('image'));
                };

                image.src = url;
            });
        }
    </script>
    @livewireScripts
</body>
</html>
