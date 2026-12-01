<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Usuarios') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-2">
                            <div>
                                <x-input-label for="q" :value="__('Buscar')" />
                                <x-text-input
                                    id="q"
                                    name="q"
                                    type="text"
                                    class="mt-1 block w-64"
                                    value="{{ $q }}"
                                    placeholder="{{ __('Nombre o correo') }}"
                                />
                            </div>

                            <div>
                                <x-input-label for="role" :value="__('Rol')" />
                                <select
                                    id="role"
                                    name="role"
                                    class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">{{ __('Todos') }}</option>
                                    @foreach (\App\Models\User::ROLES as $r)
                                        <option value="{{ $r }}" @selected($role === $r)>
                                            {{ ucfirst($r) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <x-primary-button>{{ __('Aplicar') }}</x-primary-button>

                            @if ($q !== '' || $role !== '')
                                <a
                                    href="{{ route('admin.users.index') }}"
                                    class="text-sm text-gray-600 underline hover:text-gray-900 mb-2"
                                >
                                    {{ __('Limpiar') }}
                                </a>
                            @endif
                        </form>

                        <a href="{{ route('admin.users.create') }}">
                            <x-primary-button type="button">{{ __('+ Nuevo usuario') }}</x-primary-button>
                        </a>
                    </div>

                    @if ($users->count())
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-medium text-gray-600">Nombre</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-600">Email</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-600">Rol</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-600">Acciones</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($users as $u)
                                        <tr>
                                            <td class="px-4 py-3">
                                                {{ $u->name }}
                                                @if (auth()->id() === $u->id)
                                                    <span class="text-xs text-gray-500">(tú)</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">{{ $u->email }}</td>
                                            <td class="px-4 py-3">{{ ucfirst($u->role) }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <a
                                                    href="{{ route('admin.users.edit', $u) }}"
                                                    class="text-indigo-600 hover:text-indigo-900"
                                                >
                                                    Editar
                                                </a>

                                                @if (auth()->id() !== $u->id)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.users.destroy', $u) }}"
                                                        class="inline ms-3"
                                                        onsubmit="return confirm('¿Eliminar este usuario?')"
                                                    >
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit" class="text-red-600 hover:text-red-800">
                                                            Eliminar
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            {{ $users->links() }}
                        </div>
                    @else
                        <p class="text-sm text-gray-600">{{ __('No hay usuarios que coincidan con la búsqueda.') }}</p>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
