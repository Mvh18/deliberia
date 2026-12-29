# ADR-0005: Conceptos como temas de estudio

- **Estado:** aceptado
- **Fecha:** 2026-12-27
- **Fase / change de OpenSpec:** ampliación de la Fase 1, concept-depth-in-paths

## Contexto

En la Fase 1 los conceptos solo agrupan recursos y problemas: no indican cuánto se domina un tema,
no pueden formar parte de una ruta y no admiten notas. El primer principio del producto es medir el
progreso por concepto y no por contenido visto.

[ADR-0003](0003-phase-1-domain-and-integrations.md) limita las tablas polimórficas a recursos y
problemas, y la convención de la Fase 1 es usar enums respaldados por texto. Esta ampliación
necesita ir más allá de ambas reglas. ADR-0003 sigue vigente en todo lo demás.

## Decisión

1. **Alias `concept` en las polimórficas.** El morph map añade `concept`, y los `CHECK` de tipo de
   `learning_path_items` y `notes` lo admiten. El código distingue los tres tipos de forma explícita
   y falla ante uno desconocido, en lugar de tratarlo como recurso. Revertir la migración se detiene
   con un error si hay filas `concept`: nunca borra datos en silencio.
2. **Borrado con `DeleteConcept`.** Borrar un concepto elimina en la misma transacción sus elementos
   de ruta y sus notas. Las claves foráneas siguen cubriendo prerrequisitos, asociaciones y el patrón
   de los intentos. `DeleteUser` también borra las notas de los conceptos de la cuenta.
3. **Nivel como entero.** `ConceptLevel` es un enum respaldado por entero (1 Conozco, 2 Comprendo,
   3 Aplico, 4 Defiendo), guardado en `smallint` con `CHECK`. Es una excepción a la convención: los
   niveles tienen orden y se comparan en SQL. Cada concepto tiene un nivel actual, vacío si no se ha
   empezado, y un objetivo obligatorio, 3 por defecto.
4. **Criterio de completado.** Un concepto está completado si tiene nivel y este es mayor o igual que
   su objetivo. Se calcula en cada consulta y no se guarda.

## Alternativas consideradas

- **Enum de texto para el nivel:** obliga a traducir la escala con un `CASE` en SQL para compararla.
- **Tabla de niveles:** normaliza una escala fija de cuatro valores sin beneficio.
- **Guardar un booleano `completed`:** puede quedar desfasado al cambiar el nivel o el objetivo.
- **Quitar los `CHECK` de tipo:** son la única protección de unas tablas sin clave foránea.
- **Evento `deleting` en el modelo:** rompe la convención de acciones explícitas y no se dispara en
  borrados masivos.

## Consecuencias

- Las rutas pueden mezclar recursos, problemas y conceptos, y su avance refleja el dominio declarado.
- El nivel es una autoevaluación; la Fase 5 podrá contrastarla con datos de práctica.
- La regla de completado existe en SQL y en PHP: un test debe comprobar que coinciden.
- Una vez guardadas filas con el alias `concept`, renombrarlo exige migrar datos.
- Cada tipo nuevo que admita notas debe añadirse también a `DeleteUser`.
