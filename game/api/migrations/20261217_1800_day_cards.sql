-- Cartes Jour (étape 3) : le Paquet Jour et sa défausse, la main de chaque joueur,
-- le Lancer maudit qui l'attend, et ce que le tour retient des cartes. Le paquet
-- et les mains sont secrets : l'API n'envoie à chacun que sa propre main et le
-- nombre de cartes des autres (voir GameView).
-- Ne pas écrire BEGIN ni COMMIT : bin/migrate.php ouvre déjà une transaction.

ALTER TABLE games
    -- Listes de noms de cartes (JSON). Paquet : la carte du dessus en premier.
    -- NULL tant que la partie n'est pas lancée.
    ADD COLUMN deck                JSONB,
    ADD COLUMN discard             JSONB,
    ADD COLUMN turn_card_played    BOOLEAN  NOT NULL DEFAULT false,
    -- Face choisie par un Dé pipé pour le prochain lancer du tour.
    ADD COLUMN turn_loaded_face    SMALLINT CHECK (turn_loaded_face BETWEEN 1 AND 6),
    -- Ce tour est le tour en plus d'un Sprint double.
    ADD COLUMN turn_bonus          BOOLEAN  NOT NULL DEFAULT false,
    -- Un Sprint double a été joué pendant ce tour.
    ADD COLUMN turn_sprint_pending BOOLEAN  NOT NULL DEFAULT false;

-- Parties déjà lancées : personne n'a de carte, et les 11 cartes (la liste de
-- GameRules::DAY_DECK) sont dans la défausse. À la première pioche, au début du
-- tour suivant, le paquet est vide : le serveur mélange la défausse (random_int),
-- comme le dit la règle 16. Aucun tirage n'est donc fait ici.
UPDATE games
SET deck = '[]',
    discard = '["loadedDice", "loadedDice", "loadedDice", "doubleSprint", "doubleSprint",
                "cursedRoll", "cursedRoll", "cursedRoll", "forcePush", "forcePush", "forcePush"]'
WHERE status <> 'waiting';

ALTER TABLE games
    -- Le paquet existe dès que la partie est lancée.
    ADD CONSTRAINT games_deck_when_started CHECK (
        (status = 'waiting') = (deck IS NULL)
        AND (deck IS NULL) = (discard IS NULL)
        AND (deck IS NULL OR (jsonb_typeof(deck) = 'array' AND jsonb_typeof(discard) = 'array'))
    ),
    -- Sans tour en cours, rien à retenir.
    ADD CONSTRAINT games_card_flags_when_playing CHECK (
        turn_seat IS NOT NULL
        OR NOT (turn_card_played OR turn_bonus OR turn_sprint_pending OR turn_loaded_face IS NOT NULL)
    );

ALTER TABLE players
    -- Cartes en main, dans l'ordre où elles ont été reçues : 4 au plus.
    ADD COLUMN hand   JSONB   NOT NULL DEFAULT '[]' CHECK (
        CASE WHEN jsonb_typeof(hand) = 'array' THEN jsonb_array_length(hand) <= 4 ELSE false END
    ),
    -- Un Lancer maudit attend son prochain lancer.
    ADD COLUMN cursed BOOLEAN NOT NULL DEFAULT false;

-- Historique : les informations cachées d'un événement sont rangées à part.
-- { "fields": champs montrés seulement aux joueurs de « readers » (null pour les
-- autres), "readers": identifiants de ces joueurs, "replay": données gardées pour
-- le rejeu et jamais envoyées (ordre du paquet mélangé) }.
ALTER TABLE actions
    ADD COLUMN secret JSONB NOT NULL DEFAULT '{}' CHECK (jsonb_typeof(secret) = 'object');
