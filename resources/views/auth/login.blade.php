@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    @php($school = \App\Models\SchoolProfile::current())
    <div class="mb-7">
        <h2 class="text-2xl font-semibold tracking-tight text-slate-900">
            Selamat datang kembali
        </h2>
        <p class="mt-1.5 text-sm text-slate-500">
            Masuk menggunakan akun {{ $school->school_name }} Anda untuk melanjutkan.
        </p>
    </div>

    <livewire:auth.login-form />
@endsection
