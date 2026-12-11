<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Inventario de almacén</title><link rel="stylesheet" href="{{ asset('inventory.css') }}">
</head>
<body>
<header class="top"><div class="shell brand"><span aria-hidden="true">IA</span> Inventario de almacén</div></header>
<main class="shell">
    <header class="heading"><h1>Existencias</h1><p>Control de productos, entradas y salidas.</p></header>
    @if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any() || $errors->movement->any())
        <div class="notice error" role="alert">
            @foreach (array_merge($errors->all(), $errors->movement->all()) as $message)<p>{{ $message }}</p>@endforeach
        </div>
    @endif
    <div class="metrics">
        <section><p>Productos</p><strong>{{ $summary->products }}</strong></section>
        <section><p>Unidades en stock</p><strong>{{ $summary->units }}</strong></section>
        <section><p>Stock bajo</p><strong>{{ $summary->low }}</strong></section>
    </div>
    <div class="columns">
        <section class="panel">
            <h2>Productos</h2>
            <form class="filters" method="get">
                <input aria-label="Buscar por nombre o SKU" name="q" value="{{ $query }}" placeholder="Buscar por nombre o SKU" maxlength="100">
                <label class="checkbox"><input name="stock" type="checkbox" value="bajo" @checked($low)> Solo stock bajo</label>
                <button>Filtrar</button>
            </form>
            <div class="scroll"><table>
                <thead><tr><th>SKU</th><th>Producto</th><th>Stock</th><th>Registrar movimiento</th></tr></thead>
                <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td><code>{{ $product->sku }}</code></td>
                        <td>{{ $product->name }}</td>
                        <td><strong>{{ $product->stock }}</strong>@if ($product->stock <= $product->low_stock_threshold) <span class="low">Bajo</span>@endif</td>
                        <td><details><summary>Entrada o salida</summary>
                            <form class="movement" action="{{ route('products.move', $product) }}" method="post">
                                @csrf
                                <label>Tipo<select name="kind"><option value="entrada">Entrada</option><option value="salida">Salida</option></select></label>
                                <label>Cantidad<input name="quantity" type="number" min="1" max="1000000" required></label>
                                <label>Nota (opcional)<input name="note" maxlength="180"></label>
                                <button>Registrar</button>
                            </form>
                        </details></td>
                    </tr>
                @empty
                    <tr><td colspan="4">No hay productos para mostrar.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($products->hasPages())
                <div class="pagination">
                    @if ($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">Anterior</a>@endif
                    <span>Página {{ $products->currentPage() }} de {{ $products->lastPage() }}</span>
                    @if ($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">Siguiente</a>@endif
                </div>
            @endif
        </section>
        <section class="panel">
            <h2>Nuevo producto</h2>
            <form class="stack" method="post" action="{{ route('products.create') }}">
                @csrf
                <label>SKU<input name="sku" value="{{ old('sku') }}" maxlength="40" placeholder="Ej. FILTRO-01" required></label>
                <label>Nombre<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
                <label>Umbral de stock bajo<input name="low_stock_threshold" value="{{ old('low_stock_threshold', 5) }}" type="number" min="0" max="1000000" required></label>
                <button>Crear producto</button>
            </form>
        </section>
    </div>
    <section class="panel">
        <h2>Movimientos recientes</h2>
        <div class="scroll"><table><thead><tr><th>Producto</th><th>Tipo</th><th>Unidades</th><th>Nota</th><th>Fecha (UTC)</th></tr></thead><tbody>
            @forelse ($movements as $movement)
                <tr><td>{{ $movement->name }}</td><td>{{ ucfirst($movement->kind) }}</td><td>{{ $movement->quantity }}</td><td>{{ $movement->note ?: '—' }}</td><td>{{ $movement->created_at }}</td></tr>
            @empty
                <tr><td colspan="5">Todavía no hay movimientos.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
</main>
</body>
</html>
