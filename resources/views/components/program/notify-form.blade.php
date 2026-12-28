@props(['source' => 'programs'])

@php
    $formErrors = $errors->getBag(\App\Http\Controllers\ProgramSubscriptionController::ERROR_BAG);
    $status = session('program_subscription_status');
@endphp

<div id="{{ \App\Http\Controllers\ProgramSubscriptionController::FRAGMENT }}" data-program-notify class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-4 text-left sm:p-5">
    <h3 class="text-base font-bold leading-snug text-brand-navy">Beri tahu saya saat program berikutnya dibuka</h3>

    @if ($status)
        <p class="mt-2 text-sm font-bold leading-normal text-[#087B65]" role="status">{{ $status }}</p>
    @else
        <form method="POST" action="{{ route('program-subscriptions.store') }}" class="mt-3" novalidate>
            @csrf
            <input type="hidden" name="source" value="{{ $source }}">
            <label for="program_notify_email" class="block text-sm font-bold text-brand-ink">Alamat email</label>
            <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                <input id="program_notify_email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="255" required value="{{ old('email') }}" placeholder="nama@email.com" @if ($formErrors->has('email')) aria-invalid="true" aria-describedby="program_notify_email_error" @endif class="block min-h-11 w-full min-w-0 flex-1 rounded-lg border border-slate-400 bg-white px-3.5 text-base text-brand-ink outline-none placeholder:text-slate-500 focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/30">
                <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-brand-navy px-5 text-sm font-bold text-white transition hover:bg-[#102B4B] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-amber">Beri Tahu Saya</button>
            </div>
            @if ($formErrors->has('email'))
                <p id="program_notify_email_error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $formErrors->first('email') }}</p>
            @endif

            <div class="mt-3 flex items-start gap-2.5">
                <input id="program_notify_consent" name="consent" type="checkbox" value="1" required @if ($formErrors->has('consent')) aria-invalid="true" aria-describedby="program_notify_consent_error" @endif class="mt-0.5 size-5 shrink-0 accent-brand-navy">
                <label for="program_notify_consent" class="text-sm leading-normal text-slate-700">Saya setuju menerima email tentang program Edulaw Project sesuai <a href="{{ route('privacy') }}" class="font-bold text-brand-navy underline underline-offset-2">Kebijakan Privasi</a>.</label>
            </div>
            @if ($formErrors->has('consent'))
                <p id="program_notify_consent_error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $formErrors->first('consent') }}</p>
            @endif
        </form>
    @endif
</div>
