-- Pièges (étape 4) : les pièges posés sur le plateau, et le tour sauté du joueur
-- tombé dans une Fosse piégée. Les pièges sont secrets : l'API n'envoie à chacun
-- que les siens (voir GameView).
-- Ne pas écrire BEGIN ni COMMIT : bin/migrate.php ouvre déjà une transaction.

-- Pièges posés, dans l'ordre de pose : [{"ownerId": 3, "card": "pitTrap", "square": 17}].
-- Les parties déjà lancées gardent leurs 11 cartes, sans piège : la valeur par
-- défaut ('[]') leur suffit, aucune ligne n'est modifiée.
ALTER TABLE games
    ADD COLUMN traps JSONB NOT NULL DEFAULT '[]';

ALTER TABLE games
    -- Une liste de 4 pièges au plus (le paquet a 2 Fosses piégées et 2 Cases à
    -- pics). Chaque piège est un objet qui a au moins : ownerId entier, card
    -- « pitTrap » ou « spikeTrap », square entier de 0 à 55. Le filtre
    -- cherche un piège qui ne respecte pas cela : s'il en trouve un, la ligne est refusée.
    ADD CONSTRAINT games_traps_valid CHECK (
        CASE WHEN jsonb_typeof(traps) = 'array' THEN
            jsonb_array_length(traps) <= 4
            AND NOT jsonb_path_exists(traps, '$[*] ? (@.type() != "object"
                || !(exists(@.ownerId) && exists(@.card) && exists(@.square))
                || !(@.ownerId.type() == "number" && @.ownerId == @.ownerId.floor())
                || !(@.card.type() == "string" && (@.card == "pitTrap" || @.card == "spikeTrap"))
                || !(@.square.type() == "number" && @.square == @.square.floor() && @.square >= 0 && @.square <= 55))')
        ELSE false END
    ),
    -- Pas de piège avant le lancement de la partie.
    ADD CONSTRAINT games_no_traps_while_waiting CHECK (status <> 'waiting' OR traps = '[]');

ALTER TABLE players
    -- Tombé dans une Fosse piégée : son prochain tour sera sauté.
    ADD COLUMN skip_next BOOLEAN NOT NULL DEFAULT false;
