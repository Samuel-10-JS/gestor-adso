<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Aprendices') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                        <form method="GET" action="{{ route('aprendices.index') }}" class="flex flex-wrap items-end gap-2">
                            <div>
                                <x-input-label for="q" :value="__('Buscar')" />
                                <x-text-input
                                    id="q"
                                    name="q"
                                    type="text"
                                    class="mt-1 block w-64"
                                    value="{{ $q }}"
                                    placeholder="{{ __('Nombre o documento') }}"
                                />
                            </div>

                            <x-primary-button>{{ __('Buscar') }}</x-primary-button>

                            @if ($q !== '')
                                <a
                                    href="{{ route('aprendices.index') }}"
                                    class="text-sm text-gray-600 underline hover:text-gray-900 mb-2"
                                >
                                    {{ __('Limpiar') }}
                                </a>
                            @endif
                        </form>

                        @can('create', App\Models\Aprendiz::class)
                            <a href="{{ route('aprendices.create') }}">
                                <x-primary-button type="button">{{ __('+ Nuevo aprendiz') }}</x-primary-button>
                            </a>
                        @endcan
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">ID</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Nombre</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Documento</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Correo</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Ficha</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Acciones</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @forelse ($aprendices as $aprendiz)
                                    <tr>
                                        <td class="px-4 py-3">{{ $aprendiz->id }}</td>
                                        <td class="px-4 py-3">{{ $aprendiz->nombre }}</td>
                                        <td class="px-4 py-3">{{ $aprendiz->documento }}</td>
                                        <td class="px-4 py-3">{{ $aprendiz->correo }}</td>
                                        <td class="px-4 py-3">{{ $aprendiz->ficha_id ?? 'Sin ficha' }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @can('update', $aprendiz)
                                                <a
                                                    href="{{ route('aprendices.edit', $aprendiz) }}"
                                                    class="text-indigo-600 hover:text-indigo-900"
                                                >
                                                    Editar
                                                </a>
                                            @endcan

                                            @can('delete', $aprendiz)
                                                <form
                                                    action="{{ route('aprendices.destroy', $aprendiz) }}"
                                                    method="POST"
                                                    class="inline ms-3"
                                                    onsubmit="return confirm('¿Eliminar este aprendiz?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="text-red-600 hover:text-red-800">
                                                        Eliminar
                                                    </button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-3 text-gray-600">
                                            {{ __('No hay aprendices registrados.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6">
                        {{ $aprendices->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
