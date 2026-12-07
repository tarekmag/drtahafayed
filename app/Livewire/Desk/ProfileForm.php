<?php

namespace App\Livewire\Desk;

use App\Support\Authorization\Permissions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ProfileForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public ?string $saved = null;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
    }

    public function save(): void
    {
        $user = auth()->user();
        abort_unless($user->can(Permissions::ProfileUpdate), 403);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'same:passwordConfirmation'],
        ]);

        if ($this->password !== '' && ! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'كلمة المرور الحالية غير صحيحة.');

            return;
        }

        $user->name = trim($this->name);
        $user->email = trim($this->email);

        if ($this->password !== '') {
            $user->password = $this->password;
        }

        $user->save();
        $this->reset('currentPassword', 'password', 'passwordConfirmation');
        $this->saved = 'تم حفظ البيانات.';
    }

    public function render()
    {
        return view('livewire.desk.profile-form');
    }
}
