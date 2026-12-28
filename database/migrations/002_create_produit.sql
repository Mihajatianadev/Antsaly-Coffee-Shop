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
);

ALTER TABLE produit 
ADD COLUMN deleted_at TEXT DEFAULT NULL;
