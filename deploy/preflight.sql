\set ON_ERROR_STOP on
BEGIN READ ONLY;

SELECT id, vacantes, vacantes_ocupadas
FROM metas_admision
WHERE vacantes < 0 OR vacantes_ocupadas NOT BETWEEN 0 AND vacantes
ORDER BY id;

SELECT cierre_periodo_id, unidad_didactica_id, count(*) AS total
FROM actas_evaluacion
GROUP BY cierre_periodo_id, unidad_didactica_id
HAVING count(*) > 1
ORDER BY cierre_periodo_id, unidad_didactica_id;

SELECT
    NOT EXISTS (
        SELECT 1 FROM metas_admision
        WHERE vacantes < 0 OR vacantes_ocupadas NOT BETWEEN 0 AND vacantes
    ) AND NOT EXISTS (
        SELECT 1 FROM actas_evaluacion
        GROUP BY cierre_periodo_id, unidad_didactica_id
        HAVING count(*) > 1
    ) AS puede_migrar
\gset

\if :puede_migrar
    COMMIT;
\else
    \echo 'Concilie las vacantes y actas que aparecen en el informe antes de migrar.'
    DO $$ BEGIN RAISE EXCEPTION 'La base de origen tiene inconsistencias académicas'; END $$;
\endif
