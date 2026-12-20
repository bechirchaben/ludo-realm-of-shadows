-- Tour Nocturne (étape 5a, règle 30) : 5 tours complets de jour, puis 2 de nuit, en
-- boucle. La partie retient le numéro du tour complet en cours, sa phase (jour ou
-- nuit) et la place qui l'a ouvert : quand la main repasse par cette place, un
-- nouveau tour complet commence (voir RoundClock et TurnCycle).
-- Ne pas écrire BEGIN ni COMMIT : bin/migrate.php ouvre déjà une transaction.

ALTER TABLE games
    -- Numéro du tour complet en cours, 1 au lancement.
    ADD COLUMN clock_round      INTEGER     CHECK (clock_round >= 1),
    ADD COLUMN clock_phase      VARCHAR(5)  CHECK (clock_phase IN ('day', 'night')),
    -- Place qui a ouvert le tour complet en cours.
    ADD COLUMN clock_first_seat SMALLINT    CHECK (clock_first_seat BETWEEN 1 AND 4);

-- Parties déjà en cours : elles commencent leur compte au tour complet 1, de jour,
-- ouvert par le joueur qui a la main.
UPDATE games
SET clock_round = 1, clock_phase = 'day', clock_first_seat = turn_seat
WHERE turn_seat IS NOT NULL;

ALTER TABLE games
    -- Le compte existe si, et seulement si, un tour est en cours (partie en cours).
    ADD CONSTRAINT games_clock_when_playing CHECK (
        (turn_seat IS NULL) = (clock_round IS NULL)
        AND (clock_round IS NULL) = (clock_phase IS NULL)
        AND (clock_round IS NULL) = (clock_first_seat IS NULL)
    ),
    -- La phase suit le numéro du tour complet : dans chaque cycle de 7, les 5
    -- premiers de jour, les 2 derniers de nuit (GameRules::DAY_ROUNDS et NIGHT_ROUNDS).
    ADD CONSTRAINT games_clock_phase_matches_round CHECK (
        clock_round IS NULL
        OR clock_phase = CASE WHEN (clock_round - 1) % 7 < 5 THEN 'day' ELSE 'night' END
    );
