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

CREATE TABLE categorie (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE
);

CREATE TABLE sous_categorie (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL REFERENCES categorie(id) ON DELETE CASCADE,
    nom          TEXT NOT NULL,
    UNIQUE (categorie_id, nom)
);

CREATE TABLE produit (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT NOT NULL,
    description   TEXT,
    ingredients   TEXT,
    prix          INTEGER NOT NULL CHECK (prix >= 0),
    image         TEXT,
    stock_actuel  INTEGER NOT NULL DEFAULT 0 CHECK (stock_actuel >= 0),
    date_creation TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE produit_categorie (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id        INTEGER NOT NULL REFERENCES produit(id) ON DELETE CASCADE,
    categorie_id      INTEGER NOT NULL REFERENCES categorie(id),
    sous_categorie_id INTEGER REFERENCES sous_categorie(id)
)