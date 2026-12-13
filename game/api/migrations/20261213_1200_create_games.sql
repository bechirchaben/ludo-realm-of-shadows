-- Parties, joueurs et personnages.
-- Ne pas écrire BEGIN ni COMMIT : bin/migrate.php ouvre déjà une transaction.

CREATE TABLE games (
    id               BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- Code à donner aux autres joueurs (sans I, O, 0, 1, faciles à confondre).
    code             CHAR(6)     NOT NULL UNIQUE CHECK (code ~ '^[A-HJ-NP-Z2-9]{6}$'),
    status           VARCHAR(20) NOT NULL DEFAULT 'waiting'
                                 CHECK (status IN ('waiting', 'playing', 'finished')),
    -- Augmente de 1 à chaque changement : sert au verrouillage optimiste.
    version          INTEGER     NOT NULL DEFAULT 1 CHECK (version >= 1),

    -- Tour en cours (tout est NULL quand la partie n'est pas en cours).
    turn_seat        SMALLINT    CHECK (turn_seat BETWEEN 1 AND 4),
    turn_step        VARCHAR(20) CHECK (turn_step IN ('roll', 'move')),
    turn_face        SMALLINT    CHECK (turn_face BETWEEN 1 AND 6),
    turn_sixes       SMALLINT    NOT NULL DEFAULT 0 CHECK (turn_sixes BETWEEN 0 AND 2),
    -- Fin du tour, en millisecondes depuis le 1er janvier 1970.
    turn_deadline_ms BIGINT,

    last_roll_seat   SMALLINT    CHECK (last_roll_seat BETWEEN 1 AND 4),
    last_roll_face   SMALLINT    CHECK (last_roll_face BETWEEN 1 AND 6),

    created_at       TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at       TIMESTAMPTZ NOT NULL DEFAULT now(),

    -- Un tour existe si, et seulement si, la partie est en cours.
    CONSTRAINT games_turn_when_playing CHECK (
        (status = 'playing') = (turn_seat IS NOT NULL)
        AND (turn_seat IS NULL) = (turn_step IS NULL)
        AND (turn_seat IS NULL) = (turn_deadline_ms IS NULL)
    ),
    -- Une face à jouer existe seulement pendant l'étape « move ».
    CONSTRAINT games_face_when_moving CHECK (
        (turn_step IS NOT DISTINCT FROM 'move') = (turn_face IS NOT NULL)
    ),
    CONSTRAINT games_last_roll_complete CHECK (
        (last_roll_seat IS NULL) = (last_roll_face IS NULL)
    )
);

CREATE TABLE players (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    game_id    BIGINT      NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    seat       SMALLINT    NOT NULL CHECK (seat BETWEEN 1 AND 4),
    name       VARCHAR(20) NOT NULL CHECK (char_length(name) >= 2),
    -- Nom en minuscules : deux noms qui ne diffèrent que par les majuscules sont refusés.
    name_key   VARCHAR(80) NOT NULL,
    -- Empreinte SHA-256 du jeton : le jeton lui-même n'est jamais enregistré.
    token_hash CHAR(64)    NOT NULL UNIQUE CHECK (token_hash ~ '^[0-9a-f]{64}$'),
    rank       SMALLINT    CHECK (rank BETWEEN 1 AND 4),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),

    -- Avec seat entre 1 et 4, ces contraintes interdisent un 5e joueur.
    -- Elles servent aussi d'index pour retrouver les joueurs d'une partie.
    UNIQUE (game_id, seat),
    UNIQUE (game_id, name_key),
    UNIQUE (game_id, rank)
);

CREATE TABLE pawns (
    player_id BIGINT   NOT NULL REFERENCES players (id) ON DELETE CASCADE,
    pawn      SMALLINT NOT NULL CHECK (pawn BETWEEN 0 AND 3),
    -- NULL : écurie · 0 à 50 : circuit · 51 à 55 : couloir · 56 : arrivé.
    progress  SMALLINT CHECK (progress BETWEEN 0 AND 56),

    PRIMARY KEY (player_id, pawn)
);
