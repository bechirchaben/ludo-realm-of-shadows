# Identité du studio et charte graphique

> Responsable : @Florian-lu. Statut : **proposition à valider en équipe** (les points ouverts sont listés à la fin).
> Sert de base aux maquettes, aux tokens de `framework-sass` et au dossier de rendu.

## 1. Le studio et le jeu

| Élément | Proposition |
|---|---|
| Nom du studio | **À choisir en équipe.** Idées : *Studio Minuit*, *Lanterne*, *Ombre & Dé* |
| Nom du jeu | Ludo: Realm of Shadows |
| Public visé | 15–30 ans, joueurs occasionnels qui connaissent le Ludo, en ligne entre amis, sur ordinateur et sur mobile (proposition du cahier des charges) |
| Durée cible d'une partie | 20 à 30 minutes (proposition du cahier des charges, à mesurer pendant les tests de jeu) |
| Ton | Mystérieux mais accessible : l'ambiance d'un conte de nuit, sans jamais gêner la lisibilité du jeu |

## 2. Univers visuel : « Clair de lune »

Indigo profond et lueurs froides. Deux choses distinctes utilisent les couleurs « nuit » :

| | Ce que c'est | Qui le déclenche |
|---|---|---|
| **Thème clair / sombre du site** | Un réglage d'affichage, comme sur tout site (exigé pour `framework-sass`) | L'appareil du joueur (`prefers-color-scheme`), plus tard une option |
| **Tour Nocturne** | Un **événement de jeu** : le plateau devient sombre, chemins néon (règle 6.1) ; chaque joueur ne voit plus que ses propres personnages, les pièges sont cachés | Le serveur, tous les 5 tours complets (ou la carte « Éclipse »), pendant 2 tours |

Les couleurs « nuit » des tableaux ci-dessous servent aux deux. Le Tour Nocturne ajoute en plus
les chemins néon et masque ce que le serveur n'envoie pas (pions adverses, pièges).

## 3. Couleurs

Les rapports de contraste sont calculés selon WCAG 2.1. Minimum visé : **4,5:1 pour le texte**,
**3:1 pour les éléments graphiques utiles** (pions, cases, icônes, focus).

### 3.1 Interface

| Rôle | Jour (clair) | Nuit (sombre) | Contraste jour / nuit |
|---|---|---|---|
| Fond de page | `#E9E7F5` | `#0E0C1F` | — |
| Surface (panneaux, cases du chemin) | `#FFFFFF` | `#1B1838` | — |
| Texte principal | `#1A1733` | `#ECEAFB` | 14,2 / 16,2 sur le fond |
| Texte secondaire | `#59547A` | `#A9A3D1` | 5,8 / 8,1 sur le fond |
| Bordure décorative | `#C9C4E3` | `#3A3670` | décorative, pas de minimum |
| Bouton principal (fond) | `#5B4BC4` | `#C9BBFF` | — |
| Bouton principal (texte) | `#FFFFFF` | `#0E0C1F` | 6,5 / 11,0 |
| Contour de focus | `#000000` | `#FFFFFF` | 12,8:1 au moins sur tous les fonds (choix de Florian, 28/12/2026) |

**Pendant une partie, l'écran prend la couleur du joueur** (demande de Florian, 13/12/2026) : le fond de page est
teinté et l'en-tête porte la couleur du camp, avec « Vous êtes Rouge » et l'anneau à motif. L'accueil reste neutre.
En thème clair, la couleur de l'en-tête est foncée de 15 % : le titre blanc y tient 5,0:1 au moins (3,8:1 sur le rose pur).

| Fond de page du joueur | Jour | Nuit | Texte secondaire (jour / nuit) |
|---|---|---|---|
| Rouge | `#FCCABF` | `#4D1210` | 4,8 / 6,3 |
| Bleu | `#BFDAFC` | `#0A2C5E` | 4,9 / 5,8 |
| Vert | `#BFE8C9` | `#083A22` | 5,3 / 5,4 |
| Rose | `#FAC8EC` | `#4D1448` | 4,9 / 5,9 |

**Le camp qui joue brille sur le plateau** : cadre clair et halo autour de son écurie, chemin de finition allumé, et son
nom devient « ▶ Rouge joue » (ou « ▶ À vous ! »). L'éclat bat moins de 5 secondes, puis reste fixe.

**Taille du plateau** : il prend la hauteur disponible, jusqu'à 56 rem, sous un en-tête réduit dès la salle d'attente. Les couloirs font
1,6 case de large, les autres cases sont carrées. Au centre, la case 6 de chaque couloir et son triangle forment une
seule forme de la couleur du camp.

**Cases du couloir numérotées** de 1 à 6 ; la case 6 est l'arrivée. De 2 à 6, c'est le dé qu'il faut pour y aller ; la
case 1 demande le nombre exact. Chiffre couleur texte sur un rond couleur surface (17,3:1 en jour, 14,4:1 en nuit), avec une petite lumière blanche autour dans le couloir du camp qui joue. Là,
le rond est foncé dans les deux thèmes, pour ne pas éblouir.

### 3.2 Joueurs

Quatre camps : **rouge, bleu, vert, rose** (choix de l'équipe). Le rouge est foncé et le rose
clair pour qu'on ne les confonde pas, y compris avec un daltonisme.

| Camp | Jour | Nuit | Contraste sur le chemin (jour / nuit) |
|---|---|---|---|
| Rouge | `#B22430` | `#FF5A5F` | 6,6 / 5,1 |
| Bleu | `#2F6FD6` | `#6FB1FF` | 4,8 / 7,0 |
| Vert | `#1E8A4C` | `#4CD98A` | 4,4 / 8,6 |
| Rose | `#D6519F` | `#FFA3DC` | 3,8 / 8,5 |

Avec un daltonisme rouge-vert (simulation), les paires les plus proches sont bleu/vert et
rouge/vert : c'est pourquoi la couleur n'est jamais le seul indice (section 4).

### 3.3 Cases du plateau

| Case | Jour | Nuit | Icône |
|---|---|---|---|
| Chemin | `#FFFFFF` | `#221F45` | aucune |
| Case sécurisée | `#D8D3F2` | `#2E2A5E` | étoile `#5B4BC4` / `#C9BBFF` (4,47 / 7,48) |
| Piège (posé par une carte ou environnemental) | `#B86A00` | `#FFA733` ambre néon | pics `#FFFFFF` / `#0E0C1F` |

Les pièges sont **ambre et non rouges**, alors que la règle 6.3 parle de « cases pièges rouges » :
en rouge, on les confondrait avec le camp rouge. Proposition à faire valider pour la correction des règles.

## 4. Pions et personnages

Dans ce jeu, chaque joueur a **4 personnages différents** (Cheval, Chevalier, Mage, Voleur),
et non 4 pions identiques. Un pion doit donc dire deux choses : **à qui il est** et **qui il est**.

- **À qui** : les 4 personnages d'un joueur prennent **la couleur de son camp** (le Voleur du
  joueur bleu est bleu, celui du joueur rouge est rouge). En plus, l'anneau autour du pion a un
  motif propre à chaque camp (plein, tirets, double, pointillé) : la couleur n'est jamais le seul
  moyen de reconnaître un joueur (WCAG 1.4.1), et un joueur daltonien s'y retrouve aussi.
- **Qui** : un pictogramme par personnage, le même dans tous les camps :
  Cheval (tête de cheval), Chevalier (bouclier), Mage (chapeau pointu), Voleur (dague).
  L'étoile est réservée aux cases sécurisées.
- Chaque pion a un **contour de la couleur du texte principal** (foncé le jour, clair la nuit) pour rester visible
  sur les cases du chemin et dans les bases. Sur son propre chemin d'arrivée (même couleur que le pion), un liseré
  supplémentaire le garde visible.
- **Exception, la case 6 (arrivée)** : jusqu'à 4 pions s'y partagent une case, sans anneau à motif, avec un contour de
  la couleur du pictogramme. Un seul camp peut y venir et le reste de son couloir montre toujours son motif : la
  couleur n'est donc pas le seul repère.
- Au survol ou au focus, une bulle affiche le nom complet (« Voleur, camp bleu ») ; c'est aussi
  le libellé lu par les lecteurs d'écran.

## 5. Typographie

| Usage | Police | Graisses | Où |
|---|---|---|---|
| Titres | **Cormorant Garamond** (empattements, style conte ancien) | 700 | titres d'écran, nom du jeu, annonces (« Tour Nocturne ») |
| Texte | **Nunito Sans** (sans empattement, arrondie, très lisible) | 400, 700 | tout le reste : texte, boutons, libellés, chiffres |

Échelle de tailles (4 tailles) :

| Nom | Taille | Police |
|---|---|---|
| Petit | 0,875 rem (14 px) | Nunito Sans |
| Texte | 1 rem (16 px) | Nunito Sans |
| Sous-titre | 1,5 rem (24 px) | Cormorant Garamond |
| Titre | 2,5 rem (40 px) | Cormorant Garamond |

- Cormorant Garamond seulement à partir de 24 px : en dessous, elle devient difficile à lire.
- Les deux polices sont sous licence SIL Open Font License : usage libre, y compris dans un projet rendu.
- Elles seront **hébergées dans le dépôt** (fichiers TTF variables dans `game/front/fonts/`, avec leur licence ; aucun outil autorisé ne les convertit en `.woff2`), pas chargées depuis Google Fonts :
  passer par leurs serveurs transmet l'adresse IP des joueurs à Google (problème RGPD).
- Les fichiers de police appartiennent au jeu (`game/front/`), pas à `framework-sass`, qui
  reste générique et ne fait que recevoir la police en paramètre.

## 6. Règles d'accessibilité de la charte

1. Contrastes ci-dessus respectés dans les deux thèmes.
2. Jamais la couleur seule pour porter une information (joueur, type de case, état).
3. Contour de focus visible sur tout élément interactif, dans les deux thèmes. Le trait plein et épais (noir le jour, blanc
   la nuit et sur le plateau de nuit) lui est réservé : un état (joueur actif, élément ouvert, élément prêt) n'a qu'un cadre fin, et le fond `--safe` si besoin.
4. Animations du passage jour/nuit coupées si l'utilisateur a activé `prefers-reduced-motion`.
5. Le thème du site suit `prefers-color-scheme` ; le Tour Nocturne assombrit le plateau quel que soit ce thème, et
   il est annoncé aux lecteurs d'écran (événement de partie).

## 7. Points à valider en équipe

- [ ] Nom du studio.
- [ ] Durée cible d'une partie (dépend aussi des décisions sur les règles).
- [x] Couleurs des camps : rouge, bleu, vert, rose ; les personnages prennent la couleur de leur camp.
- [ ] **Pièges ambre au lieu de rouges** (règle 6.3 à modifier, sinon confusion avec le camp rouge).
- [ ] Rose en jour (3,8:1) : suffisant pour un élément graphique, à surveiller sur les maquettes.
- [x] Thème du site et Tour Nocturne séparés : le thème suit l'appareil, le Tour Nocturne s'applique à tous
  (décision du 11/12/2026).
- [ ] Valider la version du Tour Nocturne proposée par Florian (2 tours, pièges cachés, chacun ne voit que ses pions).

Aperçu visuel des palettes étudiées (A, B, C) : maquette « Palettes du jeu » partagée par @Florian-lu.
