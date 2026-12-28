@php
    $collaborationTypes = [
        'Program Edukasi',
        'Diskusi Publik',
        'Riset & Publikasi',
        'Pelatihan Hukum',
        'Kampanye Literasi',
        'Kemitraan Komunitas',
        'Lainnya',
    ];
@endphp

<form
    method="POST"
    action="{{ url('/kolaborasi') }}"
    class="rounded-[14px] bg-[#f7f8fa] p-5 sm:p-7"
>
    @csrf
    <x-forms.spam-guard />

    <div>
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-teal">
            Form Kolaborasi
        </p>

        <h2 class="mt-2 font-display text-2xl font-bold text-brand-navy sm:text-3xl">
            Ajukan Kolaborasi
        </h2>

        <p class="mt-3 text-sm leading-normal text-slate-600">
            Isi formulir berikut untuk menyampaikan usulan kerja sama dengan Edulaw Project.
        </p>
    </div>

    <div class="mt-6 grid gap-4">
        {{-- Nama --}}
        <div>
            <label for="name" class="block text-sm font-bold text-brand-ink">
                Nama Lengkap <span class="text-brand-navy">*</span>
            </label>

            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                placeholder="Masukkan nama lengkap Anda"
                required
                class="mt-2 block min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-brand-ink outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10"
            >

            @error('name')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Instansi --}}
        <div>
            <label for="institution" class="block text-sm font-bold text-brand-ink">
                Instansi / Komunitas <span class="text-brand-navy">*</span>
            </label>

            <input
                id="institution"
                name="institution"
                type="text"
                value="{{ old('institution') }}"
                placeholder="Contoh: Fakultas Hukum, komunitas, lembaga, atau organisasi"
                required
                class="mt-2 block min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-brand-ink outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10"
            >

            @error('institution')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Email dan WhatsApp --}}
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="email" class="block text-sm font-bold text-brand-ink">
                    Email <span class="text-brand-navy">*</span>
                </label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="nama@email.com"
                    required
                    class="mt-2 block min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-brand-ink outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10"
                >

                @error('email')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-bold text-brand-ink">
                    Nomor WhatsApp <span class="text-brand-navy">*</span>
                </label>

                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    autocomplete="tel"
                    value="{{ old('phone') }}"
                    placeholder="08xxxxxxxxxx"
                    required
                    class="mt-2 block min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-brand-ink outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10"
                >

                @error('phone')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Jenis Kolaborasi --}}
        <div>
            <label for="collaboration_type" class="block text-sm font-bold text-brand-ink">
                Jenis Kolaborasi <span class="text-brand-navy">*</span>
            </label>

            <select
                id="collaboration_type"
                name="collaboration_type"
                required
                class="mt-2 block min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-brand-ink outline-none transition focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10"
            >
                <option value="">Pilih jenis kolaborasi</option>

                @foreach ($collaborationTypes as $type)
                    <option value="{{ $type }}" @selected(old('collaboration_type') === $type)>
                        {{ $type }}
                    </option>
                @endforeach
            </select>

            @error('collaboration_type')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Pesan --}}
        <div>
            <label for="message" class="block text-sm font-bold text-brand-ink">
                Pesan / Usulan Singkat <span class="text-brand-navy">*</span>
            </label>

            <textarea
                id="message"
                name="message"
                rows="5"
                placeholder="Ceritakan bentuk kerja sama yang ingin diajukan..."
                required
                class="mt-2 block w-full resize-y rounded-lg border border-slate-200 bg-white px-3.5 py-3 text-sm leading-normal text-brand-ink outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10"
            >{{ old('message') }}</textarea>

            @error('message')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Privacy note --}}
    <div class="mt-5 flex gap-3 rounded-[12px] bg-white p-4 text-sm leading-normal text-slate-700">
        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-silver text-brand-ink">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 3 5 6v6c0 4.4 2.8 7.4 7 9 4.2-1.6 7-4.6 7-9V6l-7-3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="m9.5 12 1.7 1.7 3.6-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>

        <p>
            Data yang Anda berikan hanya digunakan untuk kebutuhan komunikasi dan tindak lanjut
            kolaborasi. Lihat
            <a href="{{ url('/kebijakan-privasi') }}" class="font-bold text-brand-ink hover:text-brand-black">
                Kebijakan Privasi
            </a>
            kami.
        </p>
    </div>

    {{-- Actions --}}
    <div class="mt-7 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-center">
        <button
            type="submit"
        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-[#294f82]"
        >
            Kirim Usulan Kolaborasi
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>

        <a
            href="https://wa.me/6281529927677"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-brand-navy transition hover:border-brand-teal/40 hover:bg-brand-teal-soft sm:w-auto"
        >
            Hubungi via WhatsApp
        </a>
    </div>

    <p class="mt-4 type-role-meta text-slate-500">
        <span class="text-brand-navy">*</span> Wajib diisi
    </p>
</form>
