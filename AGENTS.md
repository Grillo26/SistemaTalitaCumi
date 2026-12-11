# AGENTS.md

## Entorno

Este proyecto corre **solo con Docker**. No hay PHP, Composer ni Node en el host.

```bash
make up
make ps
make logs S=app
make test
```

- App: http://localhost:8091
- Vite/HMR: http://localhost:5175
- MySQL: localhost:3308
- Adminer: http://localhost:8082
- Mailpit: http://localhost:8027

## Comandos

- PHP/Artisan: `docker compose exec app php artisan ...`
- Composer: `docker compose exec app composer ...`
- Node/npm: `docker compose exec vite npm ...`
- Tests: `make test` (SQLite en memoria)
- TypeScript: `make type-check`
- Build: `make build`

No ejecutes `npm` ni `composer` directamente en el host.

## Arquitectura

- Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4.
- Las páginas Inertia están en `resources/js/pages`.
- El layout del panel se asigna en `resources/js/app.ts` según el prefijo de la página.
- Las rutas del panel van dentro del grupo `auth` de `routes/web.php`.
- La autenticación usa sesiones Laravel; los formularios usan `useForm` de `@inertiajs/vue3`.
- El tema TailAdmin se conserva como referencia de UI; los módulos nuevos se agregan al sidebar en `resources/js/layout/shell/app-sidebar/sidebarData.ts`.

## Convenciones

- Mantener el código y los nombres de clases/atributos del tema.
- Textos de la aplicación en español; el contenido demo del tema permanece en inglés.
- No tocar el proyecto `../TalitaCumi` (Angular + PostgreSQL).
- No commitear `.env`, `vendor`, `node_modules`, `public/build` ni `public/hot`.
