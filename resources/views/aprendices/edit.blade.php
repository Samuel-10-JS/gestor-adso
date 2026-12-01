<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Editar aprendiz') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form action="{{ route('aprendices.update', $aprendiz) }}" method="POST" class="space-y-6">
                        @method('PUT')

                        @include('aprendices._form', [
                            'aprendiz' => $aprendiz,
                            'buttonText' => 'Actualizar aprendiz',
                        ])
                    </form>

                    <p class="mt-6">
                        <a href="{{ route('aprendices.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">
                            {{ __('Volver al listado') }}
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
