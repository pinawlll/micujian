@extends('layouts.app')

@section('title', 'Reset Password — MIC')

@section('content')
<div class="max-w-md mx-auto py-12">
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-slate-200/80">
        <h2 class="text-2xl font-bold text-pesantren-primary font-serif mb-4">Reset Password Akun</h2>

        <div class="mb-6 p-4 bg-gray-50 rounded-xl border border-gray-200">
            <p class="text-xs text-gray-600">Mengubah password untuk akun:</p>
            <p class="text-xl font-bold text-pesantren-primary mt-1">{{ $user->name }}</p>
            <p class="text-sm text-gray-600">
                {{ ucfirst($user->role) }} &bull;
                {{ $user->role === 'guru' ? 'NIP: ' . ($user->nip ?? $user->username ?? '-') : 'NIS: ' . ($user->nis ?? $user->username ?? '-') }}
            </p>
            <p class="text-sm text-gray-500 mt-1">Password saat ini: <span class="font-mono font-bold text-pesantren-primary">{{ $user->plain_password ?? '(kosong - akun lama)' }}</span></p>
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

        <form action="{{ route('admin.users.reset-password', $user) }}" method="POST">
            @csrf

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru *</label>
                <input type="password" name="new_password" required minlength="6"
                       class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                @error('new_password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru *</label>
                <input type="password" name="new_password_confirmation" required minlength="6"
                       class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
            </div>

            <div class="flex gap-3">
                <button type="submit" class="bg-red-600 text-white font-bold rounded-lg px-5 py-2 hover:bg-red-700 transition flex-1"
                        onclick="return confirm('Yakin ingin mereset password untuk akun ini?')">
                    Reset Password
                </button>
                <a href="{{ route('admin.users.index') }}" class="bg-gray-200 text-gray-700 font-semibold rounded-lg px-5 py-2 hover:bg-gray-300 transition flex-1 text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
