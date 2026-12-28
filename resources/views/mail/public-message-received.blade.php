<!DOCTYPE html>
<html lang="id">
<body style="margin:0;background:#f4f7fb;padding:24px;font-family:Arial,sans-serif;color:#1e293b;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;padding:28px;">
        <h1 style="margin:0 0 16px;font-size:20px;color:#173b68;">{{ $kind }} baru</h1>
        @foreach ($details as $label => $value)
            <p style="margin:0 0 6px;line-height:1.5;"><strong>{{ $label }}:</strong> {{ $value }}</p>
        @endforeach
        <p style="margin:18px 0 0;padding:16px;background:#f4f7fb;border-radius:8px;line-height:1.6;">{!! nl2br(e($body)) !!}</p>
        <p style="margin:20px 0 0;"><a href="{{ $adminUrl }}" style="color:#173b68;font-weight:bold;">Buka di admin</a></p>
        <p style="margin:12px 0 0;font-size:13px;line-height:1.5;color:#64748b;">Balas surel ini untuk menjawab pengirim langsung. Jangan membuka tautan mencurigakan di dalam pesan.</p>
    </div>
</body>
</html>
