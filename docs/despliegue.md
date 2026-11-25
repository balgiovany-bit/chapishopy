# Despliegue de Tienda Universal

Guía para publicar la plataforma en una VM gratuita de Oracle Cloud con HTTPS y un subdominio
gratuito de DuckDNS. Al terminar, cualquiera entra desde su teléfono a
`https://su-subdominio.duckdns.org` y compra.

Todo corre en una sola VM con Docker:

- Caddy (HTTPS).
- Nginx.
- Dos réplicas de PHP-FPM.
- Worker de colas y scheduler.
- MySQL 8 y Redis.

La arquitectura y su prueba de carga están en `docs/prueba-de-carga.md`.

> Lo que necesita usted, porque requiere su identidad o su tarjeta: la cuenta de Oracle Cloud, el
> subdominio de DuckDNS, la cuenta de Gmail con contraseña de aplicación y, opcionalmente, Cloudinary.

---

## 1. Espejo público del repositorio

El GitLab institucional no es alcanzable desde la nube, así que la VM clona un espejo.

1. Cree un repositorio **vacío** en GitHub (o GitLab.com). Puede ser privado si la VM usa una llave
   de despliegue.
2. En su equipo, verifique que no sube secretos y empuje:

   ```bash
   git ls-files | grep -E '(^|/)\.env$|\.env\.docker$|auth\.json' && echo "¡ALTO: hay secretos versionados!"
   git remote add espejo git@github.com:SU-USUARIO/tienda-universal.git
   git push espejo main
   ```

## 2. La VM en Oracle Cloud (Always Free)

1. Cree la cuenta en <https://cloud.oracle.com> (pide tarjeta solo para verificar identidad).
2. **Compute → Instances → Create instance**:
   - Imagen: **Ubuntu 24.04**.
   - Forma: **VM.Standard.A1.Flex** (Ampere ARM), 2 OCPU y 12 GB de RAM. Entra en el nivel gratuito
     y las imágenes del proyecto son multiarquitectura.
   - Descargue la llave SSH.
   - Si la región no tiene capacidad, pruebe otra disponibilidad o región.
3. **Networking → la VCN de la instancia → Security List → Add Ingress Rules**: TCP **80** y **443**
   desde `0.0.0.0/0`.
4. Entre por SSH (`ssh -i llave.key ubuntu@IP_PUBLICA`) y abra los mismos puertos en el firewall de
   Ubuntu, que en Oracle viene cerrado:

   ```bash
   sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
   sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
   sudo netfilter-persistent save
   ```

5. Instale Docker:

   ```bash
   curl -fsSL https://get.docker.com | sudo sh
   sudo usermod -aG docker ubuntu && newgrp docker
   ```

## 3. El subdominio en DuckDNS

1. Entre en <https://www.duckdns.org> y cree un subdominio, por ejemplo `tienda-universal`.
2. Escriba en **current ip** la IP pública de la VM y guarde.
3. Desde su equipo, `nslookup tienda-universal.duckdns.org` debe responder esa IP.

Caddy obtiene y renueva solo el certificado de Let's Encrypt (desafío HTTP-01).

## 4. Configuración

En la VM:

```bash
git clone https://github.com/SU-USUARIO/tienda-universal.git && cd tienda-universal
cp .env.docker.example .env.docker
chmod 600 .env.docker
```

Edite `.env.docker`. **Nunca copie las llaves de desarrollo: genere todas nuevas.**

| Variable | Valor |
| --- | --- |
| `APP_KEY` | `docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"` |
| `PASARELA_LLAVE_CIFRADO` | Otra igual, **distinta** de `APP_KEY` |
| `APP_URL` | `https://tienda-universal.duckdns.org` |
| `DOMINIO` | `tienda-universal.duckdns.org` |
| `CORREO_CERTIFICADOS` | Su correo, para los avisos de Let's Encrypt |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Dos contraseñas largas y distintas (`openssl rand -hex 24`) |
| `MAIL_USERNAME`, `MAIL_FROM_ADDRESS` | La cuenta de Gmail |
| `MAIL_PASSWORD` | Una **contraseña de aplicación** de esa cuenta (Cuenta de Google → Seguridad → Verificación en dos pasos → Contraseñas de aplicaciones), nunca la contraseña de la cuenta |
| `CLOUDINARY_*` | Opcional. Vacío usa el almacén simulado |
| `DEPENDENCIAS_DESARROLLO` | `true` solo si va a sembrar los datos de demostración (paso 6) |

## 5. Primer despliegue

```bash
./scripts/desplegar.sh
```

El script hace, en orden:

1. Trae los cambios.
2. Construye las imágenes.
3. Levanta MySQL y Redis.
4. Aplica las migraciones.
5. Levanta todo lo demás.
6. Reinicia el worker.

Compruebe en `https://tienda-universal.duckdns.org/up` que responde.

Cree la cuenta de administrador de la plataforma. Es la única forma de crearla, y la contraseña se
pide sin eco:

```bash
C="docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.produccion.yml"
$C run --rm app1 php artisan plataforma:crear-administrador
```

## 6. Datos de demostración (opcional)

Diez tiendas de ejemplo con catálogo, ventas, cupones y cobros. Requiere
`DEPENDENCIAS_DESARROLLO=true` en `.env.docker`, y haber reconstruido con `./scripts/desplegar.sh`.
Los sembradores se niegan a correr en `APP_ENV=production`, así que se corren con otro entorno solo
para ese comando:

```bash
$C run --rm -e APP_ENV=demo app1 php artisan db:seed --force
```

Incluye catálogo, apariencia, páginas, tarifas, cupones y cobros.

Los dueños de las tiendas de ejemplo entran con `dueno@<slug>.test` y la contraseña de prueba del
repositorio (`UserFactory::CONTRASENA`). **Esa contraseña es pública**: en una VM accesible desde
internet, cambie la de cada cuenta que vaya a mostrar antes de compartir la dirección. Se cambia
desde el panel, en Seguridad.

## 7. Prueba del evaluador

Desde un teléfono, en `https://tienda-universal.duckdns.org/tienda/cafe-antigua`:

1. Elegir un producto y agregarlo al carrito.
2. En el checkout, envío a un municipio, NIT o CF y **pago con tarjeta**. Se abre el simulador de
   pasarela; elegir **Aprobar pago**.
3. La página del pedido muestra **Pagado** en segundos: el webhook firmado pasa por la cola.
4. **Descargar factura** baja el PDF con el desglose. Llega también por correo a la dirección del
   checkout.

## 8. Operación

| Tarea | Comando |
| --- | --- |
| Actualizar a la última versión | `./scripts/desplegar.sh` |
| Ver registros | `$C logs -f --tail=100 app1 worker` |
| Estado de los servicios | `$C ps` |
| Verificar el inventario | `$C exec app1 php artisan inventario:verificar` |
| Respaldo de la base | `$C exec -T mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction tienda_universal' \| gzip > respaldo-$(date +%F).sql.gz` |
| Restaurar un respaldo | `gunzip -c respaldo.sql.gz \| $C exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" tienda_universal'` |

Programe el respaldo diario con `crontab -e` y copie los archivos fuera de la VM.

## 9. Seguridad del despliegue

- **Datos sensibles.**
  - `.env.docker` queda solo en la VM, con permisos `600`, y nunca entra a Git.
  - Un secreto que llegó a un repositorio se considera comprometido y se **rota**.
- **Exposición.**
  - Solo Caddy publica puertos (80 y 443).
  - Nginx, PHP, MySQL y Redis quedan en la red interna de Docker.
  - Nginx confía en la IP que reporta Caddy y en nadie más: los límites de tasa por visitante
    funcionan.
- **Configuración de la aplicación.**
  - `APP_DEBUG=false` y `APP_ENV=production`.
  - HTTPS obligatorio con HSTS.
  - Cookies `Secure`.
- **Pasarela.** Antes de cobrar de verdad, cambie el simulador por la pasarela real y ponga
  `PASARELA_SIMULADOR=false`.
- **Facturación.** El simulador de certificación FEL no tiene validez fiscal: el PDF lo advierte.
