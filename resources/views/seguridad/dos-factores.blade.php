<x-dynamic-component :component="'layouts.'.$area" titulo="Verificación en dos pasos">
    <x-encabezado-pagina antetitulo="Seguridad" titulo="Verificación en dos pasos"
        descripcion="Además de su contraseña, se le pedirá un código que genera su teléfono. Si alguien obtiene su contraseña, no podrá entrar sin él." />

    @if (session('codigos_recuperacion'))
        <section class="tarjeta mt-8 border-l-4 border-acento-400 p-6">
            <div class="flex items-start gap-3">
                <x-icono nombre="llave" clase="mt-0.5 size-6 text-acento-600" />
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-semibold text-stone-900">Guarde sus códigos de recuperación</h2>
                    <p class="mt-1 text-sm text-stone-600">Es la única vez que los verá. Cada uno sirve una vez si pierde su teléfono. Guárdelos en un gestor de contraseñas o en papel, en un lugar seguro.</p>
                    <ul class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach (session('codigos_recuperacion') as $codigo)
                            <li class="rounded-lg bg-stone-50 px-3 py-2 text-center font-mono text-sm font-semibold tracking-wider text-stone-800 ring-1 ring-stone-200">{{ $codigo }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="boton boton-secundario boton-chico mt-4" data-copiar="{{ implode("\n", session('codigos_recuperacion')) }}">Copiar los códigos</button>
                </div>
            </div>
        </section>
    @endif

    @if ($usuario->tieneDosFactoresActivos())
        <section class="tarjeta mt-8 p-6">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <span class="grid size-11 place-items-center rounded-xl bg-marca-50 text-marca-700 ring-1 ring-marca-100"><x-icono nombre="escudo" clase="size-6" /></span>
                    <div>
                        <p class="font-semibold text-stone-900">Activa desde <x-fecha :valor="$usuario->dos_factores_confirmado_at" formato="j \d\e F \d\e Y" /></p>
                        <p class="mt-1 text-sm text-stone-500">Le quedan {{ $usuario->codigosRecuperacionRestantes() }} códigos de recuperación.</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route($area.'.dos-factores.codigos') }}" data-confirmar="Los códigos anteriores dejarán de servir. ¿Generar nuevos?">
                        @csrf
                        <x-boton variante="secundario" icono="llave">Generar códigos nuevos</x-boton>
                    </form>
                    @unless ($usuario->exigeDosFactores())
                        <form method="POST" action="{{ route($area.'.dos-factores.destroy') }}" data-confirmar="Su cuenta quedará protegida solo con la contraseña. ¿Desactivar?">
                            @csrf
                            @method('DELETE')
                            <x-boton variante="fantasma">Desactivar</x-boton>
                        </form>
                    @endunless
                </div>
            </div>
            @if ($usuario->exigeDosFactores())
                <p class="mt-6 border-t border-stone-100 pt-4 text-xs text-stone-500">Su rol exige la verificación en dos pasos: no se puede desactivar.</p>
            @endif
        </section>
    @else
        <div class="mt-8 grid gap-6 lg:grid-cols-[1.15fr_1fr]">
            <section class="tarjeta p-6">
                <ol class="space-y-6">
                    <li class="flex gap-4">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-marca-700 text-xs font-bold text-white">1</span>
                        <div>
                            <p class="font-semibold text-stone-900">Instale una aplicación autenticadora</p>
                            <p class="mt-1 text-sm text-stone-600">Google Authenticator, Microsoft Authenticator, 1Password o Authy. Cualquiera sirve.</p>
                        </div>
                    </li>
                    <li class="flex gap-4">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-marca-700 text-xs font-bold text-white">2</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-stone-900">Escanee el código con la aplicación</p>
                            <p class="mt-1 text-sm text-stone-600">En la aplicación toque “Agregar cuenta” o el signo <span class="font-semibold">+</span> y elija “Escanear código QR”.</p>
                            <div class="mt-4 inline-block rounded-2xl bg-white p-3 ring-1 ring-stone-200 shadow-suave">
                                {{-- Generado en el servidor: contiene la clave secreta y no sale de la aplicación. --}}
                                <img src="{{ $qr }}" alt="Código QR para agregar {{ $usuario->email }} a su aplicación autenticadora"
                                    width="200" height="200" class="size-48 sm:size-52" data-qr-dos-factores>
                            </div>
                            <p class="mt-2 text-xs text-stone-500">No comparta ni fotografíe este código: quien lo tenga puede generar sus códigos.</p>

                            <details class="mt-4 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200">
                                <summary class="cursor-pointer text-sm font-semibold text-stone-800">¿No puede escanear? Escriba la clave</summary>
                                <p class="mt-3 text-sm text-stone-600">En la aplicación elija “Ingresar clave de configuración” y escriba:</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <code class="rounded-lg bg-stone-900 px-4 py-2.5 font-mono text-sm font-semibold tracking-wider break-all text-acento-200">{{ $secretoLegible }}</code>
                                    <button type="button" class="boton boton-secundario boton-chico" data-copiar="{{ $secreto }}">Copiar</button>
                                </div>
                                <p class="mt-3 text-sm text-stone-600">¿Está en su teléfono? <a href="{{ $uri }}" class="font-semibold text-marca-700 underline decoration-marca-300 underline-offset-2 hover:text-marca-800">Abrir en la aplicación</a></p>
                                <p class="mt-1 text-xs text-stone-500">Tipo: basada en tiempo · Cuenta: {{ $usuario->email }}</p>
                            </details>
                        </div>
                    </li>
                    <li class="flex gap-4">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-marca-700 text-xs font-bold text-white">3</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-stone-900">Confirme con el código que muestra</p>
                            <form method="POST" action="{{ route($area.'.dos-factores.store') }}" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start" data-envio-unico>
                                @csrf
                                <div class="sm:w-48">
                                    <label for="codigo" class="sr-only">Código de 6 dígitos</label>
                                    <input id="codigo" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required placeholder="000000"
                                        data-codigo-verificacion
                                        class="entrada mt-0 text-center font-mono text-lg tracking-[0.4em] {{ $errors->has('codigo') ? 'entrada-error' : '' }}">
                                    @error('codigo')<p class="error-campo">{{ $message }}</p>@enderror
                                </div>
                                <x-boton icono="check" data-texto-enviando="Verificando…">Activar</x-boton>
                            </form>
                        </div>
                    </li>
                </ol>
            </section>

            <aside class="space-y-4">
                <div class="rounded-2xl bg-marca-900 p-6 text-marca-50">
                    <x-icono nombre="candado" clase="size-7 text-acento-300" />
                    <p class="mt-4 font-semibold text-white">¿Por qué es obligatoria?</p>
                    <p class="mt-2 text-sm leading-relaxed text-marca-100/80">Las cuentas de dueño y de plataforma pueden mover dinero, cambiar credenciales de pago y emitir facturas. Una contraseña filtrada no debe bastar para eso.</p>
                </div>
                <form method="POST" action="{{ route($area.'.dos-factores.reiniciar') }}" data-confirmar="Se generará una clave distinta. ¿Continuar?">
                    @csrf
                    <button type="submit" class="text-sm font-semibold text-stone-500 hover:text-stone-800">¿Problemas? Generar otra clave</button>
                </form>
            </aside>
        </div>
    @endif
</x-dynamic-component>
