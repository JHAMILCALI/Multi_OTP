# multiOTP + app1 en Docker

Este proyecto contiene una aplicación PHP (`app1`) integrada con MultiOTP usando Docker. El objetivo es ejecutar todo dentro de contenedores, evitando dependencias locales externas.

## Arquitectura usada

- `multiotp`: contenedor MultiOTP open source
- `mysql`: contenedor MySQL para la base de datos `login_db`
- `app1`: contenedor PHP + Nginx que sirve la aplicación web

## Archivos importantes usados

- `docker-compose.yml`  — definición de los 3 contenedores
- `Dockerfile-app1`    — construcción del contenedor PHP + Nginx para `app1`
- `nginx.conf`         — configuración de Nginx para `app1`
- `init-db.sql`        — inicializa la base de datos MySQL con las tablas necesarias
- `app1/`              — código fuente de la aplicación PHP
- `app1/ws.php`        — servicio web para validar OTP con MultiOTP
- `app1/logs.php`      — clase de auditoría para registrar eventos
- `app1/login.php`     — página de inicio de sesión con 2FA
- `app1/auth.php`      — lógica de autenticación y validación OTP
- `app1/otp-validation.php` — página para ingresar el OTP
- `app1/logs-viewer.php` — panel de auditoría con filtros
- `app1/dashboard.php` — panel principal del sistema

## Paso a paso: iniciar el contenedor

1. Abrir una terminal y clonar proyecto:
   ```powershell
   git clone git@github.com:JHAMILCALI/Multi_OTP.git
   ```

2. Construir y levantar los contenedores:
   ```powershell
   docker-compose up -d
   ```

3. Verificar que los contenedores están activos:
   ```powershell
   docker-compose ps
   ```

4. Revisar los logs en caso de problema:
   ```powershell
   docker-compose logs --tail 50
   ```

## Acceso a la aplicación

### Login de la app PHP

- URL: `http://localhost:8080/login.php`

Esta página es la entrada para el sistema web protegido con 2FA.

### MultiOTP Web Administration Console

- URL: `http://localhost`

Nota: MultiOTP también puede estar disponible en `https://localhost` si el contenedor expone SSL.

## Comandos útiles

### Volver a construir la app después de un cambio

```powershell
docker-compose up -d --build
```

### Detener los contenedores

```powershell
docker-compose down
```

### Entrar al contenedor `app1`

```powershell
docker exec -it app1 bash
```

### Entrar al contenedor `mysql`

```powershell
docker exec -it mysql-app1 bash
```

### Entrar al contenedor `multiotp`

```powershell
docker exec -it multiotp bash
```

## Puertos usados

- `8080` → app PHP + Nginx (`app1`)
- `80`   → MultiOTP Web Administration Console
- `443`  → MultiOTP HTTPS
- `1812/udp`, `1813/udp` → MultiOTP RADIUS
- `3307` → MySQL desde el host

## Base de datos

La base de datos `login_db` se inicializa con `init-db.sql`. Este script crea:

- `usuarios`
- `cuentas_bancarias`
- `transferencias`
- `auditoria`

## Cómo entrar al login y a MultiOTP

1. Abrir el navegador en `http://localhost:8080/login.php`.
2. Ingresar usuario y contraseña.
3. Si las credenciales son válidas, la aplicación pedirá el código OTP.
4. Para administrar MultiOTP, abrir `http://localhost`.


## Recomendación final

Siempre ejecutar los contenedores desde la carpeta del proyecto y usar `docker-compose` para evitar conflictos entre el entorno local y Docker.
