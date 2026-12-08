-- =====================================================================
--  ANTSALY - Base de données SQLite3
--  Site vitrine (client sans compte) + Back-office (personnel)
-- =====================================================================
PRAGMA foreign_keys = ON;

-- =====================================================================
-- 1. PERSONNEL ET RÔLES  (inscription = embauche, sortie = renvoi)
-- =====================================================================
CREATE TABLE role (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE      -- admin | inventoriste | serveur
);

CREATE TABLE personnel (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    identifiant    TEXT NOT NULL UNIQUE,          -- identifiant du serveur (RG015)
    mot_de_passe   TEXT NOT NULL,                 -- hash (bcrypt/argon2), jamais en clair
    nom_complet    TEXT NOT NULL,
    date_naissance TEXT NOT NULL,                 -- 'YYYY-MM-DD'
    date_entree    TEXT NOT NULL DEFAULT (date('now','localtime')),
    date_sortie    TEXT,                          -- renseignée au renvoi
    statut         TEXT NOT NULL DEFAULT 'actif'
                   CHECK (statut IN ('actif','renvoye')),
    role_id        INTEGER NOT NULL REFERENCES role(id)
);
CREATE INDEX idx_personnel_role ON personnel(role_id);

-- =====================================================================
-- 2. CATALOGUE : catégories, sous-catégories, produits
-- =====================================================================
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
    prix          INTEGER NOT NULL CHECK (prix >= 0),        -- en Ariary
    image         TEXT,
    stock_actuel  INTEGER NOT NULL DEFAULT 0 CHECK (stock_actuel >= 0),
    actif         INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
    date_creation TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_produit_nom ON produit(nom);

-- RG007 : un produit peut avoir plusieurs catégories
CREATE TABLE produit_categorie (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id        INTEGER NOT NULL REFERENCES produit(id) ON DELETE CASCADE,
    categorie_id      INTEGER NOT NULL REFERENCES categorie(id),
    sous_categorie_id INTEGER REFERENCES sous_categorie(id)
);
CREATE UNIQUE INDEX ux_produit_categorie
    ON produit_categorie(produit_id, categorie_id, COALESCE(sous_categorie_id, 0));

-- =====================================================================
-- 3. STOCK (entrée / sortie / vente) - RG008, RG013
-- =====================================================================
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
CREATE INDEX idx_mvt_produit ON mouvement_stock(produit_id, date_mouvement);

-- =====================================================================
-- 4. LIVRAISON - RG009, RG010 (Antananarivo uniquement, prix saisi par l'admin)
-- =====================================================================
CREATE TABLE lieu_livraison (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT NOT NULL UNIQUE,                      -- quartier d'Antananarivo
    prix          INTEGER NOT NULL CHECK (prix >= 0),
    actif         INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),   -- "désactiver"
    date_creation TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

-- =====================================================================
-- 5. PANIER (sans compte : identifié par un jeton stocké côté navigateur)
-- =====================================================================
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

-- =====================================================================
-- 6. COMMANDE EN LIGNE (étapes 1 à 3 du paiement)
-- =====================================================================
CREATE TABLE commande (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    numero             TEXT UNIQUE,                          -- CMD-000001 (généré par trigger)
    panier_id          INTEGER REFERENCES panier(id),
    date_commande      TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    lieu_livraison_id  INTEGER NOT NULL REFERENCES lieu_livraison(id),
    frais_livraison    INTEGER NOT NULL CHECK (frais_livraison >= 0),   -- copie du prix au moment T
    total_produits     INTEGER NOT NULL CHECK (total_produits >= 0),
    total              INTEGER NOT NULL CHECK (total >= 0),             -- produits + livraison
    telephone_client   TEXT NOT NULL,                        -- RG002 (obligatoire)
    telephone_contact  TEXT,                                 -- facultatif
    statut_paiement    TEXT NOT NULL DEFAULT 'en_attente'
                       CHECK (statut_paiement IN ('en_attente','paye','echoue')),
    statut             TEXT NOT NULL DEFAULT 'a_venir'
                       CHECK (statut IN ('a_venir','en_cours','expedie'))
);
CREATE INDEX idx_commande_date   ON commande(date_commande);
CREATE INDEX idx_commande_statut ON commande(statut);

CREATE TABLE commande_ligne (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id   INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE,
    produit_id    INTEGER NOT NULL REFERENCES produit(id),
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),       -- copie du prix au moment T
    UNIQUE (commande_id, produit_id)
);

-- =====================================================================
-- 7. TABLES, CRÉNEAUX ET RÉSERVATIONS - RG003, RG004, RG005
-- =====================================================================
CREATE TABLE table_cafe (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    numero    INTEGER NOT NULL UNIQUE,
    capacite  INTEGER CHECK (capacite > 0),
    actif     INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1))
);

CREATE TABLE creneau (                                       -- créneaux fixes de 2h
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    heure_debut TEXT NOT NULL,                               -- 'HH:MM'
    heure_fin   TEXT NOT NULL,
    UNIQUE (heure_debut, heure_fin)
);

CREATE TABLE parametre (                                     -- ex : acompte fixé par l'admin
    cle    TEXT PRIMARY KEY,
    valeur TEXT NOT NULL
);

CREATE TABLE reservation (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    table_id         INTEGER NOT NULL REFERENCES table_cafe(id),
    creneau_id       INTEGER NOT NULL REFERENCES creneau(id),
    date_reservation TEXT NOT NULL,                          -- 'YYYY-MM-DD'
    nom_reservateur  TEXT NOT NULL,
    telephone        TEXT NOT NULL,                          -- RG002
    montant_acompte  INTEGER NOT NULL CHECK (montant_acompte >= 0),  -- copie du paramètre
    statut           TEXT NOT NULL DEFAULT 'en_attente_paiement'
                     CHECK (statut IN ('en_attente_paiement','confirmee','annulee','expiree')),
    date_creation    TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
-- Un même (table, date, créneau) ne peut être pris qu'une fois tant qu'il est actif
CREATE UNIQUE INDEX ux_reservation_slot
    ON reservation(table_id, creneau_id, date_reservation)
    WHERE statut IN ('en_attente_paiement','confirmee');
CREATE INDEX idx_reservation_date ON reservation(date_reservation);

-- =====================================================================
-- 8. PAIEMENT (commande OU réservation, jamais les deux) - RG004
-- =====================================================================
CREATE TABLE mode_paiement (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE                                 -- MVola | Orange Money
);

CREATE TABLE paiement (
    id                    INTEGER PRIMARY KEY AUTOINCREMENT,
    mode_paiement_id      INTEGER NOT NULL REFERENCES mode_paiement(id),
    commande_id           INTEGER REFERENCES commande(id),
    reservation_id        INTEGER REFERENCES reservation(id),
    montant               INTEGER NOT NULL CHECK (montant > 0),
    telephone             TEXT NOT NULL,                     -- numéro mobile money
    reference_transaction TEXT,                              -- retour de l'opérateur
    statut                TEXT NOT NULL DEFAULT 'en_attente'
                          CHECK (statut IN ('en_attente','paye','echoue')),
    date_paiement         TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    CHECK ((commande_id IS NOT NULL) + (reservation_id IS NOT NULL) = 1)
);
CREATE INDEX idx_paiement_commande    ON paiement(commande_id);
CREATE INDEX idx_paiement_reservation ON paiement(reservation_id);

-- =====================================================================
-- 9. SERVICE SUR PLACE (page "gestion paie") - RG015, RG016, RG017
-- =====================================================================
CREATE TABLE service (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    date_service   TEXT NOT NULL,                            -- 'YYYY-MM-DD'
    heure_debut    TEXT NOT NULL,                            -- 'HH:MM'
    heure_fin      TEXT,                                     -- remplie à la fin du service
    table_id       INTEGER NOT NULL REFERENCES table_cafe(id),
    serveur_id     INTEGER NOT NULL REFERENCES personnel(id),
    reservation_id INTEGER REFERENCES reservation(id),       -- si client avec réservation (RG017)
    total          INTEGER NOT NULL DEFAULT 0,
    statut         TEXT NOT NULL DEFAULT 'en_cours'
                   CHECK (statut IN ('en_cours','termine'))
);
CREATE INDEX idx_service_date    ON service(date_service);
CREATE INDEX idx_service_serveur ON service(serveur_id);

CREATE TABLE service_ligne (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id    INTEGER NOT NULL REFERENCES service(id) ON DELETE CASCADE,
    produit_id    INTEGER NOT NULL REFERENCES produit(id),
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    UNIQUE (service_id, produit_id)
);

-- =====================================================================
-- 10. TRIGGERS
-- =====================================================================

-- 10.1 Numéro de commande lisible
CREATE TRIGGER trg_commande_numero AFTER INSERT ON commande
WHEN NEW.numero IS NULL
BEGIN
    UPDATE commande SET numero = 'CMD-' || printf('%06d', NEW.id) WHERE id = NEW.id;
END;

-- 10.2 Tout mouvement met à jour le stock (le CHECK >= 0 bloque le stock négatif)
CREATE TRIGGER trg_mouvement_stock AFTER INSERT ON mouvement_stock
BEGIN
    UPDATE produit
    SET stock_actuel = stock_actuel +
        CASE NEW.type WHEN 'entree' THEN NEW.quantite ELSE -NEW.quantite END
    WHERE id = NEW.produit_id;
END;

-- 10.3 RG008 : paiement validé d'une commande => stock réduit automatiquement
CREATE TRIGGER trg_paiement_commande_paye
AFTER UPDATE OF statut ON paiement
WHEN NEW.statut = 'paye' AND OLD.statut <> 'paye' AND NEW.commande_id IS NOT NULL
BEGIN
    UPDATE commande SET statut_paiement = 'paye' WHERE id = NEW.commande_id;
    INSERT INTO mouvement_stock (produit_id, type, quantite, commande_id, motif)
    SELECT produit_id, 'vente', quantite, NEW.commande_id, 'Vente en ligne'
    FROM commande_ligne WHERE commande_id = NEW.commande_id;
END;

CREATE TRIGGER trg_paiement_commande_echoue
AFTER UPDATE OF statut ON paiement
WHEN NEW.statut = 'echoue' AND NEW.commande_id IS NOT NULL
BEGIN
    UPDATE commande SET statut_paiement = 'echoue' WHERE id = NEW.commande_id;
END;

-- 10.4 Acompte payé => réservation confirmée
CREATE TRIGGER trg_paiement_reservation_paye
AFTER UPDATE OF statut ON paiement
WHEN NEW.statut = 'paye' AND OLD.statut <> 'paye' AND NEW.reservation_id IS NOT NULL
BEGIN
    UPDATE reservation SET statut = 'confirmee' WHERE id = NEW.reservation_id;
END;

-- 10.5 Terminer un service : calcul du total, heure de fin, sortie de stock
CREATE TRIGGER trg_service_termine
AFTER UPDATE OF statut ON service
WHEN NEW.statut = 'termine' AND OLD.statut = 'en_cours'
BEGIN
    UPDATE service
    SET total = COALESCE((SELECT SUM(quantite * prix_unitaire)
                          FROM service_ligne WHERE service_id = NEW.id), 0),
        heure_fin = COALESCE(heure_fin, strftime('%H:%M','now','localtime'))
    WHERE id = NEW.id;

    INSERT INTO mouvement_stock (produit_id, type, quantite, service_id, personnel_id, motif)
    SELECT produit_id, 'vente', quantite, NEW.id, NEW.serveur_id, 'Vente sur place'
    FROM service_ligne WHERE service_id = NEW.id;
END;

-- =====================================================================
-- 11. VUES (dashboard, listes, historique)
-- =====================================================================

-- 11.1 Toutes les lignes vendues (en ligne payé + sur place terminé) : base du dashboard (RG006)
CREATE VIEW v_ventes_lignes AS
SELECT 'en_ligne' AS type_vente, c.id AS vente_id, date(c.date_commande) AS date_vente,
       CAST(strftime('%H', c.date_commande) AS INTEGER) AS heure,
       NULL AS serveur_id, cl.produit_id, cl.quantite, cl.quantite * cl.prix_unitaire AS montant
FROM commande c JOIN commande_ligne cl ON cl.commande_id = c.id
WHERE c.statut_paiement = 'paye'
UNION ALL
SELECT 'sur_place', s.id, s.date_service,
       CAST(substr(s.heure_debut, 1, 2) AS INTEGER),
       s.serveur_id, sl.produit_id, sl.quantite, sl.quantite * sl.prix_unitaire
FROM service s JOIN service_ligne sl ON sl.service_id = s.id
WHERE s.statut = 'termine';

-- 11.2 Best sellers   (ajouter WHERE date_vente BETWEEN :debut AND :fin)
CREATE VIEW v_best_sellers AS
SELECT p.id, p.nom, v.date_vente, SUM(v.quantite) AS quantite_vendue, SUM(v.montant) AS montant
FROM v_ventes_lignes v JOIN produit p ON p.id = v.produit_id
GROUP BY p.id, v.date_vente;

-- 11.3 Employé avec le plus de services
CREATE VIEW v_services_par_employe AS
SELECT pe.id, pe.nom_complet, s.date_service, COUNT(*) AS nb_services
FROM service s JOIN personnel pe ON pe.id = s.serveur_id
WHERE s.statut = 'termine'
GROUP BY pe.id, s.date_service;

-- 11.4 Flux de service par heure
CREATE VIEW v_flux_par_heure AS
SELECT date_service, CAST(substr(heure_debut, 1, 2) AS INTEGER) AS heure, COUNT(*) AS nb_services
FROM service GROUP BY date_service, heure;

-- 11.5 Chiffre d'affaires (hors acompte ; frais de livraison inclus pour l'en ligne)
CREATE VIEW v_chiffre_affaires AS
SELECT 'en_ligne' AS type_vente, date(date_commande) AS date_vente, SUM(total) AS ca
FROM commande WHERE statut_paiement = 'paye' GROUP BY date(date_commande)
UNION ALL
SELECT 'sur_place', date_service, SUM(total)
FROM service WHERE statut = 'termine' GROUP BY date_service;

-- 11.6 Liste des réservations avec statut calculé (à venir / en cours / expiré) - RG014
CREATE VIEW v_reservation_liste AS
SELECT r.id, r.date_reservation, t.numero AS table_numero,
       cr.heure_debut, cr.heure_fin, r.nom_reservateur, r.telephone, r.montant_acompte,
       r.statut AS statut_paiement,
       CASE
         WHEN datetime('now','localtime') < r.date_reservation || ' ' || cr.heure_debut || ':00' THEN 'a_venir'
         WHEN datetime('now','localtime') < r.date_reservation || ' ' || cr.heure_fin   || ':00' THEN 'en_cours'
         ELSE 'expire'
       END AS statut_reservation
FROM reservation r
JOIN table_cafe t ON t.id = r.table_id
JOIN creneau cr   ON cr.id = r.creneau_id
WHERE r.statut = 'confirmee';

-- 11.7 Disponibilité des créneaux pour la page réservation (RG005)
--      usage : SELECT * FROM v_disponibilite WHERE date_reservation = :date;
CREATE VIEW v_disponibilite AS
SELECT d.date_reservation, t.id AS table_id, t.numero AS table_numero,
       cr.id AS creneau_id, cr.heure_debut, cr.heure_fin,
       CASE WHEN EXISTS (
            SELECT 1 FROM reservation r
            WHERE r.table_id = t.id AND r.creneau_id = cr.id
              AND r.date_reservation = d.date_reservation
              AND r.statut IN ('en_attente_paiement','confirmee')
       ) THEN 0 ELSE 1 END AS disponible
FROM (SELECT DISTINCT date_reservation FROM reservation
      UNION SELECT date('now','localtime')) d
CROSS JOIN table_cafe t CROSS JOIN creneau cr
WHERE t.actif = 1;
-- NB : pour une date absente de la table, remplacez la sous-requête d par SELECT :date AS date_reservation.

-- 11.8 Historique de vente unifié (en ligne / sur place)
CREATE VIEW v_historique_vente AS
SELECT 'en_ligne' AS type_vente, c.id AS vente_id, c.numero AS numero,
       c.date_commande AS date_vente, c.total,
       l.nom AS lieu_livraison, NULL AS table_numero, NULL AS serveur, NULL AS heure_fin
FROM commande c JOIN lieu_livraison l ON l.id = c.lieu_livraison_id
WHERE c.statut_paiement = 'paye'
UNION ALL
SELECT 'sur_place', s.id, 'SRV-' || printf('%06d', s.id),
       s.date_service || ' ' || s.heure_debut, s.total,
       NULL, t.numero, pe.nom_complet, s.heure_fin
FROM service s
JOIN table_cafe t ON t.id = s.table_id
JOIN personnel pe ON pe.id = s.serveur_id
WHERE s.statut = 'termine';

-- =====================================================================
-- 12. DONNÉES DE BASE
-- =====================================================================
INSERT INTO role (nom) VALUES ('admin'), ('inventoriste'), ('serveur');
INSERT INTO mode_paiement (nom) VALUES ('MVola'), ('Orange Money');
INSERT INTO parametre (cle, valeur) VALUES ('acompte_reservation', '10000');
INSERT INTO creneau (heure_debut, heure_fin) VALUES
    ('08:00','10:00'), ('10:00','12:00'), ('12:00','14:00'),
    ('14:00','16:00'), ('16:00','18:00'), ('18:00','20:00');