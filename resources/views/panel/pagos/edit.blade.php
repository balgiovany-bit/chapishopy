<x-layouts.panel titulo="Cobros">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Cobros"
        descripcion="Cómo le pagan sus compradores. El dinero llega directo a su cuenta: la plataforma no lo custodia." />

    <x-ayuda-pantalla :pasos="[
        'Transferencia: escriba su banco, tipo y número de cuenta y a nombre de quién está. El comprador sube su comprobante y usted lo confirma en el pedido.',
        'Contra entrega: márquelo si cobra al entregar. La factura sale cuando marca el pedido «Entregado y cobrado».',
        'Tarjeta: necesita una cuenta con una pasarela de pago; pegue aquí sus llaves cuando la tenga.',
    ]" />

    <div class="mt-6 flex flex-wrap gap-2">
        @forelse ($disponibles as $metodo)
            <x-insignia tono="exito">{{ $metodo->etiqueta() }}</x-insignia>
        @empty
            <x-insignia tono="peligro">Ningún método de pago activo: sus compradores no podrán comprar</x-insignia>
        @endforelse
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        {{-- Tarjeta --}}
        <section class="tarjeta p-6">
            <h2 class="flex items-center gap-2 text-base font-semibold text-stone-900"><x-icono nombre="tarjeta" clase="size-5 text-marca-600" /> Tarjeta (pasarela de pagos)</h2>
            <p class="mt-1 text-sm text-stone-500">Sus compradores pagan en la página segura de la pasarela; los datos de tarjeta nunca pasan por su tienda.</p>

            @foreach ($credenciales as $credencial)
                <dl class="mt-5 space-y-2 rounded-xl bg-stone-50 p-4 text-sm ring-1 ring-stone-200">
                    <div class="flex justify-between gap-4"><dt class="text-stone-500">Pasarela</dt><dd class="font-medium text-stone-900">{{ $nombresProveedores[$credencial->proveedor] ?? $credencial->proveedor }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-stone-500">Llave secreta</dt><dd class="font-mono text-stone-900">•••• {{ $credencial->llave_secreta_final }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-stone-500">Verificada</dt><dd class="text-stone-900"><x-fecha :valor="$credencial->verificada_at" formato="j M Y, H:i" /></dd></div>
                    <div>
                        <dt class="text-stone-500">Dirección del webhook <span class="text-xs">(regístrela en su pasarela)</span></dt>
                        <dd class="mt-1 flex items-center gap-2">
                            <code class="min-w-0 flex-1 truncate rounded-lg bg-white px-3 py-2 font-mono text-xs text-stone-700 ring-1 ring-stone-200">{{ route('webhooks.pasarela', ['proveedor' => $credencial->proveedor, 'token' => $credencial->token_webhook]) }}</code>
                            <button type="button" class="boton boton-secundario boton-chico" data-copiar="{{ route('webhooks.pasarela', ['proveedor' => $credencial->proveedor, 'token' => $credencial->token_webhook]) }}">Copiar</button>
                        </dd>
                    </div>
                </dl>
            @endforeach

            @if ($proveedores === [])
                <x-alerta tipo="aviso" class="mt-5">No hay pasarelas habilitadas en esta instalación.</x-alerta>
            @elseif (! ($impersonacion ?? null))
                <form method="POST" action="{{ route('panel.pagos.credenciales') }}" class="mt-5 space-y-4" data-envio-unico autocomplete="off">
                    @csrf
                    @method('PUT')
                    <h3 class="text-sm font-semibold text-stone-900">{{ $credenciales->isEmpty() ? 'Conectar pasarela' : 'Reemplazar llaves' }}</h3>
                    <div>
                        <label for="campo-proveedor" class="etiqueta">Pasarela</label>
                        <select id="campo-proveedor" name="proveedor" class="entrada">
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor }}">{{ $nombresProveedores[$proveedor] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-campo nombre="llave_publica" etiqueta="Llave pública" maxlength="255" placeholder="pk_sim_…" />
                    <x-campo nombre="llave_secreta" etiqueta="Llave secreta" tipo="password" requerido maxlength="255" autocomplete="new-password"
                        ayuda="Se guarda cifrada y nunca se vuelve a mostrar. Para el simulador, cualquier llave que empiece con sk_sim_." />
                    <x-boton icono="llave" data-texto-enviando="Verificando…">Verificar y guardar</x-boton>
                </form>
            @else
                <x-alerta tipo="aviso" class="mt-5">Durante una sesión de soporte no se pueden cambiar las credenciales de cobro.</x-alerta>
            @endif
        </section>

        {{-- Transferencia y contra entrega --}}
        <form method="POST" action="{{ route('panel.pagos.metodos') }}" class="tarjeta space-y-5 p-6" data-envio-unico>
            @csrf
            @method('PUT')
            <div>
                <h2 class="flex items-center gap-2 text-base font-semibold text-stone-900"><x-icono nombre="documento" clase="size-5 text-marca-600" /> Transferencia o depósito</h2>
                <p class="mt-1 text-sm text-stone-500">El comprador ve estas instrucciones, transfiere y sube su comprobante; usted lo valida desde el pedido.</p>
            </div>
            <div>
                <label for="campo-instrucciones" class="etiqueta">Instrucciones <span class="font-normal text-stone-400">(vacío = no acepta transferencias)</span></label>
                <textarea id="campo-instrucciones" name="transferencia_instrucciones" rows="4" maxlength="1000" class="entrada"
                    placeholder="Banco Industrial, cuenta monetaria 123-456789-0 a nombre de…">{{ old('transferencia_instrucciones', $instrucciones) }}</textarea>
                @error('transferencia_instrucciones')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-start gap-3 text-sm text-stone-700">
                <input type="hidden" name="contra_entrega" value="0">
                <input type="checkbox" name="contra_entrega" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('contra_entrega', $contraEntrega))>
                <span><span class="font-medium text-stone-900">Aceptar pago contra entrega</span><span class="block text-xs text-stone-500">Usted marca el pedido como pagado al cobrarlo.</span></span>
            </label>
            <x-boton data-texto-enviando="Guardando…">Guardar</x-boton>
        </form>
    </div>
</x-layouts.panel>
