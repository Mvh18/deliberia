# ADR-0004: Mantener OpenSpec como herramienta local, fuera del repositorio

- **Estado:** aceptado; modificado parcialmente por [ADR-0006](0006-roadmap-local-only.md) (el ROADMAP deja de versionarse)
- **Fecha:** 2026-12-23
- **Fase / change de OpenSpec:** ninguno (decisión de proceso; modifica parcialmente ADR-0002)

## Contexto

ADR-0002 fija que cada fase del ROADMAP es un change de OpenSpec y que, al archivarlo, sus specs
pasan a `openspec/specs/`. Hasta ahora la carpeta `openspec/` estaba versionada: el change
archivado de la Fase 0, el change de la Fase 1 y la configuración (`openspec/config.yaml`).

El responsable del proyecto ha decidido no publicar esos artefactos de trabajo. Son borradores
de diseño generados con ayuda de IA, que cambian a menudo durante la entrevista y la
implementación. El repositorio es público y su documentación de referencia ya está en otros
sitios: `ROADMAP.md` (qué y por qué, y el estado), `docs/adr/` (decisiones), las issues de
GitHub (epic y sub-issues) y el propio código con sus tests.

## Decisión

1. `openspec/` se añade a `.gitignore` y deja de versionarse (`git rm -r --cached openspec`).
   OpenSpec sigue siendo el flujo de trabajo **local** para diseñar y seguir cada change
   (`/opsx:propose-deep`, `/opsx:apply`, `/opsx:archive`).
2. Lo que tiene que ser público no puede vivir solo en OpenSpec:
   - **Decisiones relevantes:** en un ADR en `docs/adr/`, como ya exigía ADR-0002.
   - **Alcance y tareas de cada fase:** en la issue epic y sus sub-issues de GitHub, copiados
     del proposal y del `tasks.md` del change.
   - **Estado de las fases:** en la tabla "Estado" de `ROADMAP.md`, que se refiere a los changes
     por su nombre, sin enlazarlos.
3. Del resto de ADR-0002 no cambia nada: una fase sigue siendo un change de OpenSpec y una issue
   epic, y los grupos de tareas siguen siendo sub-issues.

## Alternativas consideradas

- **Seguir versionando `openspec/`:** publica borradores que cambian a menudo y que repiten lo
  que ya recogen el ROADMAP, los ADR y las issues.
- **Ignorar solo en local (`.git/info/exclude`):** lo ya versionado seguiría publicado y los
  changes nuevos no, una situación mixta que confunde.
- **Añadirlo a `.gitignore` sin dejar de seguir lo versionado:** mismo problema que la
  alternativa anterior.
- **Reescribir el historial para borrar `openspec/`:** desproporcionado. Los archivos no
  contienen secretos ni datos personales, solo documentación de diseño, y reescribir el
  historial de un repositorio público rompe los clones existentes.

## Consecuencias

- Los commits anteriores a este ADR siguen conteniendo `openspec/`, consultable en el historial
  de Git.
- **Los artefactos de OpenSpec solo existen en la máquina del responsable:** no tienen copia en
  GitHub. Si se pierde el disco, se pierden. Conviene incluir la carpeta en la copia de
  seguridad personal.
- Quien clone el repositorio no ve los specs ni el `tasks.md` de cada fase. La issue epic tiene
  que resumir alcance, tareas y criterios para que el estado sea comprensible desde GitHub.
- `openspec/config.yaml` también deja de versionarse: el contexto que da a la IA queda solo en
  local.
- `docs/WORKFLOW.md`, `ROADMAP.md` y la plantilla de epic se actualizan para no enlazar rutas
  de `openspec/`.
