<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Estudiante;
use App\Models\Insumo;
use App\Models\ProductoKiosco;
use App\Models\Consumo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PedidoEstudiante extends Component
{
    public $dni = '';
    public $seleccionados = [];
    public $saldoActual = null;
    public $nombreEstudiante = '';
    public $seccionVista = 'menu';
    public bool $kioscoAbierto = false;
    public string $categoriaKioscoActiva = 'Bebidas';
    public array $categoriasKiosco = ['Bebidas', 'Golosinas', 'Snacks', 'Galletas'];
    public array $presentacionSeleccionada = [];
    public string $modalidadEntrega = 'comedor';
    public string $ubicacionUnia = '';
    public ?float $latitudEntrega = null;
    public ?float $longitudEntrega = null;

    private float $uniaLat = -8.3565;
    private float $uniaLng = -74.5685;
    private float $radioMaxGrados = 0.008;

    private function sistemaAbierto(): bool
    {
        return (bool) cache('comedor_abierto', true);
    }

    public function seleccionarModalidadEntrega(string $modalidad): void
    {
        if (in_array($modalidad, ['comedor', 'delivery'], true)) {
            $this->modalidadEntrega = $modalidad;

            if ($modalidad === 'comedor') {
                $this->ubicacionUnia = '';
                $this->latitudEntrega = null;
                $this->longitudEntrega = null;
            }
        }
    }

    public function updatedModalidadEntrega($value): void
    {
        if ($value !== 'delivery') {
            $this->modalidadEntrega = 'comedor';
            $this->ubicacionUnia = '';
            $this->latitudEntrega = null;
            $this->longitudEntrega = null;
        }
    }

    public function establecerUbicacionMapa(float $lat, float $lng, string $etiqueta = ''): void
    {
        if (abs($lat - $this->uniaLat) > $this->radioMaxGrados || abs($lng - $this->uniaLng) > $this->radioMaxGrados) {
            session()->flash('error', '⚠️ Selecciona un punto dentro del campus de la UNIA.');
            return;
        }

        $this->latitudEntrega = round($lat, 7);
        $this->longitudEntrega = round($lng, 7);

        if (trim($this->ubicacionUnia) === '' && trim($etiqueta) !== '') {
            $this->ubicacionUnia = trim($etiqueta);
        }
    }

    private function validarUbicacionDentroDeUnia(string $descripcion): ?string
    {
        $limpia = trim(preg_replace('/\s+/', ' ', $descripcion));

        if ($limpia === '') {
            return 'Escribe una descripción de dónde estás dentro de la UNIA para el delivery.';
        }

        if (mb_strlen($limpia, 'UTF-8') < 4) {
            return 'Escribe una descripción un poco más clara de tu ubicación dentro de la UNIA.';
        }

        if (mb_strlen($limpia, 'UTF-8') > 200) {
            return 'La descripción de ubicación es muy larga (máximo 200 caracteres).';
        }

        $lower = mb_strtolower($limpia, 'UTF-8');
        $palabrasFuera = [
            'yarinacocha',
            'calleria',
            'manantay',
            'pucallpa centro',
            'av. centenario',
            'avenida centenario',
            'jr.',
            'jiron',
            'jirón',
            'calle ',
            'urbanizacion',
            'urbanización',
            'asentamiento humano',
            'a.h.',
            'aa.hh.',
            'km ',
            'kilometro',
            'kilómetro',
        ];

        foreach ($palabrasFuera as $fuera) {
            if (str_contains($lower, $fuera)) {
                return 'El delivery solo está disponible dentro de la UNIA, no fuera del campus.';
            }
        }

        return null;
    }

    private function buscarArchivoImagenKiosco(string $baseSinExtension): ?string
    {
        $extensiones = ['jpg', 'jpeg', 'png', 'webp'];

        foreach ($extensiones as $ext) {
            $rutaRelativa = "images/kiosco/{$baseSinExtension}.{$ext}";
            if (file_exists(public_path($rutaRelativa))) {
                return asset($rutaRelativa);
            }
        }

        return null;
    }

    public function obtenerImagenProductoKiosco(string $nombreProducto, string $categoria): string
    {
        $limpio = Str::of($nombreProducto)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]/', '')
            ->toString();

        $imagenProducto = $this->buscarArchivoImagenKiosco($limpio);
        if ($imagenProducto) {
            return $imagenProducto;
        }

        $catSlug = Str::of($categoria)->ascii()->lower()->toString();
        $imagenCategoria = $this->buscarArchivoImagenKiosco($catSlug);
        if ($imagenCategoria) {
            return $imagenCategoria;
        }

        return '';
    }

    private function turnoPermitidoParaPedir(?string $horaActual = null): ?string
    {
        if (!$this->sistemaAbierto()) {
            return null;
        }

        $hora = $horaActual ?? Carbon::now('America/Lima')->format('H:i');

        if ($hora >= '06:00' && $hora <= '09:40') {
            return 'Desayuno';
        }

        if ($hora >= '11:00' && $hora <= '15:40') {
            return 'Almuerzo';
        }

        return null;
    }

    private function turnoPorHora(?string $horaActual = null): ?string
    {
        $hora = $horaActual ?? Carbon::now('America/Lima')->format('H:i');

        if ($hora >= '06:00' && $hora < '10:00') {
            return 'Desayuno';
        }

        if ($hora >= '11:00' && $hora <= '16:00') {
            return 'Almuerzo';
        }

        return null;
    }

    private function turnoVisible(?string $horaActual = null): ?string
    {
        $turnoHora = $this->turnoPorHora($horaActual);

        if (!$turnoHora) {
            return null;
        }

        $hayPublicado = Insumo::where('cantidad', '>', 0)
            ->where('turno', $turnoHora)
            ->exists();

        return $hayPublicado ? $turnoHora : null;
    }

    private function esAcompanamientoGratisMenu(string $turno, bool $esExtra, float $precio, string $categoria, string $nombre): bool
    {
        if ($turno !== 'Almuerzo' || $esExtra || $precio > 0) {
            return false;
        }

        $catUpper = mb_strtoupper(trim($categoria), 'UTF-8');
        $nombreLower = mb_strtolower($nombre, 'UTF-8');

        if (in_array($catUpper, ['BEBIDAS', 'BEBIDA', 'POSTRES', 'POSTRE'], true)) {
            return true;
        }

        return str_contains($nombreLower, 'camu')
            || str_contains($nombreLower, 'chicha')
            || str_contains($nombreLower, 'maracuya')
            || str_contains($nombreLower, 'jugo')
            || str_contains($nombreLower, 'refresco')
            || str_contains($nombreLower, 'kinua')
            || str_contains($nombreLower, 'quinua')
            || str_contains($nombreLower, 'te')
            || str_contains($nombreLower, 'huancaina')
            || str_contains($nombreLower, 'postre')
            || str_contains($nombreLower, 'gelatina')
            || str_contains($nombreLower, 'mazamorra')
            || str_contains($nombreLower, 'fruta');
    }

    private function esPlatoPrincipalMenu(string $turno, bool $esExtra, float $precio, string $categoria, string $nombre): bool
    {
        if ($turno !== 'Almuerzo' || $esExtra) {
            return false;
        }

        return !$this->esAcompanamientoGratisMenu($turno, $esExtra, $precio, $categoria, $nombre);
    }

    private function tieneMenuPrincipalSeleccionado(): bool
    {
        foreach ($this->seleccionados as $sel) {
            if (($sel['origen'] ?? 'comedor') !== 'comedor') {
                continue;
            }

            if (!empty($sel['es_plato_menu'])) {
                return true;
            }
        }

        return false;
    }

    public function abrirKiosco()
    {
        if (!$this->sistemaAbierto()) {
            $this->kioscoAbierto = false;
            session()->flash('error', '🔒 El comedor se encuentra cerrado. No se pueden realizar pedidos de comedor ni de kiosco.');
            return;
        }

        $this->kioscoAbierto = true;
        $this->seccionVista = 'kiosco';
    }

    public function cambiarSeccionVista(string $seccion)
    {
        if (!$this->sistemaAbierto()) {
            $this->kioscoAbierto = false;
            session()->flash('error', '🔒 El comedor se encuentra cerrado. No se pueden realizar pedidos de comedor ni de kiosco.');
            return;
        }

        if (in_array($seccion, ['menu', 'extras', 'kiosco'], true)) {
            $this->seccionVista = $seccion;
            if ($seccion === 'kiosco') {
                $this->kioscoAbierto = true;
            }
        }
    }

    public function seleccionarCategoriaKiosco(string $categoria)
    {
        if (!$this->sistemaAbierto()) {
            $this->kioscoAbierto = false;
            session()->flash('error', '🔒 El comedor se encuentra cerrado. No se pueden realizar pedidos de comedor ni de kiosco.');
            return;
        }

        if (in_array($categoria, $this->categoriasKiosco, true)) {
            $this->categoriaKioscoActiva = $categoria;
            $this->kioscoAbierto = true;
            $this->seccionVista = 'kiosco';
        }
    }

    public function seleccionarPresentacionKiosco(int $productoId, int $indice): void
    {
        $this->presentacionSeleccionada[$productoId] = $indice;
    }

    public function agregarItem($insumoId)
    {
        if (!$this->sistemaAbierto()) {
            session()->flash('error', '🔒 El comedor se encuentra cerrado. No se pueden realizar pedidos de comedor ni de kiosco.');
            return;
        }

        if (!$this->turnoPermitidoParaPedir()) {
            session()->flash('error', '⏰ El tiempo para realizar pedidos de este turno ya cerró (desayuno hasta las 09:40 AM y almuerzo hasta las 03:40 PM).');
            return;
        }

        if (empty(trim($this->dni))) {
            session()->flash('error', 'Por favor, ingresa tu DNI primero.');
            return;
        }

        $estudiante = Estudiante::where('dni', trim($this->dni))->first();
        if (!$estudiante) {
            session()->flash('error', 'El DNI ingresado no está registrado.');
            return;
        }

        if (!$estudiante->activo) {
            session()->flash('error', '⚠️ Tu cuenta se encuentra inactiva. Acércate a la administración del comedor.');
            return;
        }

        $item = Insumo::find($insumoId);
        $turnoActual = $this->turnoVisible();

        if (!$item || $item->cantidad <= 0 || !$turnoActual || $item->turno !== $turnoActual) {
            session()->flash('error', 'No hay stock disponible o el ítem no pertenece al turno actual.');
            return;
        }

        $esExtraItem = (bool) ($item->es_extra ?? false);
        $precioReal = (float) ($item->precio ?? 0);
        $categoriaItem = $item->categoria ?? $item->unidad ?? 'General';

        if ($esExtraItem && $precioReal <= 0) {
            session()->flash('error', 'Este ítem extra no tiene un precio válido configurado.');
            return;
        }

        $esAcompanamientoGratis = $this->esAcompanamientoGratisMenu(
            (string) $item->turno,
            $esExtraItem,
            $precioReal,
            (string) $categoriaItem,
            (string) $item->nombre
        );

        if ($esAcompanamientoGratis && !$this->tieneMenuPrincipalSeleccionado()) {
            session()->flash('error', '🔒 Primero debes seleccionar tu Menú (Plato de Fondo) para poder elegir tu bebida o postre incluido.');
            return;
        }

        $vecesEnCarrito = collect($this->seleccionados)
            ->filter(fn ($sel) => ($sel['origen'] ?? 'comedor') === 'comedor' && (int) ($sel['id'] ?? 0) === (int) $item->id)
            ->count();

        if (($vecesEnCarrito + 1) > $item->cantidad) {
            session()->flash('error', 'Ya alcanzaste el stock disponible de ' . $item->nombre . '.');
            return;
        }

        $esPlatoMenu = $this->esPlatoPrincipalMenu(
            (string) $item->turno,
            $esExtraItem,
            $precioReal,
            (string) $categoriaItem,
            (string) $item->nombre
        );

        $this->seleccionados[] = [
            'origen'                 => 'comedor',
            'id'                     => $item->id,
            'nombre'                 => $item->nombre,
            'categoria'              => $item->categoria ?? 'General',
            'unidad'                 => $item->unidad ?? 'General',
            'es_extra'               => $esExtraItem,
            'es_plato_menu'          => $esPlatoMenu,
            'es_acompanamiento_menu' => $esAcompanamientoGratis,
            'precio'                 => $precioReal,
        ];

        session()->flash('mensaje', '¡' . $item->nombre . ' agregado a tu selección!');
    }

    public function agregarProductoKiosco($productoId)
    {
        if (!$this->sistemaAbierto()) {
            $this->kioscoAbierto = false;
            session()->flash('error', '🔒 El comedor se encuentra cerrado. No se pueden realizar pedidos de comedor ni de kiosco.');
            return;
        }

        if (empty(trim($this->dni))) {
            session()->flash('error', 'Por favor, ingresa tu DNI primero.');
            return;
        }

        $estudiante = Estudiante::where('dni', trim($this->dni))->first();
        if (!$estudiante) {
            session()->flash('error', 'El DNI ingresado no está registrado.');
            return;
        }

        if (!$estudiante->activo) {
            session()->flash('error', '⚠️ Tu cuenta se encuentra inactiva. Acércate a la administración del comedor.');
            return;
        }

        $producto = ProductoKiosco::where('activo', true)->find($productoId);
        if (!$producto) {
            session()->flash('error', 'Este producto del Kiosco no está disponible.');
            return;
        }

        $presentaciones = is_array($producto->presentaciones) ? $producto->presentaciones : [];
        $idxElegido = $this->presentacionSeleccionada[$producto->id] ?? null;
        $opcion = (!is_null($idxElegido) && isset($presentaciones[$idxElegido])) ? $presentaciones[$idxElegido] : null;

        if ($opcion) {
            $stockDisp = (int) ($opcion['stock'] ?? 0);
            $precioReal = (float) ($opcion['precio'] ?? 0);
            $nombreMostrado = $producto->nombre . ' (' . $opcion['medida'] . ')';
            $claveCarrito = $producto->id . '_p_' . $idxElegido;
        } else {
            $stockDisp = (int) $producto->stock;
            $precioReal = (float) ($producto->precio ?? 0);
            $nombreMostrado = $producto->nombre;
            $claveCarrito = $producto->id . '_base';
        }

        if ($stockDisp <= 0) {
            session()->flash('error', 'No hay stock disponible para ' . $nombreMostrado . '.');
            return;
        }

        if ($precioReal <= 0) {
            session()->flash('error', 'Este producto del Kiosco no tiene un precio válido configurado.');
            return;
        }

        $vecesEnCarrito = collect($this->seleccionados)
            ->filter(fn ($sel) => ($sel['origen'] ?? 'comedor') === 'kiosco' && (string) ($sel['clave_stock'] ?? ($sel['id'] . '_base')) === $claveCarrito)
            ->count();

        if (($vecesEnCarrito + 1) > $stockDisp) {
            session()->flash('error', 'Ya alcanzaste el stock disponible de ' . $nombreMostrado . '.');
            return;
        }

        $this->seleccionados[] = [
            'origen'           => 'kiosco',
            'id'               => $producto->id,
            'presentacion_idx' => $opcion ? (int) $idxElegido : null,
            'clave_stock'      => $claveCarrito,
            'nombre'           => $nombreMostrado,
            'categoria'        => 'KIOSCO - ' . strtoupper($producto->categoria),
            'unidad'           => $producto->categoria,
            'es_extra'         => false,
            'precio'           => $precioReal,
        ];

        session()->flash('mensaje', '¡' . $nombreMostrado . ' (Kiosco) agregado a tu selección!');
    }

    public function quitarItem($index)
    {
        $itemQuitado = $this->seleccionados[$index] ?? null;
        unset($this->seleccionados[$index]);
        $this->seleccionados = array_values($this->seleccionados);

        if (!empty($itemQuitado['es_plato_menu']) && !$this->tieneMenuPrincipalSeleccionado()) {
            $antes = count($this->seleccionados);
            $this->seleccionados = array_values(array_filter(
                $this->seleccionados,
                fn ($sel) => empty($sel['es_acompanamiento_menu'])
            ));

            if (count($this->seleccionados) < $antes) {
                session()->flash('error', 'ℹ️ Se retiraron la bebida y/o el postre incluidos porque quitaste tu Menú.');
            }
        }
    }

    private function construirDesglosePedido($insumosDb, $kioscoDb, array $cantidadesComedor, array $itemsKioscoSel): array
    {
        $totalCalculado = 0;
        $nombresItems = [];
        $tienePlatoMenuDb = false;
        $tieneAcompanamientoGratisDb = false;
        $demandaPresentacion = [];
        $demandaBase = [];

        foreach ($cantidadesComedor as $insumoId => $cantSolicitada) {
            $insumo = $insumosDb->get($insumoId);

            if (!$insumo) {
                return ['error' => 'Uno de los ítems del comedor seleccionados ya no existe.'];
            }

            if ($insumo->cantidad < $cantSolicitada) {
                return ['error' => 'No hay suficiente stock para "' . $insumo->nombre . '" (disponibles: ' . $insumo->cantidad . ').'];
            }

            $esExtraItem = (bool) ($insumo->es_extra ?? false);
            $precioUnitario = (float) ($insumo->precio ?? 0);
            $categoriaDb = (string) ($insumo->categoria ?? $insumo->unidad ?? 'General');

            if ($esExtraItem && $precioUnitario <= 0) {
                return ['error' => 'El extra "' . $insumo->nombre . '" no tiene precio asignado y no puede procesarse sin cobro.'];
            }

            if ($this->esAcompanamientoGratisMenu((string) $insumo->turno, $esExtraItem, $precioUnitario, $categoriaDb, (string) $insumo->nombre)) {
                $tieneAcompanamientoGratisDb = true;
            }

            if ($this->esPlatoPrincipalMenu((string) $insumo->turno, $esExtraItem, $precioUnitario, $categoriaDb, (string) $insumo->nombre)) {
                $tienePlatoMenuDb = true;
            }

            $totalCalculado += ($precioUnitario * $cantSolicitada);

            for ($i = 0; $i < $cantSolicitada; $i++) {
                $nombresItems[] = $esExtraItem ? ($insumo->nombre . ' (EXTRA)') : $insumo->nombre;
            }
        }

        if ($tieneAcompanamientoGratisDb && !$tienePlatoMenuDb) {
            return ['error' => '🔒 No puedes enviar bebidas o postres incluidos sin haber seleccionado tu Menú principal.'];
        }

        foreach ($itemsKioscoSel as $selK) {
            $pid = (int) $selK['id'];
            $pIdx = $selK['presentacion_idx'] ?? null;

            if (!is_null($pIdx)) {
                $demandaPresentacion[$pid][(int) $pIdx] = ($demandaPresentacion[$pid][(int) $pIdx] ?? 0) + 1;
            } else {
                $demandaBase[$pid] = ($demandaBase[$pid] ?? 0) + 1;
            }
        }

        foreach ($demandaPresentacion as $pid => $porIndice) {
            $producto = $kioscoDb->get($pid);
            if (!$producto) {
                return ['error' => 'Uno de los productos del Kiosco seleccionados ya no está disponible.'];
            }

            $presArr = is_array($producto->presentaciones) ? $producto->presentaciones : [];
            foreach ($porIndice as $idx => $cantPedida) {
                if (!isset($presArr[$idx])) {
                    return ['error' => 'La presentación seleccionada de "' . $producto->nombre . '" ya no existe.'];
                }

                $stkPres = (int) ($presArr[$idx]['stock'] ?? 0);
                if ($stkPres < $cantPedida) {
                    $medidaTxt = $presArr[$idx]['medida'] ?? 'presentación';
                    return ['error' => 'No hay suficiente stock para "' . $producto->nombre . ' (' . $medidaTxt . ')" (disponibles: ' . $stkPres . ').'];
                }
            }
        }

        foreach ($demandaBase as $pid => $cantPedida) {
            $producto = $kioscoDb->get($pid);
            if (!$producto) {
                return ['error' => 'Uno de los productos del Kiosco seleccionados ya no está disponible.'];
            }

            if ((int) $producto->stock < $cantPedida) {
                return ['error' => 'No hay suficiente stock en Kiosco para "' . $producto->nombre . '" (disponibles: ' . $producto->stock . ').'];
            }
        }

        foreach ($itemsKioscoSel as $selK) {
            $producto = $kioscoDb->get((int) $selK['id']);
            $precioUnitario = (float) ($selK['precio'] ?? ($producto->precio ?? 0));
            if ($precioUnitario <= 0) {
                return ['error' => 'El producto "' . $producto->nombre . '" no tiene un precio válido.'];
            }

            $totalCalculado += $precioUnitario;
            $etiquetaNombre = (string) ($selK['nombre'] ?? $producto->nombre);
            $nombresItems[] = $etiquetaNombre . ' (KIOSCO - ' . $producto->categoria . ')';
        }

        return [
            'error'               => null,
            'total'               => $totalCalculado,
            'nombres'             => $nombresItems,
            'demandaPresentacion' => $demandaPresentacion,
            'demandaBase'         => $demandaBase,
        ];
    }

    public function enviarPedidoFinal()
    {
        if (!$this->sistemaAbierto()) {
            $this->kioscoAbierto = false;
            session()->flash('error', '🔒 El comedor se encuentra cerrado. No se pueden enviar pedidos de comedor ni de kiosco.');
            return;
        }

        if (empty(trim($this->dni))) {
            session()->flash('error', 'Ingresa tu DNI para enviar el pedido.');
            return;
        }

        if (empty($this->seleccionados)) {
            session()->flash('error', 'Debes seleccionar al menos un plato, bebida o producto.');
            return;
        }

        $modalidad = in_array($this->modalidadEntrega, ['comedor', 'delivery'], true)
            ? $this->modalidadEntrega
            : 'comedor';

        $ubicacionLimpia = null;
        if ($modalidad === 'delivery') {
            $errorUbicacion = $this->validarUbicacionDentroDeUnia($this->ubicacionUnia);
            if ($errorUbicacion !== null) {
                session()->flash('error', '⚠️ ' . $errorUbicacion);
                return;
            }
            if ($this->latitudEntrega === null || $this->longitudEntrega === null) {
                session()->flash('error', '⚠️ Presiona en el mapa o usa "Mi ubicación" para marcar tu punto dentro de la UNIA.');
                return;
            }
            $ubicacionLimpia = trim(preg_replace('/\s+/', ' ', $this->ubicacionUnia));
        }

        $tieneComedor = collect($this->seleccionados)->contains(fn ($sel) => ($sel['origen'] ?? 'comedor') === 'comedor');
        if ($tieneComedor && !$this->turnoPermitidoParaPedir()) {
            session()->flash('error', '⏰ Ya pasó la hora límite para enviar pedidos del comedor (hasta las 09:40 AM para desayuno y 03:40 PM para almuerzo).');
            return;
        }

        $resultadoError = null;
        $totalCobrado = 0;

        DB::transaction(function () use (&$resultadoError, &$totalCobrado, $modalidad, $ubicacionLimpia) {
            $estudiante = Estudiante::where('dni', trim($this->dni))->lockForUpdate()->first();
            if (!$estudiante) {
                $resultadoError = 'Estudiante no encontrado.';
                return;
            }

            if (!$estudiante->activo) {
                $resultadoError = '⚠️ Tu cuenta se encuentra inactiva. Acércate a la administración del comedor.';
                return;
            }

            $cantidadesComedor = [];
            $itemsKioscoSel = [];
            $idsKiosco = [];

            foreach ($this->seleccionados as $sel) {
                if (empty($sel['id'])) {
                    continue;
                }

                $origen = $sel['origen'] ?? 'comedor';
                if ($origen === 'kiosco') {
                    $pid = (int) $sel['id'];
                    $idsKiosco[$pid] = true;
                    $itemsKioscoSel[] = $sel;
                } else {
                    $cantidadesComedor[(int) $sel['id']] = ($cantidadesComedor[(int) $sel['id']] ?? 0) + 1;
                }
            }

            if (empty($cantidadesComedor) && empty($itemsKioscoSel)) {
                $resultadoError = 'No se encontraron ítems válidos en tu pedido.';
                return;
            }

            $insumosDb = !empty($cantidadesComedor)
                ? Insumo::whereIn('id', array_keys($cantidadesComedor))->lockForUpdate()->get()->keyBy('id')
                : collect();

            $kioscoDb = !empty($idsKiosco)
                ? ProductoKiosco::where('activo', true)->whereIn('id', array_keys($idsKiosco))->lockForUpdate()->get()->keyBy('id')
                : collect();

            $desglose = $this->construirDesglosePedido($insumosDb, $kioscoDb, $cantidadesComedor, $itemsKioscoSel);
            if (!empty($desglose['error'])) {
                $resultadoError = $desglose['error'];
                return;
            }

            $totalCalculado = (float) $desglose['total'];

            if ((float) $estudiante->saldo < $totalCalculado) {
                $resultadoError = 'Saldo insuficiente. Tu saldo actual es S/. ' . number_format($estudiante->saldo, 2) . ' y el total de tu pedido es S/. ' . number_format($totalCalculado, 2);
                return;
            }

            $estudiante->saldo = (float) $estudiante->saldo - $totalCalculado;
            $estudiante->save();

            foreach ($cantidadesComedor as $insumoId => $cantSolicitada) {
                $insumo = $insumosDb->get($insumoId);
                $insumo->decrement('cantidad', $cantSolicitada);
            }

            foreach ($desglose['demandaPresentacion'] as $pid => $porIndice) {
                $producto = $kioscoDb->get($pid);
                $presArr = is_array($producto->presentaciones) ? $producto->presentaciones : [];
                foreach ($porIndice as $idx => $cantPedida) {
                    $presArr[$idx]['stock'] = max(0, (int) ($presArr[$idx]['stock'] ?? 0) - $cantPedida);
                }
                $producto->update(['presentaciones' => array_values($presArr)]);
            }

            foreach ($desglose['demandaBase'] as $pid => $cantPedida) {
                $producto = $kioscoDb->get($pid);
                $producto->decrement('stock', $cantPedida);
            }

            $textoPedido = implode(' + ', $desglose['nombres']);
            $payloadConsumo = [
                'estudiante_id' => $estudiante->id,
                'pedido'        => $textoPedido,
                'precio'        => $totalCalculado,
                'fecha_consumo' => now(),
            ];

            if (Schema::hasColumn('consumos', 'modalidad_entrega')) {
                $payloadConsumo['modalidad_entrega'] = $modalidad;
            }

            if (Schema::hasColumn('consumos', 'ubicacion_unia')) {
                $payloadConsumo['ubicacion_unia'] = $modalidad === 'delivery' ? $ubicacionLimpia : null;
            }

            if (Schema::hasColumn('consumos', 'latitud')) {
                $payloadConsumo['latitud'] = $modalidad === 'delivery' ? $this->latitudEntrega : null;
            }

            if (Schema::hasColumn('consumos', 'longitud')) {
                $payloadConsumo['longitud'] = $modalidad === 'delivery' ? $this->longitudEntrega : null;
            }

            Consumo::create($payloadConsumo);

            $totalCobrado = $totalCalculado;
            $this->saldoActual = $estudiante->saldo;
        });

        if ($resultadoError) {
            session()->flash('error', $resultadoError);
            return;
        }

        $resumenModalidad = $modalidad === 'delivery'
            ? 'Delivery en UNIA (' . $ubicacionLimpia . ')'
            : 'Comer en el Comedor';

        $this->dispatch('reproducir-voz');
        $this->reset(['seleccionados', 'dni', 'saldoActual', 'nombreEstudiante', 'kioscoAbierto', 'presentacionSeleccionada', 'ubicacionUnia', 'latitudEntrega', 'longitudEntrega']);
        $this->modalidadEntrega = 'comedor';
        $this->seccionVista = 'menu';
        session()->flash('exito', '¡Tu pedido (' . $resumenModalidad . ') fue enviado con éxito! Se descontó S/. ' . number_format($totalCobrado, 2) . ' de tu saldo.');
    }

    public function updatedDni($value)
    {
        $dniLimpio = trim($value);

        if (strlen($dniLimpio) === 8) {
            $estudiante = Estudiante::where('dni', $dniLimpio)->first();

            if ($estudiante) {
                $this->saldoActual = $estudiante->saldo;
                $this->nombreEstudiante = $estudiante->nombres . ' ' . $estudiante->apellidos;
            } else {
                $this->saldoActual = null;
                $this->nombreEstudiante = 'Estudiante no encontrado';
            }
        } else {
            $this->saldoActual = null;
            $this->nombreEstudiante = '';
        }
    }

    public function render()
    {
        $comedorAbierto = $this->sistemaAbierto();

        if (!$comedorAbierto) {
            $this->kioscoAbierto = false;
            $this->seccionVista = 'menu';
        }

        $turnoVisible = $comedorAbierto ? $this->turnoVisible() : null;
        $puedePedir = $comedorAbierto && ($this->turnoPermitidoParaPedir() !== null);
        $insumos = collect();

        if ($comedorAbierto && $turnoVisible) {
            if ($turnoVisible !== 'Almuerzo' && $this->seccionVista === 'extras') {
                $this->seccionVista = 'menu';
            }

            $query = Insumo::where('cantidad', '>', 0)
                ->where('turno', $turnoVisible);

            if ($turnoVisible === 'Almuerzo') {
                $query->where('es_extra', $this->seccionVista === 'extras');
            } else {
                $query->where(function ($q) {
                    $q->where('es_extra', false)->orWhereNull('es_extra');
                });
            }

            $insumos = $query->get();
        }

        $productosKiosco = ($comedorAbierto && $this->kioscoAbierto)
            ? ProductoKiosco::where('activo', true)
                ->where('categoria', $this->categoriaKioscoActiva)
                ->orderBy('nombre')
                ->get()
                ->map(function ($prod) {
                    $prod->imagen_url = $this->obtenerImagenProductoKiosco($prod->nombre, $prod->categoria);
                    return $prod;
                })
            : collect();

        $imagenesCategoriasKiosco = [];
        foreach ($this->categoriasKiosco as $catKiosco) {
            $catSlug = Str::of($catKiosco)->ascii()->lower()->toString();
            $imagenesCategoriasKiosco[$catKiosco] = $this->buscarArchivoImagenKiosco($catSlug);
        }

        return view('livewire.pedido-estudiante', [
            'insumos'                  => $insumos,
            'productosKiosco'          => $productosKiosco,
            'imagenesCategoriasKiosco' => $imagenesCategoriasKiosco,
            'turnoVisible'             => $turnoVisible,
            'puedePedir'               => $puedePedir,
            'tieneMenuSeleccionado'    => $this->tieneMenuPrincipalSeleccionado(),
            'comedorAbierto'           => $comedorAbierto,
        ]);
    }
}