@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'ipm-input disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500']) }}>
