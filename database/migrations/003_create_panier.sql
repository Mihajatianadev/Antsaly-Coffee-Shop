CREATE TABLE panier (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    jeton         TEXT NOT NULL UNIQUE,                      -- UUID dans cookie / localStorage (RG001)
    statut        TEXT NOT NULL DEFAULT 'ouvert'
                  CHECK (statut IN ('ouvert','valide','abandonne')),
    date_creation TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    date_maj      TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE panier_ligne (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    panier_id  INTEGER NOT NULL REFERENCES panier(id) ON DELETE CASCADE,
    produit_id INTEGER NOT NULL REFERENCES produit(id),
    quantite   INTEGER NOT NULL CHECK (quantite > 0),        -- modifiable
    UNIQUE (panier_id, produit_id)
);
