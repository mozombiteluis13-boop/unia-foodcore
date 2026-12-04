<div class="max-w-7xl mx-auto px-4 py-8" wire:poll.3s>
    <script src="https://cdn.tailwindcss.com"></script>

    @php
        $sistemaAbierto = (bool) ($comedorAbierto ?? cache('comedor_abierto', true));
    @endphp

    <!-- ENCABEZADO Y SALDO -->
    <div class="mb-8 border-b pb-4 flex flex-col md:flex-row justify-between items-center gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-emerald-700">UNIA FoodCore - Menú del Estudiante</h1>
            <p class="text-xs text-gray-500 font-semibold mt-1">
                🟢 Ingresa tu DNI, selecciona tus raciones o productos del Kiosco y envía tu pedido
            </p>
        </div>

        <div class="flex items-center gap-3">
            <!-- INDICADOR DE SALDO -->
            @if(!is_null($saldoActual ?? null) || !empty($nombreEstudiante))
                <div class="bg-emerald-50 border border-emerald-200 px-4 py-2 rounded-xl text-right">
                    @if(!empty($nombreEstudiante))
                        <span class="block text-[11px] font-extrabold text-emerald-900 uppercase">
                            {{ $nombreEstudiante }}
                        </span>
                    @endif

                    <span class="block text-[10px] font-extrabold text-emerald-600 uppercase mt-1">Tu Saldo Actual:</span>
                    <span class="text-base font-black text-emerald-800">
                        S/. {{ number_format($saldoActual ?? 0, 2) }}
                    </span>
                </div>
            @endif
        </div>
    </div>

    <!-- CAMPO DNI PRINCIPAL -->
    <div class="bg-white p-5 rounded-2xl border mb-6 shadow-sm">
        <label class="block text-xs font-extrabold text-gray-700 uppercase mb-2">
            🪪 DNI del Estudiante:
        </label>
        <div class="flex flex-col sm:flex-row gap-3 items-center">
            <input type="text"
                   wire:model.live="dni"
                   placeholder="Ingresa tu número de DNI aquí..."
                   maxlength="8"
                   class="w-full border rounded-xl p-3 text-base font-semibold border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:outline-none bg-gray-50 focus:bg-white">

            @if(!empty($nombreEstudiante ?? null))
                <div class="w-full sm:w-auto px-4 py-3 rounded-xl text-xs font-bold {{ str_contains($nombreEstudiante, '❌') ? 'bg-red-50 text-red-600 border border-red-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }} whitespace-nowrap text-center">
                    👤 {{ $nombreEstudiante }}
                </div>
            @endif
        </div>
    </div>

    <!-- MENSAJES DE ESTADO -->
    @if (session()->has('mensaje'))
        <div class="mb-6 p-4 bg-emerald-100 border border-emerald-400 text-emerald-800 rounded-xl text-sm font-bold">
            ✅ {{ session('mensaje') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-800 rounded-xl text-sm font-bold">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    @if (session()->has('exito'))
        <div class="mb-6 p-4 bg-emerald-200 border border-emerald-500 text-emerald-900 rounded-xl text-base font-extrabold text-center">
            🎉 {{ session('exito') }}
        </div>
    @endif

    @if($sistemaAbierto)
        <!-- BARRA DE SECCIONES Y BOTÓN KIOSCO -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <h3 class="font-bold text-lg text-gray-800 flex items-center gap-2">
                <span>📋</span>
                @if($kioscoAbierto)
                    Kiosco Estudiantil ({{ $categoriaKioscoActiva }})
                @elseif($seccionVista === 'extras')
                    Extras Disponibles en el Comedor
                @elseif(($turnoVisible ?? null) === 'Desayuno')
                    Desayuno Disponible en el Comedor
                @else
                    Menú Disponible en el Comedor
                @endif
            </h3>

            <div class="inline-flex flex-wrap items-center gap-2">
                @if(!is_null($turnoVisible) && $kioscoAbierto)
                    <button type="button"
                            wire:click="$set('kioscoAbierto', false)"
                            class="px-4 py-2 rounded-lg text-xs font-extrabold uppercase tracking-wider transition cursor-pointer bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-200">
                        {{ $turnoVisible === 'Desayuno' ? '🍳 Ver Desayuno' : '🍽️ Ver Menú' }}
                    </button>
                @endif

                <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    Kiosco atendiendo
                </span>

                <button type="button"
                        wire:click="abrirKiosco"
                        class="px-4 py-2 rounded-lg text-xs font-extrabold uppercase tracking-wider transition cursor-pointer {{ $kioscoAbierto ? 'bg-amber-500 text-slate-950 shadow-sm' : 'bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-sm' }}">
                    🥤 Kiosco
                </button>
            </div>
        </div>

        @if($kioscoAbierto)
            @php
                $iconosKiosco = [
                    'Bebidas'   => '🥤',
                    'Golosinas' => '🍬',
                    'Snacks'    => '🥨',
                    'Galletas'  => '🍪',
                ];
                $imgCatActiva = $imagenesCategoriasKiosco[$categoriaKioscoActiva] ?? null;
            @endphp

            <div class="bg-white rounded-2xl border p-6 shadow-sm mb-8">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
                    @foreach($categoriasKiosco as $catKiosco)
                        @php
                            $activaKiosco = ($categoriaKioscoActiva === $catKiosco);
                            $imgCatBtn = $imagenesCategoriasKiosco[$catKiosco] ?? null;
                        @endphp
                        <button type="button"
                                wire:click="seleccionarCategoriaKiosco('{{ $catKiosco }}')"
                                class="p-3.5 rounded-xl border transition cursor-pointer flex items-center justify-center gap-2 text-xs font-black uppercase tracking-wider {{ $activaKiosco ? 'bg-amber-500 text-slate-950 border-amber-400 shadow-sm' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100' }}">
                            @if($imgCatBtn)
                                <img src="{{ $imgCatBtn }}"
                                     alt="{{ $catKiosco }}"
                                     class="w-7 h-7 rounded-lg object-cover bg-white border border-black/10 shrink-0">
                            @else
                                <span class="text-lg">{{ $iconosKiosco[$catKiosco] ?? '🛒' }}</span>
                            @endif
                            <span>{{ $catKiosco }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                    <div class="flex items-center gap-2.5">
                        @if($imgCatActiva)
                            <img src="{{ $imgCatActiva }}"
                                 alt="{{ $categoriaKioscoActiva }}"
                                 class="w-9 h-9 rounded-xl object-cover border border-gray-200 shrink-0">
                        @else
                            <span class="text-xl">{{ $iconosKiosco[$categoriaKioscoActiva] ?? '🛒' }}</span>
                        @endif
                        <h4 class="text-base font-black uppercase tracking-wider text-gray-900">
                            {{ $categoriaKioscoActiva }}
                        </h4>
                    </div>
                    <span class="text-xs font-bold text-amber-800 bg-amber-100 px-3 py-1 rounded-full">
                        {{ $productosKiosco->count() }} {{ $productosKiosco->count() === 1 ? 'producto' : 'productos' }}
                    </span>
                </div>

                @if($productosKiosco->isEmpty())
                    <div class="text-center py-10 text-gray-400 bg-gray-50 rounded-2xl border border-dashed border-gray-200">
                        <p class="text-sm font-semibold">No hay productos disponibles en {{ $categoriaKioscoActiva }}.</p>
                    </div>
                @else
                    <div class="max-h-[420px] overflow-y-auto pr-2">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                            @foreach($productosKiosco as $prod)
                                @php
                                    $presentacionesKiosco = is_array($prod->presentaciones) ? $prod->presentaciones : [];
                                    $indiceElegido = $presentacionSeleccionada[$prod->id] ?? null;
                                    $opcionActiva = (!is_null($indiceElegido) && isset($presentacionesKiosco[$indiceElegido]))
                                        ? $presentacionesKiosco[$indiceElegido]
                                        : null;
                                    $precioMostrar = $opcionActiva ? (float) $opcionActiva['precio'] : (float) $prod->precio;
                                    $stockMostrar = $opcionActiva ? (int) ($opcionActiva['stock'] ?? 0) : (int) $prod->stock;
                                @endphp

                                <div class="border border-gray-200 rounded-xl p-4 bg-gradient-to-br from-gray-50/60 to-white shadow-sm flex flex-col justify-between">
                                    <div>
                                        @if(!empty($prod->imagen_url))
                                            <div class="w-full h-28 mb-3 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center overflow-hidden p-2">
                                                <img src="{{ $prod->imagen_url }}"
                                                     alt="{{ $prod->nombre }}"
                                                     class="h-full w-full object-contain">
                                            </div>
                                        @endif

                                        <div class="flex justify-between items-center mb-2 gap-2">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                                {{ $prod->categoria }}
                                            </span>

                                            @if($stockMostrar > 0)
                                                <span class="inline-flex items-center text-xs font-bold text-green-600">
                                                    <span class="w-2 h-2 mr-1.5 bg-green-500 rounded-full animate-pulse"></span> Disponible
                                                </span>
                                            @else
                                                <span class="inline-flex items-center text-xs font-bold text-red-500">
                                                    ❌ Agotado
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="text-base font-extrabold text-gray-800 mb-1">
                                            {{ $prod->nombre }}
                                            @if($opcionActiva)
                                                <span class="text-xs font-bold text-amber-700">({{ $opcionActiva['medida'] }})</span>
                                            @endif
                                        </h3>

                                        @if(!empty($presentacionesKiosco))
                                            <div class="flex flex-wrap gap-1.5 mb-2">
                                                @foreach($presentacionesKiosco as $idxP => $presK)
                                                    @php
                                                        $esElegida = ((int) $indiceElegido === (int) $idxP);
                                                        $stkP = (int) ($presK['stock'] ?? 0);
                                                    @endphp
                                                    <button type="button"
                                                            wire:click="seleccionarPresentacionKiosco({{ $prod->id }}, {{ $idxP }})"
                                                            class="px-2 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $esElegida ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-amber-50 text-amber-900 border-amber-200 hover:bg-amber-100' }}">
                                                        {{ $presK['medida'] }} · S/. {{ number_format((float) $presK['precio'], 2) }} ({{ $stkP }})
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif

                                        <div class="text-amber-700 font-black text-sm mb-2">
                                            Precio: S/. {{ number_format($precioMostrar, 2) }}
                                        </div>

                                        <p class="text-xs text-gray-600 mb-4">
                                            Stock disponible: <span class="font-extrabold text-amber-700 text-sm">{{ $stockMostrar }}</span>
                                        </p>
                                    </div>

                                    <div>
                                        @if($stockMostrar > 0)
                                            <button type="button"
                                                    wire:click="agregarProductoKiosco({{ $prod->id }})"
                                                    class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold py-2.5 px-4 rounded-xl text-xs transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                                                <span>🛒</span> Agregar al Pedido
                                            </button>
                                        @else
                                            <button disabled class="w-full bg-gray-200 text-gray-400 font-bold py-2.5 px-4 rounded-xl text-xs cursor-not-allowed">
                                                Sin Stock Disponible
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @else
            @if(!is_null($turnoVisible))
                <div class="mb-8">
                    <div class="flex flex-wrap items-center justify-end gap-4 mb-6">
                        <div class="inline-flex p-1 bg-gray-100 border border-gray-200 rounded-xl gap-1">
                            <button type="button"
                                    wire:click="cambiarSeccionVista('menu')"
                                    class="px-4 py-2 rounded-lg text-xs font-extrabold uppercase tracking-wider transition cursor-pointer {{ $seccionVista === 'menu' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                                {{ ($turnoVisible ?? null) === 'Desayuno' ? '🍳 Desayuno' : '🍽️ Menú' }}
                            </button>

                            @if(($turnoVisible ?? null) === 'Almuerzo')
                                <button type="button"
                                        wire:click="cambiarSeccionVista('extras')"
                                        class="px-4 py-2 rounded-lg text-xs font-extrabold uppercase tracking-wider transition cursor-pointer {{ $seccionVista === 'extras' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                                    ⚡ Extras
                                </button>
                            @endif
                        </div>
                    </div>

                    @php
                        $grupos = $insumos->groupBy(function($item) {
                            $cat = trim($item->categoria ?? $item->unidad ?? '');
                            $nombreLower = strtolower($item->nombre);

                            if(!empty($cat) && strcasecmp($cat, 'General') !== 0 && strcasecmp($cat, 'Porción') !== 0) {
                                return strtoupper($cat);
                            }

                            if(str_contains($nombreLower, 'camu') || str_contains($nombreLower, 'chicha') || str_contains($nombreLower, 'maracuya') || str_contains($nombreLower, 'jugo') || str_contains($nombreLower, 'refresco') || str_contains($nombreLower, 'kinua') || str_contains($nombreLower, 'quinua') || str_contains($nombreLower, 'te')) {
                                return 'BEBIDAS';
                            }
                            elseif(str_contains($nombreLower, 'pan') || str_contains($nombreLower, 'huevo') || str_contains($nombreLower, 'palta')) {
                                return 'PANES';
                            }
                            elseif(str_contains($nombreLower, 'huancaina') || str_contains($nombreLower, 'postre') || str_contains($nombreLower, 'gelatina') || str_contains($nombreLower, 'mazamorra') || str_contains($nombreLower, 'fruta')) {
                                return 'POSTRES';
                            }
                            else {
                                return 'PLATOS DE FONDO';
                            }
                        });
                    @endphp

                    <div class="w-full overflow-x-auto pb-4">
                        <div class="flex gap-6 items-start min-w-[700px]">
                            @forelse($grupos as $categoriaNombre => $items)
                                @php
                                    $esColumnaAcompanamiento = (($turnoVisible ?? null) === 'Almuerzo' && $seccionVista === 'menu' && in_array($categoriaNombre, ['BEBIDAS', 'POSTRES'], true));
                                @endphp

                                <div class="w-80 flex-shrink-0 bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
                                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-5 rounded-full {{ $seccionVista === 'extras' ? 'bg-amber-500' : 'bg-emerald-600' }}"></span>
                                            <h4 class="text-base font-black uppercase tracking-wider text-gray-900">
                                                {{ $categoriaNombre }}
                                            </h4>
                                        </div>
                                        <span class="text-xs font-bold {{ $seccionVista === 'extras' ? 'text-amber-700 bg-amber-50' : 'text-emerald-700 bg-emerald-50' }} px-2.5 py-1 rounded-full">
                                            {{ $items->count() }} {{ $items->count() == 1 ? 'opción' : 'opciones' }}
                                        </span>
                                    </div>

                                    @if($esColumnaAcompanamiento && !($tieneMenuSeleccionado ?? false))
                                        <div class="mb-3 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-800">
                                            🔒 Selecciona primero tu Plato de Fondo para habilitar {{ strtolower($categoriaNombre) }}.
                                        </div>
                                    @endif

                                    <div class="max-h-[450px] overflow-y-auto pr-2 flex flex-col gap-4">
                                        @foreach($items as $item)
                                            @php
                                                $bloqueadoPorFaltaDeMenu = (
                                                    ($item->turno ?? '') === 'Almuerzo'
                                                    && !($item->es_extra ?? false)
                                                    && (float) ($item->precio ?? 0) <= 0
                                                    && $esColumnaAcompanamiento
                                                    && !($tieneMenuSeleccionado ?? false)
                                                );
                                            @endphp

                                            <div class="border border-gray-200 rounded-xl p-4 bg-gradient-to-br from-gray-50/50 to-white shadow-sm flex flex-col justify-between">
                                                <div>
                                                    <div class="flex justify-between items-start mb-2 gap-2">
                                                        <div class="flex items-center gap-1.5 flex-wrap">
                                                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                                                {{ $item->turno ?? 'General' }}
                                                            </span>
                                                            @if($item->es_extra ?? false)
                                                                <span class="text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                                                    EXTRA
                                                                </span>
                                                            @endif
                                                        </div>

                                                        @if($item->cantidad > 0)
                                                            <span class="inline-flex items-center text-xs font-bold text-green-600">
                                                                <span class="w-2 h-2 mr-1.5 bg-green-500 rounded-full animate-pulse"></span> Disponible
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center text-xs font-bold text-red-500">
                                                                ❌ Agotado
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <h3 class="text-lg font-extrabold text-gray-800 mb-1">{{ $item->nombre }}</h3>

                                                    <div class="{{ ($item->es_extra ?? false) ? 'text-amber-700' : 'text-emerald-700' }} font-black text-sm mb-2">
                                                        @if(($item->precio ?? 0) > 0)
                                                            Precio: S/. {{ number_format($item->precio, 2) }}
                                                        @else
                                                            INCLUIDO (S/. 0.00)
                                                        @endif
                                                    </div>

                                                    <p class="text-xs text-gray-600 mb-4">
                                                        Raciones disponibles: <span class="font-extrabold text-emerald-600 text-base">{{ $item->cantidad }}</span>
                                                    </p>
                                                </div>

                                                <div>
                                                    @if($item->cantidad <= 0)
                                                        <button disabled class="w-full bg-gray-200 text-gray-400 font-bold py-2.5 px-4 rounded-xl text-xs cursor-not-allowed">
                                                            Sin Stock Disponible
                                                        </button>
                                                    @elseif($bloqueadoPorFaltaDeMenu)
                                                        <button disabled class="w-full bg-gray-100 border border-gray-200 text-gray-400 font-bold py-2.5 px-4 rounded-xl text-xs cursor-not-allowed flex items-center justify-center gap-1.5">
                                                            <span>🔒</span> Elige tu Menú primero
                                                        </button>
                                                    @else
                                                        <button wire:click="agregarItem({{ $item->id }})"
                                                                class="w-full {{ ($item->es_extra ?? false) ? 'bg-amber-500 hover:bg-amber-600 text-slate-950' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }} font-bold py-2.5 px-4 rounded-xl text-xs transition shadow-md flex items-center justify-center gap-2 cursor-pointer">
                                                            <span>🛒</span> {{ ($item->es_extra ?? false) ? 'Solicitar Extra' : 'Solicitar mi Ración' }}
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="w-full text-center py-10 text-gray-400 bg-white rounded-2xl border">
                                    <p class="text-base font-semibold">
                                        {{ $seccionVista === 'extras' ? 'No hay extras disponibles en este momento.' : 'No hay menús disponibles en este momento.' }}
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-white border border-emerald-100 rounded-3xl p-10 text-center shadow-sm max-w-xl mx-auto my-6">
                    <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 px-4 py-2 rounded-xl text-xs font-extrabold uppercase tracking-wider mb-4">
                        <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                        Comedor ABIERTO
                    </div>
                    <h2 class="text-xl font-black text-gray-900 mb-2">El Comedor está ABIERTO</h2>
                    <p class="text-sm text-gray-500 font-medium leading-relaxed max-w-md mx-auto mb-6">
                        Por ahora no hay menú publicado para este momento, pero el <span class="font-bold text-amber-700">Kiosco sí está disponible</span> para comprar con tu saldo.
                    </p>
                    <button type="button"
                            wire:click="abrirKiosco"
                            class="inline-flex items-center gap-2 bg-amber-500 hover:bg-amber-600 text-slate-950 px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider transition shadow-sm cursor-pointer">
                        <span>🥤</span> Ir al Kiosco
                    </button>
                </div>
            @endif
        @endif

        <!-- TABLA DE RESUMEN Y BOTÓN DE ENVIAR -->
        <div class="bg-white rounded-2xl border p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-gray-800 mb-4 flex items-center gap-2">
                <span>📋</span> Resumen de tu Pedido Actual
            </h2>

            <div class="overflow-x-auto mb-6">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b text-gray-600 text-xs uppercase font-extrabold">
                            <th class="p-3">Ítem Seleccionado</th>
                            <th class="p-3">Categoría</th>
                            <th class="p-3">Precio</th>
                            <th class="p-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($seleccionados as $index => $sel)
                            <tr class="hover:bg-emerald-50/50 transition">
                                <td class="p-3 font-bold text-gray-800">
                                    {{ $sel['nombre'] }}
                                    @if(!empty($sel['es_extra']))
                                        <span class="ml-1.5 text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                            EXTRA
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full {{ ($sel['origen'] ?? 'comedor') === 'kiosco' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $sel['categoria'] ?? $sel['unidad'] ?? 'General' }}
                                    </span>
                                </td>
                                <td class="p-3 font-black text-emerald-700">
                                    S/. {{ number_format($sel['precio'] ?? 0, 2) }}
                                </td>
                                <td class="p-3 text-right">
                                    <button wire:click="quitarItem({{ $index }})"
                                            class="text-red-500 hover:text-red-700 font-bold text-xs cursor-pointer">
                                        ✕ Quitar
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-6 text-center text-gray-400 text-xs font-semibold">
                                    Aún no has seleccionado ningún plato, bebida o producto del Kiosco.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(count($seleccionados) > 0)
                <div class="border-t pt-5 mb-6 space-y-4">
                    <div>
                        <label class="block text-xs font-extrabold text-gray-700 uppercase mb-2">
                            📍 ¿Cómo recibirás tu pedido?
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="button"
                                    wire:click="seleccionarModalidadEntrega('comedor')"
                                    class="p-3.5 rounded-xl border text-left transition cursor-pointer flex items-center gap-3 {{ $modalidadEntrega === 'comedor' ? 'bg-emerald-50 border-emerald-500 text-emerald-950 shadow-sm' : 'bg-gray-50 border-gray-200 text-gray-700 hover:bg-gray-100' }}">
                                <span class="text-xl">🍽️</span>
                                <div>
                                    <span class="block text-xs font-black uppercase">Comer en el Comedor</span>
                                    <span class="block text-[11px] font-semibold text-gray-500">Iré a comer al comedor</span>
                                </div>
                            </button>

                            <button type="button"
                                    wire:click="seleccionarModalidadEntrega('delivery')"
                                    class="p-3.5 rounded-xl border text-left transition cursor-pointer flex items-center gap-3 {{ $modalidadEntrega === 'delivery' ? 'bg-amber-50 border-amber-500 text-amber-950 shadow-sm' : 'bg-gray-50 border-gray-200 text-gray-700 hover:bg-gray-100' }}">
                                <span class="text-xl">🛵</span>
                                <div>
                                    <span class="block text-xs font-black uppercase">Delivery (Solo UNIA)</span>
                                    <span class="block text-[11px] font-semibold text-gray-500">Entrega dentro del campus UNIA</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    @if($modalidadEntrega === 'delivery')
                        <div id="bloque-mapa-unia"
                             wire:ignore
                             class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block text-xs font-extrabold text-amber-950 uppercase">
                                    🗺️ Marca tu ubicación en el mapa de la UNIA:
                                </label>
                                <button type="button"
                                        onclick="window.__uniaMapaDelivery && window.__uniaMapaDelivery.usarUbicacion()"
                                        class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-slate-950 rounded-xl text-[11px] font-black uppercase cursor-pointer">
                                    📍 Usar mi ubicación
                                </button>
                            </div>

                            <div id="mapa-estudiante-unia"
                                 style="width: 100%; height: 260px; min-height: 260px;"
                                 class="rounded-xl border border-amber-300 bg-slate-100 relative z-10"></div>

                            <p id="estado-mapa-unia" class="text-[11px] font-bold text-amber-800">
                                Toca el mapa o presiona "Usar mi ubicación" para marcar tu punto dentro de la UNIA.
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-gray-700 uppercase mb-1.5">
                                🏫 Descripción de tu ubicación dentro de la UNIA:
                            </label>
                            <input type="text"
                                   wire:model.live="ubicacionUnia"
                                   maxlength="200"
                                   placeholder="Ej. Pabellón de Aulas 2do piso, aula 204 / Biblioteca / Residencia..."
                                   class="w-full border rounded-xl p-3 text-sm font-semibold border-amber-300 focus:ring-2 focus:ring-amber-500 focus:outline-none bg-amber-50/40 focus:bg-white">
                            <p class="text-[11px] font-bold text-amber-800 mt-1.5">
                                Solo entregas dentro del campus de la UNIA. Toca el mapa o usa tu ubicación y describe dónde te encuentras.
                            </p>
                        </div>

                        <script>
                            if (!window.__uniaMapaDelivery) {
                                window.__uniaMapaDelivery = (function () {
                                    const uniaCentro = [-8.3565, -74.5685];
                                    let mapaEst = null;
                                    let marcadorEst = null;

                                    function setEstado(texto) {
                                        const msg = document.getElementById('estado-mapa-unia');
                                        if (msg) msg.textContent = texto;
                                    }

                                    function enviarCoordenadas(lat, lng, texto) {
                                        if (!window.Livewire || typeof window.Livewire.find !== 'function') return;
                                        const bloque = document.getElementById('bloque-mapa-unia');
                                        const root = bloque ? bloque.closest('[wire\\:id]') : null;
                                        if (!root) return;
                                        const comp = window.Livewire.find(root.getAttribute('wire:id'));
                                        if (comp && typeof comp.call === 'function') {
                                            comp.call('establecerUbicacionMapa', lat, lng, texto);
                                        }
                                    }

                                    function ponerPin(lat, lng, texto) {
                                        if (!mapaEst || typeof window.L === 'undefined') return;

                                        if (marcadorEst) {
                                            marcadorEst.setLatLng([lat, lng]);
                                        } else {
                                            marcadorEst = window.L.marker([lat, lng], { draggable: true }).addTo(mapaEst);
                                            marcadorEst.on('dragend', function () {
                                                const pos = marcadorEst.getLatLng();
                                                setEstado('📍 Punto marcado: ' + pos.lat.toFixed(6) + ', ' + pos.lng.toFixed(6));
                                                enviarCoordenadas(pos.lat, pos.lng, 'Punto ajustado en UNIA');
                                            });
                                        }

                                        setEstado('📍 Punto marcado: ' + lat.toFixed(6) + ', ' + lng.toFixed(6));
                                        enviarCoordenadas(lat, lng, texto);
                                    }

                                    function crearMapa() {
                                        const el = document.getElementById('mapa-estudiante-unia');
                                        if (!el || typeof window.L === 'undefined') return;

                                        if (mapaEst) {
                                            mapaEst.remove();
                                            mapaEst = null;
                                            marcadorEst = null;
                                        }

                                        mapaEst = window.L.map(el, {
                                            center: uniaCentro,
                                            zoom: 17
                                        });

                                        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                            maxZoom: 19,
                                            attribution: '&copy; OpenStreetMap'
                                        }).addTo(mapaEst);

                                        window.L.circle(uniaCentro, {
                                            radius: 450,
                                            color: '#d97706',
                                            fillColor: '#f59e0b',
                                            fillOpacity: 0.14
                                        }).addTo(mapaEst);

                                        mapaEst.on('click', function (e) {
                                            ponerPin(e.latlng.lat, e.latlng.lng, 'Punto seleccionado en UNIA');
                                        });

                                        setTimeout(function () {
                                            if (mapaEst) mapaEst.invalidateSize(true);
                                        }, 150);
                                    }

                                    function cargarLeaflet() {
                                        const el = document.getElementById('mapa-estudiante-unia');
                                        if (!el) return;

                                        if (typeof window.L !== 'undefined') {
                                            crearMapa();
                                            return;
                                        }

                                        if (!document.getElementById('unia-leaflet-css')) {
                                            const link = document.createElement('link');
                                            link.id = 'unia-leaflet-css';
                                            link.rel = 'stylesheet';
                                            link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                                            document.head.appendChild(link);
                                        }

                                        let script = document.getElementById('unia-leaflet-js');
                                        if (!script) {
                                            script = document.createElement('script');
                                            script.id = 'unia-leaflet-js';
                                            script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                                            script.onload = crearMapa;
                                            script.onerror = function () {
                                                setEstado('⚠️ No se pudo cargar el mapa desde internet.');
                                            };
                                            document.body.appendChild(script);
                                        } else {
                                            script.addEventListener('load', crearMapa, { once: true });
                                        }
                                    }

                                    function usarUbicacion() {
                                        cargarLeaflet();

                                        if (!navigator.geolocation) {
                                            setEstado('⚠️ Tu navegador no soporta geolocalización.');
                                            return;
                                        }

                                        setEstado('⏳ Obteniendo tu ubicación actual...');
                                        navigator.geolocation.getCurrentPosition(
                                            function (pos) {
                                                const lat = pos.coords.latitude;
                                                const lng = pos.coords.longitude;
                                                if (mapaEst) {
                                                    mapaEst.setView([lat, lng], 18);
                                                    mapaEst.invalidateSize(true);
                                                }
                                                ponerPin(lat, lng, 'Mi ubicación actual en UNIA');
                                            },
                                            function () {
                                                setEstado('⚠️ No se pudo obtener tu GPS. Toca el mapa directamente para marcar tu punto.');
                                            }
                                        );
                                    }

                                    return {
                                        montar: cargarLeaflet,
                                        usarUbicacion: usarUbicacion
                                    };
                                })();
                            }

                            setTimeout(function () {
                                if (window.__uniaMapaDelivery) {
                                    window.__uniaMapaDelivery.montar();
                                }
                            }, 120);
                        </script>
                    @else
                        <div class="bg-emerald-50/70 border border-emerald-200 rounded-2xl px-4 py-3 text-xs font-bold text-emerald-900">
                            🍽️ Pedido registrado para ir a comer en el comedor.
                        </div>
                    @endif
                </div>

                <div class="border-t pt-4 mb-6 flex justify-between items-center bg-gray-50 p-4 rounded-xl">
                    <span class="text-xs font-extrabold text-gray-600 uppercase">Total a Descontar de tu Saldo:</span>
                    <span class="text-lg font-black text-emerald-700">
                        S/. {{ number_format(collect($seleccionados)->sum('precio'), 2) }}
                    </span>
                </div>

                <button wire:click="enviarPedidoFinal"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 px-6 rounded-xl text-base transition shadow-lg flex items-center justify-center gap-3 uppercase tracking-wider cursor-pointer">
                    <span>🚀</span> Enviar Pedido
                </button>
            @endif
        </div>
    @else
        <div class="bg-white border border-rose-100 rounded-3xl p-12 text-center shadow-sm max-w-xl mx-auto my-6">
            <div class="w-20 h-20 bg-rose-50 text-rose-600 rounded-3xl flex items-center justify-center text-4xl mx-auto mb-6 shadow-sm">
                🔒
            </div>
            <h2 class="text-2xl font-black text-gray-900 mb-2">El Comedor se encuentra CERRADO</h2>
            <p class="text-sm text-gray-500 font-medium leading-relaxed max-w-md mx-auto mb-6">
                En este momento el servicio de comedor y kiosco no está recibiendo pedidos.
            </p>
            <div class="inline-flex items-center gap-2 bg-rose-50 text-rose-700 px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider">
                <span class="w-2 h-2 rounded-full bg-rose-600 animate-pulse"></span>
                Sistema cerrado
            </div>
        </div>
    @endif
</div>