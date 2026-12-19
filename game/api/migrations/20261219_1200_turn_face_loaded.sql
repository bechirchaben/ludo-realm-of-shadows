-- Dé pipé et trot du Cheval : quand la face à jouer vient d'un Dé pipé, le Cheval
-- avance exactement du chiffre choisi, sans trotter. Le lancer (étape « roll ») et
-- le déplacement (étape « move ») sont deux demandes : le tour doit retenir, entre
-- les deux, d'où vient la face. turn_loaded_face, lui, garde son sens : la face
-- choisie pour le PROCHAIN lancer.
-- Ne pas écrire BEGIN ni COMMIT : bin/migrate.php ouvre déjà une transaction.

-- Parties en cours : la valeur par défaut (false) les laisse trotter comme avant,
-- aucune ligne n'est modifiée.
ALTER TABLE games
    ADD COLUMN turn_face_loaded BOOLEAN NOT NULL DEFAULT false,
    -- Seulement pendant un tour, avec une face à jouer (étape « move »).
    ADD CONSTRAINT games_face_loaded_when_moving CHECK (
        NOT turn_face_loaded OR (turn_seat IS NOT NULL AND turn_face IS NOT NULL)
    );
