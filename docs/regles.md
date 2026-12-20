# Règles du jeu

Ce fichier décrit **les règles appliquées par le serveur aujourd'hui**, en français simple. Il grandit à chaque étape.
Le détail technique est dans `docs/api.md`. Point de départ : les règles officielles de l'équipe (PDF) et les réponses
proposées dans le document « Règles du jeu : décisions à trancher » (numéros D1 à D46), **à valider par les 3 membres**.

| Étape | Contenu | État |
|---|---|---|
| 0 | Petits chevaux classiques | Fait |
| 1 | Traits des héros, blocage, relance après une capture | Fait (15/12/2026) |
| 2 | Pouvoirs des héros (un par tour) | Fait (17/12/2026) |
| 3 | Cartes Jour, Vol à la tire du Voleur | Fait (18/12/2026) |
| 4 | Pièges (cartes Fosse piégée et Case à pics) | Fait (18/12/2026) |
| 5a | Tour Nocturne : la nuit, ce qu'on voit, le Voleur | Fait (20/12/2026) |
| 5b | Paquet Sombre, carte Éclipse, pièges de la nuit | À faire |

## Le but

De 2 à 4 joueurs. Chacun dirige 4 héros : Cheval, Chevalier, Mage, Voleur. Le premier qui amène ses 4 héros au centre gagne ;
les autres continuent pour le classement.

## Le tour

1. On lance le dé, puis on déplace un de ses héros. On a 60 secondes pour tout le tour.
2. Il faut un **6** pour sortir un héros de l'écurie.
3. Après un **6**, on relance. Au troisième 6 de suite, le tour s'arrête, mais les déplacements déjà faits sont gardés.
4. Si aucun héros ne peut bouger, la main passe.

## Capture

- Finir son déplacement sur un adversaire le renvoie à l'écurie, **et on relance le dé**. Un 6 qui capture ne donne qu'une
  seule relance.
- Pas de capture sur les cases à étoile, sur les cases de départ, ni dans un couloir.

## Blocage

- Deux héros d'un même joueur sur la même case du circuit forment un **blocage**, même sur une étoile ou un départ.
- Les adversaires ne peuvent ni s'y arrêter, ni passer au travers, ni sortir de l'écurie s'il est sur leur départ.
- Celui à qui il appartient peut passer au travers. Il ne peut pas y mettre un troisième héros.

## Traits des héros

Un trait agit tout seul, sans rien faire.

| Héros | Trait |
|---|---|
| **Cheval** | *Trot* : avec un 1, un 3 ou un 5 **tiré au dé**, il avance d'une case de plus sur le circuit (pas avec une face choisie par un Dé pipé). Si cette case de plus est impossible (blocage adverse, deux de vos héros déjà dessus, ou entrée du couloir), il avance normalement |
| **Chevalier** | *Armure lourde* : il n'est capturé que par un déplacement fait avec un **6**. Avec une autre face, l'adversaire s'arrête à côté de lui, sur la même case, et le Chevalier n'est pas capturé |
| **Mage** | *Protection arcanique* : posé sur une étoile ou un départ, il protège ses héros à 3 cases ou moins (lui compris) contre les pouvoirs adverses. Pas contre une capture normale |
| **Voleur** | *Marche ombragée* : les pièges ne lui font rien (il ne les déclenche pas). La partie « Tour Nocturne » arrive à l'étape 5 |

## Pouvoirs des héros

On choisit quand l'utiliser. **Un seul pouvoir par tour**, et seulement avec un héros qui est sur le circuit (ni à l'écurie,
ni dans le couloir). La distance se compte en cases du circuit, dans le sens le plus court.

| Héros | Pouvoir | Quand |
|---|---|---|
| **Cheval** | *Saut d'obstacle* : il passe par-dessus le premier blocage adverse de son chemin. Il ne peut pas s'arrêter dessus | En le déplaçant, seulement si un blocage l'empêche de jouer |
| **Chevalier** | *Coup de bouclier* : il repousse de 3 cases un adversaire juste à côté de lui (devant ou derrière). Si le repoussé tombe sur quelqu'un, il le capture, comme s'il y était arrivé normalement (sauf sur une étoile ou un départ, et sauf un Chevalier, protégé par son armure) | Avant de lancer le dé |
| **Mage** | *Échange téléporté* : il échange sa place avec un héros (allié ou adverse) à 10 cases ou moins, pas sur sa propre case. Personne n'est capturé | Avant de lancer le dé |
| **Voleur** | *Vol à la tire* : il prend une carte au hasard à un adversaire dont un héros est à 4 cases ou moins de lui (hors étoile ou départ, hors protection du Mage). Si votre main est pleine (4 cartes), vous voyez la carte volée et vous choisissez : la jeter, ou la garder en jetant une de vos cartes | Avant de lancer le dé |

**Recharge** (20/12/2026, décision de Florian) : après usage, le pouvoir revient au bout de **3** de vos tours pour le
Mage et le Voleur, **2** pour le Chevalier ; le Cheval n'a pas de recharge. La tuile du héros s'assombrit avec un
compteur (3, 2, 1, puis de nouveau disponible). Un tour sauté (Fosse) fait baisser le compteur, le tour en plus d'un
Sprint double non. Tout le monde voit les compteurs.

On ne peut pas viser un adversaire posé sur une étoile ou un départ, ni un adversaire protégé par son Mage. Un héros repoussé
ne recule jamais derrière sa case de départ. Un échange est impossible s'il ferait passer l'un des deux derrière sa case
de départ ou plus loin que la case devant son couloir, ou s'il mettait un troisième héros d'un même joueur sur une case.

## Cartes Jour

- Au début de la partie, chacun reçoit **2 cartes**. Au début de **chacun de vos tours**, vous piochez **1 carte**
  automatiquement. **Capturer** un héros adverse en le déplaçant fait piocher **1 carte en plus**.
- **4 cartes au plus** en main : avec 4 cartes, on ne pioche pas.
- Quand un joueur a rentré ses 4 héros (ou quitte la partie), ses cartes vont dans la défausse : elles reviennent en jeu.
- Vos cartes sont **secrètes** : les autres voient seulement combien vous en avez.
- **Une carte par tour**, avant de lancer le dé (en plus de votre pouvoir). Elle part ensuite à la défausse ; quand le
  paquet est vide, la défausse est mélangée.

| Carte | Effet |
|---|---|
| **Dé pipé** (×3) | Vous choisissez le résultat de votre prochain lancer (1 à 6). Un 6 choisi ne donne pas de relance. Le Cheval ne trotte pas : il avance exactement du chiffre choisi. Il annule un Lancer maudit |
| **Sprint double** (×2) | À la fin de ce tour, vous rejouez un tour complet (pioche comprise, 60 s neuves). Pas pendant ce tour en plus |
| **Lancer maudit** (×3) | Le prochain lancer d'un adversaire est divisé par 2 (arrondi en dessous, au moins 1 : un 6 devient 3) |
| **Poussée de force** (×3) | Un héros adverse, n'importe où, recule de 2 cases. Comme le Coup de bouclier : s'il tombe sur quelqu'un, il le capture (sauf étoile ou départ, sauf Chevalier) |

Pas de Poussée de force sur un héros posé sur une étoile ou un départ, ni sur un héros protégé par son Mage.

## Pièges

Deux cartes du paquet Jour (décisions de Florian du 18/12/2026) se **posent sur le plateau** au lieu d'agir tout de suite :

| Carte | Effet quand un adversaire s'arrête dessus |
|---|---|
| **Fosse piégée** (×2) | Son tour s'arrête tout de suite (pas de relance, même avec un 6 ou une capture) **et son prochain tour est sauté** |
| **Case à pics** (×2) | Son héros recule de **5 cases** (jamais derrière sa case de départ), sans capturer personne. S'il avait gagné une relance, il la garde |

- **Poser** : comme une carte (une par tour, avant de lancer), en choisissant une case du circuit **vide**, qui n'est ni
  une étoile ni un départ, et où vous n'avez pas déjà un piège. La carte quitte votre main et reste sur le plateau.
- **Secret** : seul celui qui l'a posé voit son piège. Si un autre joueur a déjà caché un piège sur la case choisie, la
  pose est refusée (« un piège est déjà caché ici ») : il faut choisir une autre case.
- **Qui tombe dedans** : seulement un **adversaire** de celui qui l'a posé, qui **s'arrête pile** sur la case à la fin
  d'un déplacement fait avec le dé. Passer dessus, y être repoussé ou y arriver par un Échange ne fait rien.
- **Le Voleur** ne déclenche pas les pièges : le piège reste en place, et reste secret.
- La Protection du Mage ne protège pas des pièges ; le Saut du Cheval ne sert pas pour eux.
- Un piège qui fonctionne disparaît et sa carte va dans la défausse. Tout le monde voit alors ce qui s'est passé. Si
  celui qui l'a posé quitte la partie ou a rentré ses 4 héros, ses pièges disparaissent aussi.
- Le paquet passe à **15 cartes**.

## Tour Nocturne

Décisions de Florian (19/12/2026), **à valider par Bach et @OTCHO00**.

- **Rythme** : 5 tours complets de jour, puis 2 tours complets de nuit, et ainsi de suite. Un tour complet est fini quand
  chaque joueur encore en jeu a joué une fois (un tour sauté par une Fosse compte ; le tour en plus d'un Sprint double ne
  compte pas). Le passage du jour à la nuit, et retour, est annoncé à tout le monde. Un compteur dit dans combien de tours
  la nuit arrive, ou combien de tours de nuit il reste.
- **Ce qu'on voit la nuit** : le plateau devient sombre avec des chemins néon. Chacun ne voit **que ses propres héros**
  sur le circuit et dans les couloirs. On voit toujours les écuries et les arrivées de tout le monde, les lancers de dé,
  les cartes jouées et le nombre de cartes en main. On ne sait pas quel héros un adversaire a déplacé (« Bob déplace un
  héros. »). Le serveur n'envoie jamais ce qui est caché.
- **Blocages** : la nuit, un blocage adverse **ne bloque pas** : on peut le traverser et s'y arrêter.
- **Capture surprise** : si votre héros s'arrête sur une case où se cache un adversaire, il le capture comme de jour (sauf
  sur une étoile ou un départ, sauf l'armure du Chevalier). Le bouton ne l'annonce pas à l'avance : on le découvre après.
- **Pouvoirs et cartes qui visent un héros adverse** : impossibles la nuit (Poussée de force, Vol à la tire, Échange avec
  un adversaire). L'Échange avec un de vos héros reste permis, comme le Lancer maudit (il vise un joueur).
- **Coup de bouclier à l'aveugle** : la nuit, le Chevalier peut toujours frapper, **devant ou derrière** (au choix). S'il
  y a un héros adverse non protégé sur la case, il recule de 3 cases comme de jour (s'il y en a plusieurs, un seul, tiré
  au hasard). Un héros protégé (étoile, départ, Protection du Mage) n'est pas repoussé. Le coup compte comme le pouvoir
  du tour, même dans le vide. **Celui qui frappe ne sait jamais** s'il a touché, raté ou frappé un héros protégé ; seul le
  joueur repoussé le sait. (Si le repoussé capture quelqu'un en retombant, le héros capturé retourne à son écurie, qui
  reste visible : un joueur attentif peut le deviner.)
- **Voleur** : la nuit, sur le circuit, il avance de **2 cases de plus** à chaque déplacement, si c'est possible (sinon,
  normalement). La face reste celle du dé (un 4 qui avance de 6 ne perce pas l'armure). Pas de bonus avec un Dé pipé,
  comme le trot du Cheval.
- **Pièges** : ils marchent comme de jour. Vous pouvez poser un piège sur une case où se cache peut-être un adversaire
  (vous ne le voyez pas).
- Tout le reste ne change pas : dé, 6, sortie, armure, étoiles, Protection du Mage, Dé pipé, Sprint double, minuteur de 60 s.

## Arrivée

Comme aux petits chevaux : il faut le nombre exact pour entrer dans le couloir, sinon le héros recule de ce qui est en trop.
Dans le couloir, on avance case par case avec un 2, un 3, un 4, un 5 et enfin un 6.
