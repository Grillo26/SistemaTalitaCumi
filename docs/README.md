# Documentación

| Archivo | Qué es |
| --- | --- |
| `talitacumi-historias.md` | Backlog funcional: 39 historias de usuario, 10 módulos, 5 revisiones, criterios de aceptación, reglas, dependencias y trazabilidad. **Es la fuente funcional.** |
| `database.md` | Diseño de la base de datos (MySQL 8.4): principios, convenciones, diagramas ER por módulo, diccionario de tablas y campos, reglas de integridad, flujos, reportes y trazabilidad HU → tablas. **Es la fuente técnica.** |
| `database.html` | Visor del mismo documento para el navegador: portada, índice con buscador, diagramas ampliables y modo oscuro. Se abre con doble clic, sin servidor ni internet. **Generado: no editar a mano.** |

## Regenerar el visor

Después de cambiar `database.md`:

```bash
make docs-db
# o, directamente:
python3 scripts/build-db-docs.py
```

El generador convierte el Markdown con la librería `markdown`, embebe Mermaid desde `docs/assets/mermaid.min.js` y avisa si un diagrama nombra una tabla que no está en el diccionario.

`docs/assets/mermaid.min.js` es **Mermaid 11.12.0** (licencia MIT), descargado de `cdn.jsdelivr.net`. Se mantiene local para que el visor abra sin internet.

## Reglas

- Las migraciones deben coincidir con `database.md`: si cambias una, actualiza el otro en el mismo cambio y regenera `database.html`.
- Los diagramas van en bloques ` ```mermaid ` (GitHub y VS Code también los muestran).
- Cada tabla del diccionario es un encabezado `#### \`tabla\`: Nombre` dentro de su módulo (`### M<n> · …`).
- Los nombres de tablas y columnas van en inglés, `snake_case` y plural; la interfaz va en español.
- Las historias usan `HU-xxx`; no se muestran en la interfaz del sistema.
