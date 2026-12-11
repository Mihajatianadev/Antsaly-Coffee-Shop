CREATE TABLE type_stock (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    type          TEXT NOT NULL
);

CREATE TABLE mouvement_stock (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id    INTEGER NOT NULL REFERENCES produit(id),
    type_stock_id INTEGER REFERENCES type_stock(id),
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    date_mouvement TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE commande (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    panier_id          INTEGER REFERENCES panier(id),
    date_commande      TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    total_produits     INTEGER NOT NULL CHECK (total_produits >= 0),
    telephone_client   TEXT NOT NULL,                        -- RG002 (obligatoire)
    statut             TEXT NOT NULL DEFAULT 'a_venir'
                       CHECK (statut IN ('a_venir','en_cours','expedie'))
);

CREATE TABLE commande_ligne (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id   INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE,
    produit_id    INTEGER NOT NULL REFERENCES produit(id),
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),       -- copie du prix au moment T
    UNIQUE (commande_id, produit_id)
);