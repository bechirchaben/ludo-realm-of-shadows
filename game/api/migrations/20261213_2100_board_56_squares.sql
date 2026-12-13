-- Le circuit passe de 52 à 56 cases : une case d'angle de plus par camp.
-- progress : NULL : écurie · 0 à 54 : circuit · 55 à 59 : couloir · 60 : arrivé.
--
-- L'historique (table actions) n'est pas converti : les positions des anciens
-- déplacements (from, to) suivent toujours le plateau de 52 cases.

-- Retirer la contrainte d'abord : l'arrivée (60) dépasse l'ancien maximum. Cette
-- commande bloque aussi la table : aucun coup ne peut s'intercaler.
ALTER TABLE pawns DROP CONSTRAINT pawns_progress_check;

-- Chaque personnage reste sur la même case du plateau : il gagne 1 par case
-- d'angle déjà dépassée (les nouvelles cases 5, 19, 33 et 47). La division entre
-- entiers est arrondie vers le bas ; à l'écurie, NULL reste NULL.
UPDATE pawns SET progress = progress + (progress + 8) / 13;

ALTER TABLE pawns ADD CONSTRAINT pawns_progress_check CHECK (progress BETWEEN 0 AND 60);
