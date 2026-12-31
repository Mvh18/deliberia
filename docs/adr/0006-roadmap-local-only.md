# ADR-0006: Mantener el ROADMAP como documento local, fuera del repositorio

- **Estado:** aceptado
- **Fecha:** 2026-12-30
- **Fase / change de OpenSpec:** ninguno (decisión de proceso; modifica parcialmente ADR-0002 y ADR-0004)

## Contexto

ADR-0002 y ADR-0004 sitúan en `ROADMAP.md` el alcance y el estado de las fases, como documento
versionado. El responsable del proyecto ha decidido no versionarlo. En la práctica se edita en
local, así que la copia publicada queda desactualizada.

## Decisión

1. `ROADMAP.md` se añade a `.gitignore` y deja de versionarse (`git rm --cached ROADMAP.md`). Sigue
   siendo el documento guía **local** de las fases y de su estado.
2. Lo que tiene que ser público va en otro sitio: las decisiones, en `docs/adr/`; el alcance, las
   tareas, los criterios y el estado de cada fase, en su issue epic de GitHub.
3. Los documentos versionados pueden nombrar el ROADMAP, pero no enlazarlo.

## Alternativas consideradas

- **Seguir versionándolo:** obliga a un PR por cada cambio de estado o deja publicada una copia
  desactualizada.
- **Ignorarlo solo en local (`.git/info/exclude`):** no tiene efecto sobre un archivo ya versionado.
- **Reescribir el historial para borrarlo:** desproporcionado, por las mismas razones que en ADR-0004.

## Consecuencias

- Las versiones anteriores siguen siendo públicas en el historial de Git.
- **El ROADMAP actual solo existe en la máquina del responsable.** Conviene incluirlo en la copia de
  seguridad personal.
- Quien clone el repositorio no ve las fases futuras; para proponer una funcionalidad, abre una issue.
- Al integrar este cambio, `git pull` borra o bloquea la copia local si aún está versionada: hay que
  copiarla antes y restaurarla después. Lo mismo ocurre al cambiar a un commit anterior y volver.
