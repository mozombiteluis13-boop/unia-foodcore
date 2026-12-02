<?php

namespace App\Livewire;

use App\Models\ProductoKiosco;
use Illuminate\Support\Str;
use Livewire\Component;

class GestionKiosco extends Component
{
    public string $categoriaActiva = 'Bebidas';

    public string $categoria = 'Bebidas';
    public string $nombre = '';
    public string $precio = '';
    public int $stock = 10;

    public array $cantidadAgregar = [];

    public ?int $productoEditandoPresentacion = null;
    public array $nuevaMedida = [];
    public array $nuevoPrecioPresentacion = [];
    public array $nuevoStockPresentacion = [];

    public ?int $medidaSeleccionadaProdId = null;
    public ?int $medidaSeleccionadaIndice = null;

    public ?int $editandoMedidaProdId = null;
    public ?int $editandoMedidaIndice = null;
    public string $medidaEditTexto = '';
    public string $medidaEditPrecio = '';
    public int $medidaEditStock = 0;

    public ?int $productoEditandoId = null;
    public string $editCategoria = 'Bebidas';
    public string $editNombre = '';
    public string $editPrecio = '';
    public int $editStock = 0;

    public array $categorias = ['Bebidas', 'Golosinas', 'Snacks', 'Galletas'];

    private array $extensionesImagen = ['jpg', 'jpeg', 'png', 'webp'];

    protected function rules(): array
    {
        return [
            'categoria' => ['required', 'in:Bebidas,Golosinas,Snacks,Galletas'],
            'nombre'    => ['required', 'string', 'max:255'],
            'precio'    => ['required', 'numeric', 'min:0.10'],
            'stock'     => ['required', 'integer', 'min:0'],
        ];
    }

    private function limpiarSeleccionMedida(): void
    {
        $this->medidaSeleccionadaProdId = null;
        $this->medidaSeleccionadaIndice = null;
    }

    private function cerrarFormulariosEdicion(): void
    {
        $this->productoEditandoId = null;
        $this->editNombre = '';
        $this->editPrecio = '';
        $this->editStock = 0;

        $this->productoEditandoPresentacion = null;

        $this->editandoMedidaProdId = null;
        $this->editandoMedidaIndice = null;
        $this->medidaEditTexto = '';
        $this->medidaEditPrecio = '';
        $this->medidaEditStock = 0;
    }

    private function validarPresentacion(string $medida, float $precio, int $stock): ?string
    {
        if ($medida === '') {
            return 'Escribe una medida (ej. 500 ml, 1 L o 3 L).';
        }

        if ($precio < 0.10) {
            return 'Ingresa un precio válido mayor o igual a S/. 0.10 para la medida.';
        }

        if ($stock < 0) {
            return 'El stock de la medida no puede ser menor a 0.';
        }

        return null;
    }

    public function seleccionarMedida(int $productoId, int $indice): void
    {
        $producto = ProductoKiosco::find($productoId);
        if (!$producto || !is_array($producto->presentaciones) || !array_key_exists($indice, $producto->presentaciones)) {
            return;
        }

        if ($this->medidaSeleccionadaProdId === $productoId && $this->medidaSeleccionadaIndice === $indice) {
            $this->limpiarSeleccionMedida();
            return;
        }

        $this->cerrarFormulariosEdicion();
        $this->medidaSeleccionadaProdId = $productoId;
        $this->medidaSeleccionadaIndice = $indice;
    }

    public function seleccionarCategoria(string $cat): void
    {
        if (in_array($cat, $this->categorias, true)) {
            $this->categoriaActiva = $cat;
            $this->categoria = $cat;
            $this->limpiarSeleccionMedida();
            $this->cerrarFormulariosEdicion();
        }
    }

    public function guardarProducto(): void
    {
        $datos = $this->validate();

        ProductoKiosco::create([
            'categoria'      => $datos['categoria'],
            'nombre'         => trim($datos['nombre']),
            'precio'         => round((float) $datos['precio'], 2),
            'presentaciones' => [],
            'stock'          => (int) $datos['stock'],
            'activo'         => true,
        ]);

        $this->categoriaActiva = $datos['categoria'];
        $this->reset(['nombre', 'precio']);
        $this->stock = 10;
        $this->categoria = $this->categoriaActiva;
        $this->limpiarSeleccionMedida();
        $this->cerrarFormulariosEdicion();

        session()->flash('kiosco_ok', 'Producto agregado al Kiosco correctamente.');
    }

    public function abrirEditarProducto(int $id): void
    {
        if ($this->medidaSeleccionadaProdId === $id && !is_null($this->medidaSeleccionadaIndice)) {
            $this->iniciarEditarMedida($id, $this->medidaSeleccionadaIndice);
            return;
        }

        $producto = ProductoKiosco::find($id);
        if (!$producto) {
            return;
        }

        if ($this->productoEditandoId === $id) {
            $this->cancelarEditarProducto();
            return;
        }

        $this->cerrarFormulariosEdicion();

        $this->productoEditandoId = $producto->id;
        $this->editCategoria = (string) $producto->categoria;
        $this->editNombre = (string) $producto->nombre;
        $this->editPrecio = number_format((float) $producto->precio, 2, '.', '');
        $this->editStock = (int) $producto->stock;
    }

    public function cancelarEditarProducto(): void
    {
        $this->productoEditandoId = null;
        $this->editNombre = '';
        $this->editPrecio = '';
        $this->editStock = 0;
    }

    public function guardarEdicionProducto(int $id): void
    {
        $datos = $this->validate([
            'editCategoria' => ['required', 'in:Bebidas,Golosinas,Snacks,Galletas'],
            'editNombre'    => ['required', 'string', 'max:255'],
            'editPrecio'    => ['required', 'numeric', 'min:0.10'],
            'editStock'     => ['required', 'integer', 'min:0'],
        ]);

        $producto = ProductoKiosco::find($id);
        if (!$producto) {
            return;
        }

        $producto->update([
            'categoria' => $datos['editCategoria'],
            'nombre'    => trim($datos['editNombre']),
            'precio'    => round((float) $datos['editPrecio'], 2),
            'stock'     => (int) $datos['editStock'],
        ]);

        $this->categoriaActiva = $datos['editCategoria'];
        $this->categoria = $datos['editCategoria'];
        $this->cancelarEditarProducto();

        session()->flash('kiosco_ok', "Producto actualizado: {$producto->nombre}.");
    }

    public function alternarFormularioPresentacion(int $id): void
    {
        $estabaAbierto = ($this->productoEditandoPresentacion === $id);
        $this->cerrarFormulariosEdicion();

        if (!$estabaAbierto) {
            $this->productoEditandoPresentacion = $id;
            if (!array_key_exists($id, $this->nuevoStockPresentacion)) {
                $this->nuevoStockPresentacion[$id] = 10;
            }
        }
    }

    public function agregarPresentacion(int $id): void
    {
        $medida = trim((string) ($this->nuevaMedida[$id] ?? ''));
        $precioOp = (float) ($this->nuevoPrecioPresentacion[$id] ?? 0);
        $stockOp = (int) ($this->nuevoStockPresentacion[$id] ?? 0);

        $error = $this->validarPresentacion($medida, $precioOp, $stockOp);
        if ($error !== null) {
            session()->flash('kiosco_ok', $error);
            return;
        }

        $producto = ProductoKiosco::find($id);
        if (!$producto) {
            return;
        }

        $lista = is_array($producto->presentaciones) ? array_values($producto->presentaciones) : [];
        $lista[] = [
            'medida' => $medida,
            'precio' => round($precioOp, 2),
            'stock'  => $stockOp,
        ];

        $producto->update(['presentaciones' => $lista]);

        $this->nuevaMedida[$id] = '';
        $this->nuevoPrecioPresentacion[$id] = '';
        $this->nuevoStockPresentacion[$id] = 10;
        $this->productoEditandoPresentacion = null;

        session()->flash('kiosco_ok', "Presentación {$medida} (Stock: {$stockOp}) agregada a {$producto->nombre}.");
    }

    public function iniciarEditarMedida(int $id, int $indice): void
    {
        $producto = ProductoKiosco::find($id);
        if (!$producto || !is_array($producto->presentaciones) || !isset($producto->presentaciones[$indice])) {
            return;
        }

        $this->cerrarFormulariosEdicion();

        $pres = $producto->presentaciones[$indice];
        $this->editandoMedidaProdId = $id;
        $this->editandoMedidaIndice = $indice;
        $this->medidaEditTexto = (string) ($pres['medida'] ?? '');
        $this->medidaEditPrecio = number_format((float) ($pres['precio'] ?? 0), 2, '.', '');
        $this->medidaEditStock = (int) ($pres['stock'] ?? 0);
    }

    public function cancelarEditarMedida(): void
    {
        $this->editandoMedidaProdId = null;
        $this->editandoMedidaIndice = null;
        $this->medidaEditTexto = '';
        $this->medidaEditPrecio = '';
        $this->medidaEditStock = 0;
    }

    public function guardarEdicionMedida(): void
    {
        if (is_null($this->editandoMedidaProdId) || is_null($this->editandoMedidaIndice)) {
            return;
        }

        $medida = trim($this->medidaEditTexto);
        $precio = (float) $this->medidaEditPrecio;
        $stock = (int) $this->medidaEditStock;

        $error = $this->validarPresentacion($medida, $precio, $stock);
        if ($error !== null) {
            session()->flash('kiosco_ok', $error);
            return;
        }

        $producto = ProductoKiosco::find($this->editandoMedidaProdId);
        if (!$producto || !is_array($producto->presentaciones) || !isset($producto->presentaciones[$this->editandoMedidaIndice])) {
            return;
        }

        $lista = array_values($producto->presentaciones);
        $lista[$this->editandoMedidaIndice] = [
            'medida' => $medida,
            'precio' => round($precio, 2),
            'stock'  => $stock,
        ];

        $producto->update(['presentaciones' => $lista]);
        $nombreProd = $producto->nombre;

        $this->cancelarEditarMedida();
        $this->limpiarSeleccionMedida();
        session()->flash('kiosco_ok', "Medida {$medida} actualizada en {$nombreProd}.");
    }

    public function quitarPresentacion(int $id, int $indice): void
    {
        $producto = ProductoKiosco::find($id);
        if (!$producto || !is_array($producto->presentaciones)) {
            return;
        }

        $lista = $producto->presentaciones;
        if (!array_key_exists($indice, $lista)) {
            return;
        }

        $medidaBorrada = (string) ($lista[$indice]['medida'] ?? '');
        unset($lista[$indice]);
        $producto->update(['presentaciones' => array_values($lista)]);

        if ($this->editandoMedidaProdId === $id && $this->editandoMedidaIndice === $indice) {
            $this->cancelarEditarMedida();
        }

        if ($this->medidaSeleccionadaProdId === $id && $this->medidaSeleccionadaIndice === $indice) {
            $this->limpiarSeleccionMedida();
        }

        session()->flash('kiosco_ok', "Presentación {$medidaBorrada} eliminada de {$producto->nombre}.");
    }

    public function sumarStock(int $id, int $cantidad = 5): void
    {
        $producto = ProductoKiosco::find($id);
        if ($producto) {
            $producto->increment('stock', max(1, $cantidad));
            session()->flash('kiosco_ok', "Stock actualizado para {$producto->nombre}.");
        }
    }

    public function agregarStockPersonalizado(int $id): void
    {
        $cantidad = (int) ($this->cantidadAgregar[$id] ?? 0);

        if ($cantidad < 1) {
            session()->flash('kiosco_ok', 'Ingresa una cantidad mayor o igual a 1 para agregar stock.');
            return;
        }

        $producto = ProductoKiosco::find($id);
        if ($producto) {
            $producto->increment('stock', $cantidad);
            $this->cantidadAgregar[$id] = null;
            session()->flash('kiosco_ok', "Se agregaron +{$cantidad} unidades a {$producto->nombre}.");
        }
    }

    public function eliminarProducto(int $id): void
    {
        if ($this->medidaSeleccionadaProdId === $id && !is_null($this->medidaSeleccionadaIndice)) {
            $this->quitarPresentacion($id, $this->medidaSeleccionadaIndice);
            return;
        }

        $producto = ProductoKiosco::find($id);
        if ($producto) {
            if ($this->productoEditandoId === $id || $this->editandoMedidaProdId === $id || $this->productoEditandoPresentacion === $id) {
                $this->cerrarFormulariosEdicion();
            }
            if ($this->medidaSeleccionadaProdId === $id) {
                $this->limpiarSeleccionMedida();
            }
            $producto->delete();
            session()->flash('kiosco_ok', 'Producto eliminado del Kiosco.');
        }
    }

    private function buscarImagenPorBase(string $baseNombre): ?string
    {
        foreach ($this->extensionesImagen as $ext) {
            $ruta = "images/kiosco/{$baseNombre}.{$ext}";
            if (file_exists(public_path($ruta))) {
                return asset($ruta);
            }
        }

        return null;
    }

    public function obtenerImagenProducto(string $nombreProducto, string $categoria): string
    {
        $limpio = Str::of($nombreProducto)
            ->ascii()
            ->lower()
            ->replace([' ', '-', '_'], '')
            ->toString();

        $imagenProducto = $this->buscarImagenPorBase($limpio);
        if ($imagenProducto !== null) {
            return $imagenProducto;
        }

        $catSlug = Str::of($categoria)->ascii()->lower()->toString();
        $imagenCategoria = $this->buscarImagenPorBase($catSlug);
        if ($imagenCategoria !== null) {
            return $imagenCategoria;
        }

        return '';
    }

    public function render()
    {
        $productos = ProductoKiosco::where('activo', true)
            ->where('categoria', $this->categoriaActiva)
            ->orderBy('nombre')
            ->get()
            ->map(function ($prod) {
                $prod->imagen_url = $this->obtenerImagenProducto($prod->nombre, $prod->categoria);
                return $prod;
            });

        foreach ($productos as $prod) {
            if (!array_key_exists($prod->id, $this->cantidadAgregar)) {
                $this->cantidadAgregar[$prod->id] = null;
            }
            if (!array_key_exists($prod->id, $this->nuevaMedida)) {
                $this->nuevaMedida[$prod->id] = '';
            }
            if (!array_key_exists($prod->id, $this->nuevoPrecioPresentacion)) {
                $this->nuevoPrecioPresentacion[$prod->id] = '';
            }
            if (!array_key_exists($prod->id, $this->nuevoStockPresentacion)) {
                $this->nuevoStockPresentacion[$prod->id] = 10;
            }
        }

        $conteos = [];
        foreach ($this->categorias as $cat) {
            $conteos[$cat] = ProductoKiosco::where('activo', true)
                ->where('categoria', $cat)
                ->count();
        }

        $imagenesCategorias = [];
        foreach ($this->categorias as $cat) {
            $slug = Str::of($cat)->ascii()->lower()->toString();
            $imagenesCategorias[$cat] = $this->buscarImagenPorBase($slug);
        }

        return view('livewire.gestion-kiosco', [
            'productos'          => $productos,
            'conteos'            => $conteos,
            'imagenesCategorias' => $imagenesCategorias,
        ]);
    }
}