-- Recharge des pouvoirs (règle 38) et Vol à la main pleine (règle 39).
-- Recharge : nombre de tours de son joueur avant qu'un personnage puisse réutiliser
-- son pouvoir. Au plus : Cheval 0, Chevalier 2, Mage 3, Voleur 3
-- (GameRules::POWER_COOLDOWNS ; changer ces valeurs demande une nouvelle migration).
-- Vol à la main pleine : la carte volée attend le choix du Voleur, pendant « roll »,
-- après son pouvoir et avant son premier lancer. On retient aussi le volé, seul
-- autre joueur à connaître la carte.
-- Ne pas écrire BEGIN ni COMMIT : bin/migrate.php ouvre déjà une transaction.

-- Parties déjà commencées : les valeurs par défaut (0, et aucun choix en attente)
-- suffisent, aucune ligne n'est modifiée.
ALTER TABLE pawns
    ADD COLUMN cooldown SMALLINT NOT NULL DEFAULT 0,
    ADD CONSTRAINT pawns_cooldown_range CHECK (
        cooldown BETWEEN 0 AND CASE pawn WHEN 0 THEN 0 WHEN 1 THEN 2 ELSE 3 END
    );

ALTER TABLE games
    ADD COLUMN turn_steal_card   VARCHAR(20) CHECK (
        turn_steal_card IN ('loadedDice', 'doubleSprint', 'cursedRoll', 'forcePush', 'pitTrap', 'spikeTrap')
    ),
    ADD COLUMN turn_steal_victim BIGINT,
    -- La carte et le volé vont ensemble, seulement pendant « roll », après le Vol
    -- (pouvoir du tour utilisé) et avant le premier lancer. La main pleine (4 cartes)
    -- est dans la table players : une contrainte CHECK ne peut pas la lire, le moteur
    -- la garantit (Steal::take).
    ADD CONSTRAINT games_steal_choice_when_rolling CHECK (
        (turn_steal_card IS NULL) = (turn_steal_victim IS NULL)
        AND (
            turn_steal_card IS NULL
            OR (turn_seat IS NOT NULL AND turn_step = 'roll' AND turn_power_used AND NOT turn_rolled)
        )
    );
