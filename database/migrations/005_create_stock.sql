CREATE TABLE mouvement_stock (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id    INTEGER NOT NULL REFERENCES produit(id),
    type          TEXT NOT NULL CHECK (type IN ('entree','sortie','vente')),
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    date_mouvement TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    personnel_id  INTEGER REFERENCES personnel(id),          -- inventoriste (NULL si vente en ligne)
    commande_id   INTEGER REFERENCES commande(id),           -- si vente en ligne
    service_id    INTEGER REFERENCES service(id),            -- si vente sur place
    motif         TEXT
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