<div>
    @if ($saved)
        <div class="alert alert-success">{{ $saved }}</div>
    @endif
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">من يستخدم النظام؟</h5>
                </div>
                <div class="list-group list-group-flush">
                    @foreach ($roles as $role)
                        <button type="button" class="list-group-item list-group-item-action text-start {{ $roleId === $role->id ? 'active' : '' }}" wire:click="select({{ $role->id }})">
                            <span class="fw-semibold d-block">{{ \App\Enums\RoleName::labelFor($role->name) }}</span>
                            <span class="d-block small {{ $roleId === $role->id ? '' : 'text-muted' }}">{{ \App\Enums\RoleName::descriptionFor($role->name) }}</span>
                        </button>
                    @endforeach
                </div>
                @if ($canUpdate)
                    <form class="card-body border-top" wire:submit="createRole">
                        <label class="form-label" for="new-role-name">دور جديد</label>
                        <input id="new-role-name" class="form-control mb-2" wire:model="newRoleName" placeholder="مثال: استقبال">
                        @error('newRoleName') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                        <button class="btn btn-success" type="submit">إضافة الدور</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="col-lg-8">
            @php($current = $roles->firstWhere('id', $roleId))
            @if ($current && $canUpdate)
                <div class="card mb-3">
                    <div class="card-body">
                        @if ($systemRole)
                            <p class="mb-0 text-muted">هذا دور أساسي. اسمه ثابت ولا يُحذف حتى يفضل الدكتور والسكرتيرة ومدير النظام شغالين.</p>
                        @else
                            <form wire:submit="renameRole" class="row g-2 align-items-end">
                                <div class="col-md-8">
                                    <label class="form-label" for="role-name">اسم الدور</label>
                                    <input id="role-name" class="form-control @error('roleName') is-invalid @enderror" wire:model="roleName">
                                    @error('roleName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <button class="btn btn-primary w-100" type="submit">حفظ الاسم</button>
                                </div>
                            </form>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                                <span class="text-muted small">مرتبط بـ {{ $current->users_count }} مستخدم</span>
                                <button class="btn btn-soft-danger" type="button" wire:click="deleteRole" wire:confirm="حذف هذا الدور؟ لا يمكن التراجع.">حذف هذا الدور</button>
                            </div>
                            @error('role') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                        @endif
                    </div>
                </div>
            @endif
            <form class="card" wire:submit="save">
                <div class="card-header">
                    <h5 class="card-title mb-1">صلاحيات {{ $current ? \App\Enums\RoleName::labelFor($current->name) : 'الدور' }}</h5>
                    <p class="text-muted mb-0">{{ $current ? \App\Enums\RoleName::descriptionFor($current->name) : '' }}</p>
                </div>
                <div class="card-body border-bottom">
                    <h6 class="mb-1">بعد تسجيل الدخول يفتح</h6>
                    <p class="text-muted small">اختَر الصفحة الأولى. لو مش لوحة اليوم، أرقام الحجوزات مش هتظهر في القائمة.</p>
                    <div class="row g-2">
                        @foreach (\App\Enums\DeskLanding::cases() as $page)
                            @php($landingAllowed = $page->allowedBy($selected) || $locked)
                            <div class="col-md-6">
                                <label class="border rounded p-3 h-100 d-block mb-0 {{ $landingAllowed ? '' : 'opacity-50' }}" for="landing-{{ $page->value }}">
                                    <span class="form-check">
                                        <input class="form-check-input" type="radio" id="landing-{{ $page->value }}" value="{{ $page->value }}" wire:model="landing" @disabled($locked || ! $canUpdate || ! $landingAllowed)>
                                        <span class="form-check-label fw-semibold">{{ $page->label() }}</span>
                                    </span>
                                    <span class="text-muted small d-block mt-1">{{ $page->hint() }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('landing') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                </div>
                @if ($locked)
                    <div class="alert alert-info m-3 mb-0">مدير النظام يملك كل الصلاحيات، حتى لا تُقفل لوحة الموقع بالخطأ.</div>
                @endif
                @foreach ($groups as $group)
                    <div class="card-body border-top">
                        <h6 class="mb-3">{{ $group['title'] }}</h6>
                        <div class="row g-2">
                            @foreach ($group['items'] as [$permission, $label, $hint])
                                <div class="col-md-6" wire:key="permission-{{ $permission }}">
                                    <div class="border rounded p-3 h-100">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" value="{{ $permission }}" id="permission-{{ md5($permission) }}" @if ($locked || ! $canUpdate) @checked($locked || in_array($permission, $selected, true)) disabled @else wire:model="selected" @endif>
                                            <label class="form-check-label fw-semibold" for="permission-{{ md5($permission) }}">{{ $label }}</label>
                                        </div>
                                        <div class="text-muted small mt-1">{{ $hint }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @if ($canUpdate && ! $locked)
                    <div class="card-footer text-end">
                        <button class="btn btn-success" type="submit">حفظ الصلاحيات</button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
