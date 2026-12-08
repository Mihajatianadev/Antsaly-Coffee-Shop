PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS role (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS statut (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS personnel (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    prenom         TEXT NOT NULL,
    email          TEXT NOT NULL COLLATE NOCASE UNIQUE,
    mot_de_passe   TEXT NOT NULL,
    date_entree    TEXT NOT NULL DEFAULT (date('now','localtime')),
    date_sortie    TEXT,
    statut_id      INTEGER NOT NULL REFERENCES statut(id),
    role_id        INTEGER NOT NULL REFERENCES role(id)
);

CREATE INDEX IF NOT EXISTS idx_personnel_statut ON personnel(statut_id);
CREATE INDEX IF NOT EXISTS idx_personnel_role ON personnel(role_id);
