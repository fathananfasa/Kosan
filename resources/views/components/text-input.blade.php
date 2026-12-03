@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block min-h-11 w-full border-[var(--border)] bg-[var(--surface)] shadow-sm']) }}>
