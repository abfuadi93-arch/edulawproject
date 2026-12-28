@extends('layouts.app')

@section('title', 'Berhenti Berlangganan | Edulaw Project')
@section('meta_description', 'Kelola pemberitahuan program Edulaw Project.')
@section('robots', 'noindex,nofollow')
@section('canonical_url', route('programs.index'))

@section('content')
<section class="channel-section home-surface-paper">
    <div class="mx-auto max-w-xl px-5 py-10 text-center sm:px-6 lg:px-8">
        @if ($subscriber->unsubscribed_at)
            <h1 class="font-display text-2xl font-bold text-brand-navy sm:text-3xl">Anda sudah berhenti berlangganan</h1>
            <p class="mt-3 text-base leading-[1.65] text-slate-600" role="status">Kami tidak akan mengirim pemberitahuan program ke alamat email ini lagi.</p>
            <a href="{{ route('programs.index') }}" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-navy/20 bg-white px-5 text-sm font-bold text-brand-navy transition hover:border-brand-navy">Kembali ke Program</a>
        @else
            <h1 class="font-display text-2xl font-bold text-brand-navy sm:text-3xl">Berhenti menerima pemberitahuan program?</h1>
            <p class="mt-3 text-base leading-[1.65] text-slate-600">Kami tidak akan lagi mengirim email saat program Edulaw berikutnya dibuka.</p>
            <form method="POST" action="{{ $actionUrl }}" class="mt-6">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-navy px-5 text-sm font-bold text-white transition hover:bg-[#102B4B]">Ya, Berhenti Berlangganan</button>
            </form>
        @endif
    </div>
</section>
@endsection
