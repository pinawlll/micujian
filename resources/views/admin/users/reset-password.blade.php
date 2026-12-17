@extends('layouts.app')

@section('title', 'Reset Password — MIC')

@section('content')
<div class="max-w-2xl mx-auto space-y-6 py-2">
    @include('admin._hero', [
        'badgeText' => 'Keamanan Akun',
        'icon' => 'fa-solid fa-key',
        'title' => 'Reset Password Akun',
        'subtitle' => "Tetapkan password akses baru untuk {$user->name}.",
        'backUrl' => route($user->role === 'guru' ? 'admin.users.gurus' : ($user->role === 'siswa' ? 'admin.users.siswas' : 'admin.users.index')),
        'backLabel' => $user->role === 'guru' ? 'Kembali ke Daftar Guru' : ($user->role === 'siswa' ? 'Kembali ke Daftar Siswa' : 'Kembali ke Dashboard Admin'),
    ])

    <div class="bg-pesantren-ivory/95 rounded-3xl shadow-sm p-6 border border-pesantren-sage">

        <div class="mb-6 p-4 bg-pesantren-sage rounded-xl border border-pesantren-primary/25">
            <p class="text-xs font-medium text-pesantren-charcoal/80">Mengubah password untuk akun:</p>
            <p class="text-xl font-bold text-pesantren-primary mt-1">{{ $user->name }}</p>
            <p class="text-sm text-pesantren-charcoal mt-0.5">
                {{ ucfirst($user->role) }} &bull;
                {{ $user->role === 'guru' ? 'NIP: ' . ($user->nip ?? $user->username ?? '-') : 'NIS: ' . ($user->nis ?? $user->username ?? '-') }}
            </p>
            <p class="text-sm text-pesantren-charcoal mt-1">Password saat ini: <span class="font-mono font-bold text-pesantren-primary">{{ $user->plain_password ?? '(kosong - akun lama)' }}</span></p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 bg-rose-50 border-l-4 border-rose-600 rounded-r-xl text-xs text-rose-900">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.users.reset-password', $user) }}" method="POST"
              data-mic-confirm="Yakin ingin mereset password untuk akun {{ $user->name }}?"
              data-mic-confirm-title="Konfirmasi Reset Password"
              data-mic-confirm-type="warning"
              data-mic-confirm-ok="Ya, Reset Password">
            @csrf

            <div class="mb-4">
                <label class="block text-sm font-semibold text-pesantren-charcoal mb-1">Password Baru *</label>
                <input type="password" name="new_password" required minlength="6"
                       class="rounded-lg border border-pesantren-primary/30 bg-white text-pesantren-charcoal px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                @error('new_password') <p class="text-xs text-rose-700 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-6">
                <label class="block text-sm font-semibold text-pesantren-charcoal mb-1">Konfirmasi Password Baru *</label>
                <input type="password" name="new_password_confirmation" required minlength="6"
                       class="rounded-lg border border-pesantren-primary/30 bg-white text-pesantren-charcoal px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
            </div>

            <div class="flex gap-3">
                <button type="submit" class="bg-pesantren-gold text-pesantren-charcoal font-bold rounded-lg px-5 py-2.5 hover:bg-pesantren-gold/90 transition flex-1">
                    Reset Password
                </button>
                <a href="{{ route('admin.users.index') }}" class="bg-pesantren-sage text-pesantren-charcoal font-semibold rounded-lg px-5 py-2.5 hover:bg-pesantren-sage/80 transition flex-1 text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
