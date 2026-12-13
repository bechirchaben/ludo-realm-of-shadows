-- Historique d'une partie : une ligne par événement, jamais modifiée.
-- Il sert aux animations (événements récents) et, plus tard, au rejeu.

CREATE TABLE actions (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    game_id    BIGINT      NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    player_id  BIGINT      NOT NULL REFERENCES players (id) ON DELETE CASCADE,
    -- Pas de liste fermée : les cartes et capacités ajouteront des types.
    type       VARCHAR(30) NOT NULL,
    -- Version de la partie obtenue après cet événement.
    version    INTEGER     NOT NULL CHECK (version >= 1),
    data       JSONB       NOT NULL DEFAULT '{}' CHECK (jsonb_typeof(data) = 'object'),
    -- Vrai quand le serveur a agi seul (temps écoulé, début, fin).
    automatic  BOOLEAN     NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Lecture des événements d'une partie après une version, dans l'ordre.
CREATE INDEX actions_game_version ON actions (game_id, version, id);

-- Suppression d'un joueur : PostgreSQL doit retrouver ses lignes.
CREATE INDEX actions_player ON actions (player_id);
