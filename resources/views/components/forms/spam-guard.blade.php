{{-- Kolom jebakan: tidak terlihat orang, biasanya diisi robot. --}}
<div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
    <label>Biarkan kolom ini kosong
        <input type="text" name="konfirmasi_robot" value="" tabindex="-1" autocomplete="off">
    </label>
</div>
@if ($errors->has('konfirmasi_robot') || $errors->has('formulir'))
    <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-600" role="alert">{{ $errors->first('formulir') ?: $errors->first('konfirmasi_robot') }}</p>
@endif
