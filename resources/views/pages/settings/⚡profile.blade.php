<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules, WithFileUploads;

    public string $name = '';
    public string $email = '';
    public ?string $phone = '';
    public ?string $address = '';
    public $newAvatar = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->phone = Auth::user()->phone;
        $this->address = Auth::user()->address;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate(array_merge($this->profileRules($user->id), [
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'newAvatar' => ['nullable', 'image', 'max:5120'],
        ]));

        if ($this->newAvatar) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $validated['avatar'] = $this->newAvatar->store('avatars', 'public');
        }
        unset($validated['newAvatar']);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
        $this->reset('newAvatar');

        Flux::toast(variant: 'success', text: 'Data pribadi berhasil diperbarui.');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Flux::toast(text: __('A new verification link has been sent to your email address.'));
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout heading="Data Pribadi" subheading="Ubah nama, email, nomor HP, alamat, dan foto profil Anda sendiri">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <div class="flex items-center gap-4">
                <flux:avatar size="xl" :src="auth()->user()->avatar ? asset('storage/' . auth()->user()->avatar) : null"
                    :initials="auth()->user()->initials()" />
                <flux:input type="file" wire:model="newAvatar" label="Foto profil (opsional, maks 5 MB)" accept="image/*" />
            </div>

            <flux:input wire:model="name" label="Nama" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" label="Email" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                    </div>
                @endif
            </div>

            <flux:input wire:model="phone" label="Nomor HP" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" />

            <flux:textarea wire:model="address" label="Alamat" rows="3" />

            <div class="grid gap-3 rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-700 sm:grid-cols-2">
                <div><span class="text-zinc-500">Username:</span> {{ auth()->user()->username ?? '-' }}</div>
                <div><span class="text-zinc-500">Peran:</span> {{ auth()->user()->role }}</div>
                @if (auth()->user()->nis)<div><span class="text-zinc-500">NIS:</span> {{ auth()->user()->nis }}</div>@endif
                @if (auth()->user()->nip)<div><span class="text-zinc-500">NIP:</span> {{ auth()->user()->nip }}</div>@endif
                @if (auth()->user()->class)<div><span class="text-zinc-500">Kelas:</span> {{ auth()->user()->class->name }}</div>@endif
                @if (auth()->user()->position)<div><span class="text-zinc-500">Jabatan:</span> {{ auth()->user()->position }}</div>@endif
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" data-test="update-profile-button">
                    Simpan
                </flux:button>
            </div>
        </form>

        <flux:text class="mt-6 text-sm text-zinc-500">
            Data resmi seperti NIS/NIP, kelas, peran, dan kartu RFID hanya bisa diubah oleh admin.
            Kata sandi dapat diganti di menu Keamanan.
        </flux:text>
    </x-pages::settings.layout>
</section>
