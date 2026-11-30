CREATE TABLE turnos (
    id TEXT PRIMARY KEY NOT NULL,
    secuencia INTEGER NOT NULL UNIQUE CHECK (secuencia > 0),
    fecha_hora_registro TEXT NOT NULL,
    estado TEXT NOT NULL CHECK (estado IN ('En espera', 'En atención', 'Atendido', 'Cancelado')),
    ventanilla_asignada TEXT CHECK (ventanilla_asignada IN ('V01', 'V02', 'V03')),
    CHECK (id = printf('T%02d', secuencia)),
    CHECK (
        (estado IN ('En espera', 'Cancelado') AND ventanilla_asignada IS NULL)
        OR (estado IN ('En atención', 'Atendido') AND ventanilla_asignada IS NOT NULL)
    )
) STRICT;

CREATE UNIQUE INDEX una_atencion_por_ventanilla
ON turnos (ventanilla_asignada) WHERE estado = 'En atención';

PRAGMA user_version = 1;
