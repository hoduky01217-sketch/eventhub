<fieldset class="space-y-2">
    <legend class="text-xs font-bold text-slate-700 mb-1">Thanh toán qua MoMo bằng</legend>
    @foreach(\App\Models\Payment::METHODS as $value => $label)
        <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="radio" name="method" value="{{ $value }}" @checked($loop->first)
                   class="text-blue-600 focus:ring-blue-500 border-slate-300">
            <span>{{ $label }}</span>
        </label>
    @endforeach
</fieldset>
