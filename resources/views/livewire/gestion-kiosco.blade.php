<div class="min-h-screen bg-slate-950 text-slate-100 p-5 lg:p-8 font-sans selection:bg-indigo-500 selection:text-white">
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- ENCABEZADO Y NAVEGACIÓN -->
    <header class="flex flex-col xl:flex-row justify-between items-start xl:items-center mb-6 pb-5 border-b border-slate-800/80 gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-2xl shadow-xl">
                🥤
            </div>
            <div>
                <h1 class="text-2xl lg:text-3xl font-black tracking-tight text-white">
                    Módulo <span class="bg-gradient-to-r from-amber-400 via-orange-400 to-rose-400 bg-clip-text text-transparent">Kiosco</span>
                </h1>
                <p class="text-xs text-slate-400 font-medium mt-0.5">Gestión independiente de Bebidas, Golosinas, Snacks y Galletas</p>
            </div>
        </div>

        <nav class="flex flex-wrap items-center gap-2.5 bg-slate-900/90 p-2 rounded-3xl border border-slate-800 shadow-2xl w-full xl:w-auto">
            <a href="{{ route('dashboard') }}" class="flex-1 xl:flex-none px-5 py-3 rounded-2xl text-slate-300 hover:text-white hover:bg-slate-800/80 font-bold text-xs uppercase tracking-widest transition-all text-center">Dashboard</a>
            <a href="/inventario" class="flex-1 xl:flex-none px-5 py-3 rounded-2xl text-slate-300 hover:text-white hover:bg-slate-800/80 font-bold text-xs uppercase tracking-widest transition-all text-center">Menú</a>
            <a href="/estudiantes" class="flex-1 xl:flex-none px-5 py-3 rounded-2xl text-slate-300 hover:text-white hover:bg-slate-800/80 font-bold text-xs uppercase tracking-widest transition-all text-center">Estudiantes</a>
            <span class="flex-1 xl:flex-none px-5 py-3 rounded-2xl bg-amber-500 text-slate-950 font-black text-xs uppercase tracking-widest shadow-lg shadow-amber-500/30 text-center">Kiosco</span>
        </nav>
    </header>

    @if (session()->has('kiosco_ok'))
        <div class="mb-5 p-3.5 bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 rounded-2xl text-sm font-bold">
            ✅ {{ session('kiosco_ok') }}
        </div>
    @endif

    <!-- 4 BOTONES PRINCIPALES DE CATEGORÍA (PANTALLA COMPLETA POR CATEGORÍA) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
        @foreach ($categorias as $cat)
            @php
                $activa = ($categoriaActiva === $cat);
                $imgCat = $imagenesCategorias[$cat] ?? null;
                $iconoCat = match ($cat) {
                    'Bebidas'   => '🥤',
                    'Golosinas' => '🍬',
                    'Snacks'    => '🥨',
                    'Galletas'  => '🍪',
                    default     => '🛒',
                };
            @endphp
            <button type="button"
                    wire:click="seleccionarCategoria('{{ $cat }}')"
                    class="p-4 rounded-2xl border transition-all cursor-pointer flex items-center justify-between {{ $activa ? 'bg-amber-500 text-slate-950 border-amber-400 shadow-lg shadow-amber-500/25 font-black' : 'bg-slate-900/90 text-slate-200 border-slate-800 hover:border-slate-700 font-bold' }}">
                <div class="flex items-center gap-3">
                    @if ($imgCat)
                        <img src="{{ $imgCat }}"
                             alt="{{ $cat }}"
                             class="w-9 h-9 rounded-xl object-cover bg-slate-950/30 border border-white/10 shrink-0">
                    @else
                        <span class="text-2xl">{{ $iconoCat }}</span>
                    @endif
                    <span class="text-sm uppercase tracking-wider">{{ $cat }}</span>
                </div>
                <span class="px-2.5 py-1 rounded-xl text-xs font-mono font-black {{ $activa ? 'bg-slate-950/20 text-slate-950' : 'bg-slate-800 text-amber-400' }}">
                    {{ $conteos[$cat] ?? 0 }}
                </span>
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- FORMULARIO RÁPIDO DE REGISTRO -->
        <div class="lg:col-span-4 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-2xl h-fit">
            <h2 class="text-lg font-black text-white mb-1">Nuevo Producto</h2>
            <p class="text-xs text-slate-400 mb-4">Agrega un producto a la categoría seleccionada o cámbiala aquí.</p>

            <form wire:submit.prevent="guardarProducto" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Categoría</label>
                    <select wire:model="categoria"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        @foreach ($categorias as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    @error('categoria') <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Nombre del producto</label>
                    <input type="text"
                           wire:model="nombre"
                           placeholder="Ej. Inca Kola 500ml, Sporade, Sublime, Oreo"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    @error('nombre') <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Precio (S/.)</label>
                        <input type="number"
                               step="0.10"
                               min="0.10"
                               wire:model="precio"
                               placeholder="2.50"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm font-mono focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        @error('precio') <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Stock inicial</label>
                        <input type="number"
                               min="0"
                               wire:model="stock"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white text-sm font-mono focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        @error('stock') <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3.5 px-4 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-widest shadow-lg shadow-amber-500/25 transition cursor-pointer">
                    Guardar en Kiosco
                </button>
            </form>
        </div>

        <!-- PANTALLA COMPLETA DE LA CATEGORÍA ACTIVA -->
        <div class="lg:col-span-8 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-2xl">
            @php
                $iconoActiva = match ($categoriaActiva) {
                    'Bebidas'   => '🥤',
                    'Golosinas' => '🍬',
                    'Snacks'    => '🥨',
                    'Galletas'  => '🍪',
                    default     => '🛒',
                };
            @endphp
            <div class="flex items-center justify-between mb-5 pb-3 border-b border-slate-800">
                <div class="flex items-center gap-3">
                    @if (!empty($imagenesCategorias[$categoriaActiva]))
                        <img src="{{ $imagenesCategorias[$categoriaActiva] }}"
                             alt="{{ $categoriaActiva }}"
                             class="w-10 h-10 rounded-xl object-cover border border-slate-700 shrink-0">
                    @else
                        <span class="text-2xl">{{ $iconoActiva }}</span>
                    @endif
                    <div>
                        <h2 class="text-xl font-black text-white">{{ $categoriaActiva }}</h2>
                        <p class="text-xs text-slate-400">Mostrando únicamente los productos de {{ $categoriaActiva }}</p>
                    </div>
                </div>
                <span class="text-xs font-mono text-amber-400 bg-amber-500/10 border border-amber-500/20 px-3 py-1 rounded-full">
                    {{ $productos->count() }} {{ $productos->count() === 1 ? 'producto' : 'productos' }}
                </span>
            </div>

            @if ($productos->isEmpty())
                <div class="py-14 text-center border border-dashed border-slate-800 rounded-2xl">
                    <p class="text-slate-400 text-sm font-semibold">Aún no hay productos registrados en <span class="text-amber-400">{{ $categoriaActiva }}</span>.</p>
                    <p class="text-xs text-slate-500 mt-1">Usa el formulario de la izquierda para agregar el primero.</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($productos as $prod)
                        @php
                            $presentacionesProd = is_array($prod->presentaciones) ? $prod->presentaciones : [];
                        @endphp
                        <div class="bg-slate-950/90 border border-slate-800 rounded-2xl p-4 flex flex-col justify-between gap-4 hover:border-amber-500/40 transition">
                            <div>
                                @if ($prod->imagen_url)
                                    <div class="w-full h-32 mb-3 rounded-xl bg-slate-900/90 border border-slate-800/80 flex items-center justify-center overflow-hidden p-2">
                                        <img src="{{ $prod->imagen_url }}"
                                             alt="{{ $prod->nombre }}"
                                             class="h-full w-full object-contain">
                                    </div>
                                @endif

                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-mono uppercase text-amber-400 bg-amber-500/10 px-2.5 py-0.5 rounded-lg">
                                        {{ $prod->categoria }}
                                    </span>
                                    <span class="text-xs font-mono font-bold {{ $prod->stock > 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                        Stock: {{ $prod->stock }}
                                    </span>
                                </div>

                                <div class="flex items-start justify-between gap-2 mt-2.5">
                                    <h3 class="text-base font-extrabold text-white">{{ $prod->nombre }}</h3>
                                    <button type="button"
                                            wire:click="alternarFormularioPresentacion({{ $prod->id }})"
                                            class="px-2 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 font-bold text-[11px] shrink-0 transition cursor-pointer">
                                        + Medida
                                    </button>
                                </div>

                                <p class="text-lg font-black text-cyan-400 font-mono mt-1">
                                    S/. {{ number_format((float) $prod->precio, 2) }}
                                </p>

                                @if (!empty($presentacionesProd))
                                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                                        @foreach ($presentacionesProd as $idx => $pres)
                                            @php $stockPres = (int) ($pres['stock'] ?? 0); @endphp
                                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-900 border border-slate-700 text-[11px] font-mono text-slate-200">
                                                <span>
                                                    {{ $pres['medida'] }} · S/. {{ number_format((float) $pres['precio'], 2) }}
                                                    <strong class="{{ $stockPres > 0 ? 'text-emerald-400' : 'text-rose-400' }}">(Stk: {{ $stockPres }})</strong>
                                                </span>
                                                <button type="button"
                                                        wire:click="iniciarEditarMedida({{ $prod->id }}, {{ $idx }})"
                                                        class="text-sky-400 hover:text-sky-300 font-bold cursor-pointer px-0.5"
                                                        title="Editar medida">✎</button>
                                                <button type="button"
                                                        wire:click="quitarPresentacion({{ $prod->id }}, {{ $idx }})"
                                                        class="text-rose-400 hover:text-rose-300 font-bold cursor-pointer px-0.5"
                                                        title="Quitar medida">×</button>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($editandoMedidaProdId === $prod->id && !is_null($editandoMedidaIndice))
                                    <div class="mt-3 p-2.5 rounded-xl bg-slate-900 border border-sky-500/40 space-y-2">
                                        <p class="text-[11px] font-bold text-sky-300 uppercase">Editar medida</p>
                                        <div class="grid grid-cols-3 gap-1.5">
                                            <input type="text"
                                                   wire:model="medidaEditTexto"
                                                   placeholder="Medida"
                                                   class="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs focus:outline-none focus:border-sky-500">
                                            <input type="number"
                                                   step="0.10"
                                                   min="0.10"
                                                   wire:model="medidaEditPrecio"
                                                   placeholder="Precio"
                                                   class="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs font-mono focus:outline-none focus:border-sky-500">
                                            <input type="number"
                                                   min="0"
                                                   wire:model="medidaEditStock"
                                                   placeholder="Stock"
                                                   class="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs font-mono focus:outline-none focus:border-sky-500">
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="button"
                                                    wire:click="guardarEdicionMedida"
                                                    class="flex-1 py-1.5 rounded-lg bg-sky-500 hover:bg-sky-400 text-slate-950 font-black text-[11px] uppercase cursor-pointer">
                                                Guardar
                                            </button>
                                            <button type="button"
                                                    wire:click="cancelarEditarMedida"
                                                    class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[11px] uppercase cursor-pointer">
                                                Cancelar
                                            </button>
                                        </div>
                                    </div>
                                @endif

                                @if ($productoEditandoPresentacion === $prod->id)
                                    <div class="mt-3 p-2.5 rounded-xl bg-slate-900 border border-amber-500/40 space-y-2">
                                        <div class="grid grid-cols-3 gap-1.5">
                                            <input type="text"
                                                   wire:model="nuevaMedida.{{ $prod->id }}"
                                                   placeholder="Ej. 3 L"
                                                   class="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs focus:outline-none focus:border-amber-500">
                                            <input type="number"
                                                   step="0.10"
                                                   min="0.10"
                                                   wire:model="nuevoPrecioPresentacion.{{ $prod->id }}"
                                                   placeholder="S/."
                                                   class="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs font-mono focus:outline-none focus:border-amber-500">
                                            <input type="number"
                                                   min="0"
                                                   wire:model="nuevoStockPresentacion.{{ $prod->id }}"
                                                   placeholder="Stock"
                                                   class="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs font-mono focus:outline-none focus:border-amber-500">
                                        </div>
                                        <button type="button"
                                                wire:click="agregarPresentacion({{ $prod->id }})"
                                                class="w-full py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-[11px] uppercase cursor-pointer">
                                            Guardar medida
                                        </button>
                                    </div>
                                @endif

                                @if ($productoEditandoId === $prod->id)
                                    <div class="mt-3 p-3 rounded-xl bg-slate-900 border border-indigo-500/40 space-y-2.5">
                                        <p class="text-[11px] font-bold text-indigo-300 uppercase">Editar producto</p>

                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Categoría</label>
                                            <select wire:model="editCategoria"
                                                    class="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs focus:outline-none focus:border-indigo-500">
                                                @foreach ($categorias as $cat)
                                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Nombre</label>
                                            <input type="text"
                                                   wire:model="editNombre"
                                                   class="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs focus:outline-none focus:border-indigo-500">
                                        </div>

                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Precio base (S/.)</label>
                                                <input type="number"
                                                       step="0.10"
                                                       min="0.10"
                                                       wire:model="editPrecio"
                                                       class="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs font-mono focus:outline-none focus:border-indigo-500">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-0.5">Stock</label>
                                                <input type="number"
                                                       min="0"
                                                       wire:model="editStock"
                                                       class="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-xs font-mono focus:outline-none focus:border-indigo-500">
                                            </div>
                                        </div>

                                        <div class="flex gap-2 pt-1">
                                            <button type="button"
                                                    wire:click="guardarEdicionProducto({{ $prod->id }})"
                                                    class="flex-1 py-1.5 rounded-lg bg-indigo-500 hover:bg-indigo-400 text-white font-black text-[11px] uppercase cursor-pointer">
                                                Guardar cambios
                                            </button>
                                            <button type="button"
                                                    wire:click="cancelarEditarProducto"
                                                    class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[11px] uppercase cursor-pointer">
                                                Cancelar
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-2 pt-3 border-t border-slate-800/80">
                                <div class="flex items-center gap-2">
                                    <input type="number"
                                           min="1"
                                           placeholder="Cant."
                                           wire:model="cantidadAgregar.{{ $prod->id }}"
                                           class="w-20 px-2.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-white text-xs font-mono focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    <button type="button"
                                            wire:click="agregarStockPersonalizado({{ $prod->id }})"
                                            class="flex-1 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs uppercase transition cursor-pointer">
                                        + Sumar
                                    </button>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            wire:click="sumarStock({{ $prod->id }}, 5)"
                                            class="flex-1 py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-400 font-bold text-xs uppercase transition cursor-pointer">
                                        +5 Stock
                                    </button>
                                    <button type="button"
                                            wire:click="abrirEditarProducto({{ $prod->id }})"
                                            class="py-2 px-3 rounded-xl bg-indigo-500/15 hover:bg-indigo-500/25 text-indigo-300 font-bold text-xs uppercase transition cursor-pointer">
                                        Editar
                                    </button>
                                    <button type="button"
                                            wire:click="eliminarProducto({{ $prod->id }})"
                                            class="py-2 px-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 font-bold text-xs uppercase transition cursor-pointer">
                                        Borrar
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>