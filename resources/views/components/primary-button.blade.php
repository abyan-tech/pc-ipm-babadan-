<button {{ $attributes->merge(['type' => 'submit', 'class' => 'ipm-button disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
