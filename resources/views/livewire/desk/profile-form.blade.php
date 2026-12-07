<div class="row">
    <div class="col-lg-6">
        <form class="card" wire:submit="save">
            <div class="card-header"><h5 class="card-title mb-0">تعديل الحساب</h5></div>
            <div class="card-body vstack gap-3">
                @if ($saved) <div class="alert alert-success mb-0">{{ $saved }}</div> @endif
                <div>
                    <label class="form-label">الاسم</label>
                    <input class="form-control" wire:model="name">
                </div>
                <div>
                    <label class="form-label">البريد الإلكتروني</label>
                    <input class="form-control" type="email" wire:model="email">
                </div>
                <div>
                    <label class="form-label">كلمة المرور الحالية</label>
                    <input class="form-control" type="password" wire:model="currentPassword">
                </div>
                <div>
                    <label class="form-label">كلمة المرور الجديدة</label>
                    <input class="form-control" type="password" wire:model="password">
                </div>
                <div>
                    <label class="form-label">تأكيد كلمة المرور</label>
                    <input class="form-control" type="password" wire:model="passwordConfirmation">
                </div>
                @error('name') <div class="text-danger">{{ $message }}</div> @enderror
                @error('email') <div class="text-danger">{{ $message }}</div> @enderror
                @error('currentPassword') <div class="text-danger">{{ $message }}</div> @enderror
                @error('password') <div class="text-danger">{{ $message }}</div> @enderror
                <div><button class="btn btn-primary" type="submit">حفظ</button></div>
            </div>
        </form>
    </div>
</div>
