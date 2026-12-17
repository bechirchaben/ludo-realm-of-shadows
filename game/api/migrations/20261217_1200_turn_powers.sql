-- Pouvoirs des héros : le tour retient s'il y a déjà eu un lancer (le Coup de
-- bouclier et l'Échange se jouent avant le premier) et si le pouvoir du tour a
-- déjà servi (un seul par tour, Saut du Cheval compris).
-- Ne pas écrire BEGIN ni COMMIT : bin/migrate.php ouvre déjà une transaction.

ALTER TABLE games
    ADD COLUMN turn_rolled     BOOLEAN NOT NULL DEFAULT false,
    ADD COLUMN turn_power_used BOOLEAN NOT NULL DEFAULT false,
    -- Sans tour en cours, rien à retenir.
    ADD CONSTRAINT games_turn_flags_when_playing CHECK (
        turn_seat IS NOT NULL OR NOT (turn_rolled OR turn_power_used)
    );

-- Parties en cours : on ne sait pas si le joueur qui a la main a déjà lancé le
-- dé. Par prudence, on fait comme si : aucun Coup de bouclier ni Échange pendant
-- ce tour-là (le Saut reste possible). Le tour suivant repart normalement.
UPDATE games SET turn_rolled = true WHERE turn_seat IS NOT NULL;
