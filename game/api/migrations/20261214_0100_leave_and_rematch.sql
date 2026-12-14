-- Quitter une partie, et relancer une partie finie.
--
-- Les parties sont modifiées avant les joueurs : c'est l'ordre dans lequel le
-- serveur les utilise, la migration ne peut donc pas se bloquer avec un coup.

-- Partie créée par « Relancer ». UNIQUE : une partie est la relance d'une seule
-- autre ; cette contrainte sert aussi d'index pour retrouver l'ancienne partie.
ALTER TABLE games
    ADD COLUMN next_game_id BIGINT UNIQUE REFERENCES games (id) ON DELETE SET NULL,
    ADD CONSTRAINT games_rematch_when_finished CHECK (next_game_id IS NULL OR status = 'finished');

-- Un joueur qui part garde sa ligne, car l'historique (actions) la cite.
-- Parti de la salle d'attente, il rend sa place et son nom : plusieurs NULL sont
-- permis dans les contraintes UNIQUE (game_id, seat) et (game_id, name_key).
ALTER TABLE players
    ADD COLUMN left_at TIMESTAMPTZ,
    ALTER COLUMN seat DROP NOT NULL,
    ALTER COLUMN name_key DROP NOT NULL,
    -- Seul un joueur parti, et jamais classé, peut être sans place ni nom réservé.
    ADD CONSTRAINT players_seat_released CHECK (
        (seat IS NULL) = (name_key IS NULL)
        AND (seat IS NOT NULL OR (left_at IS NOT NULL AND rank IS NULL))
    );
