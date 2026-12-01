@csrf

<div>
    <x-input-label for="nombre" :value="__('Nombre')" />
    <x-text-input
        id="nombre"
        name="nombre"
        type="text"
        class="mt-1 block w-full"
        :value="old('nombre', $aprendiz->nombre)"
        maxlength="120"
        required
    />
    <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
</div>

<div>
    <x-input-label for="documento" :value="__('Documento')" />
    <x-text-input
        id="documento"
        name="documento"
        type="text"
        class="mt-1 block w-full"
        :value="old('documento', $aprendiz->documento)"
        maxlength="40"
        required
    />
    <x-input-error :messages="$errors->get('documento')" class="mt-2" />
</div>

<div>
    <x-input-label for="correo" :value="__('Correo')" />
    <x-text-input
        id="correo"
        name="correo"
        type="email"
        class="mt-1 block w-full"
        :value="old('correo', $aprendiz->correo)"
        maxlength="120"
        required
    />
    <x-input-error :messages="$errors->get('correo')" class="mt-2" />
</div>

<div>
    <x-input-label for="ficha_id" :value="__('Ficha')" />
    <x-text-input
        id="ficha_id"
        name="ficha_id"
        type="number"
        class="mt-1 block w-full"
        :value="old('ficha_id', $aprendiz->ficha_id)"
    />
    <x-input-error :messages="$errors->get('ficha_id')" class="mt-2" />
</div>

<div class="flex items-center gap-4">
    <x-primary-button>{{ __($buttonText ?? 'Guardar') }}</x-primary-button>
</div>
