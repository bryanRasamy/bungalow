# Notes du binôme

**Binôme :** Herilalaina Roddy Bryan RASAMIARAMANANA et Hasinirina RAJERISON
**Groupe / classe :** B - S5

## Répartition du travail

| Niveau | Bryan RASAMIARAMANANA | Hasinirina RAJERISON |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Remises, taxe, acompte (R8 à R12) | Saisons, week-end, séjour minimal (R5 à R7) |
| 3 | Réservation sûre (R9, R15) | Annulation (R13, R14) |

## Architecture choisie

Routes dans `public/index.php`, une ligne chacune. Classes dans `src/` : un contrôleur par action, les modèles contiennent le SQL et les règles R1 à R15.

| Classe | Rôle |
|---|---|
| `controllers/DevisController` | `POST /devis` : lit la demande et cherche le bungalow ; contrôle la demande (`validerDemande`, R1, R3, R4) ; si elle est valide, contrôle le séjour minimal (R7) et la disponibilité (R2), affichés ensemble ; sinon compte les séjours terminés et affiche le devis calculé par `DevisModel::calculer` |
| `controllers/ReservationController` | `POST /reserver` : refait tous les contrôles et le calcul du devis, puis appelle `ReservationModel::reserver` ; affiche le numéro de la réservation et l'acompte versé, ou les refus. `POST /annuler/@id` : récupère la date du jour, appelle `ReservationModel::annuler` et affiche le refus ou les montants R13/R14 |
| `controllers/DisponibiliteController` | Bonus A, `POST /prochaine-arrivee` : lit la recherche (bungalow, nuits, date de début), appelle `ReservationModel::prochaineArriveeLibre` et affiche la date trouvée ou « aucune » |
| `models/BungalowModel` | table `bungalow` : `getAll`, `getById` |
| `models/ReservationModel` | table `reservation` + `fermeture` : `compterConflits` compte en une requête les réservations `CONFIRMEE` et les fermetures qui ont au moins une nuit en commun avec la demande (R2), avec un id à ignorer ; `compterSejoursTermines` compte les séjours terminés d'un client par son courriel (R9) ; `validerClient` exige un nom et un courriel valide pour réserver ; `reserver` vérifie la disponibilité et enregistre dans une seule transaction `BEGIN IMMEDIATE` (R15) ; `save` insère la réservation ; `getById` lit une réservation ; `calculerPenalite` donne la pénalité, le remboursement et le reste dû selon les jours avant l'arrivée et la saison de la nuit d'arrivée (R13, R14) ; `annuler` refuse les cas interdits puis passe la réservation en `ANNULEE` (suppression logique) ; bonus A : `validerRecherche` contrôle la recherche, `prochaineArriveeLibre` teste dans l'ordre la date de début puis chaque fin d'occupation (départ d'une réservation `CONFIRMEE`, fin d'une fermeture) sur un an, avec `compterConflits` |
| `concurrence.php` | Preuve de concurrence : deux connexions sur une base de test ; sans verrou, double réservation ; avec `reserver`, la seconde demande est refusée |
| `models/DevisModel` | règles du devis ; `validerDemande` regroupe R1 (dates), R3 (capacité) et R4 (durée, adulte) ; `saison` donne le coefficient R5 ; `prixNuit` calcule le prix saisonnier et week-end R6 ; `sejourMinimal` vérifie la durée minimale R7 ; `remiseDuree` donne le pourcentage de remise de longue durée (R8) ; `contientHauteSaison` dit si au moins une nuit est en haute saison ; `remiseFidelite` donne le pourcentage de fidélité, 0 en haute saison (R9) ; `choisirRemise` garde la plus forte des deux et calcule son montant (R10) ; `taxe` calcule la taxe de séjour (R11) ; `acompte` calcule l'acompte versé en ligne (R12) ; `calculer` assemble le devis : prix de chaque nuit, sous-total, remise, net, taxe, total, acompte, détail nuit par nuit |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-2-5` (mois sur un chiffre) | Refusée comme date invalide : la comparaison de textes ne marche qu'au format strict | `curl` : refus « n'est pas une vraie date » |
| 2 | R1 | Arrivée le jour même | Acceptée : seule une arrivée **avant** la date du jour est refusée (`<`, pas `<=`) | Arrivée 2026-12-18, date du jour 2026-12-18 : « Demande acceptable » |
| 3 | R1 | Date du jour (simulation) invalide | Refusée comme les autres dates : sans elle, « dans le passé » n'a pas de sens | `curl` avec `jour=2026-13-01` : refus |
| 4 | R1 | Date invalide et autre erreur ensemble | Seuls les refus de dates s'affichent (section 2.4) | 30 février -> 4 mars : un seul refus |
| 5 | R1 | Fausse date écrite directement dans la base | CHECK `arrivee IS date(arrivee, '+0 days')` : `'+0 days'` force le recalcul (le 30 février devient le 2 mars), `IS` refuse aussi `NULL` (`2027-2-5`, `abc`) | `INSERT` à la main de `2027-02-30`, `2027-2-5 -> 2027-2-9`, `abc` : refusés |
| 6 | R3 | Un seul enfant | Il occupe une place entière : `intdiv(enfants + 1, 2)` arrondit au-dessus sans nombre à virgule | Vanille 3 adultes + 1 enfant : accepté (4 places) ; Ylang 2 + 1 : refus (3 places) |
| 7 | R3 | Nombre d'enfants négatif envoyé à la main | Refusé : `enfants=-2` aurait retiré une place et fait « tenir » trop de monde | `curl` Vanille 2 / -2 : refus |
| 8 | Section 2.4 | Numéro de bungalow inexistant | Refus « Bungalow inconnu. » seul : sans bungalow, ni capacité ni disponibilité ne se contrôlent | `curl` avec `id_bungalow=9` : refus |
| 9 | R1, R3 | Arrivée dans le passé et capacité dépassée ensemble | Les deux refus s'affichent (section 2.4) ; une date invalide reste seule | Ylang 10 -> 12 décembre 2026, 2 / 1 : deux refus |
| 10 | R4 | Séjour de 30 nuits pile | Accepté : « 30 nuits au plus », on refuse avec `> 30`, pas `>= 30` ; les nuits sont comptées avec `Dates::ecartJours` | 10 février -> 12 mars 2027 : accepté ; 10 février -> 13 mars : refus (31) |
| 11 | R4 | Nombre d'adultes négatif envoyé à la main | Refusé avec `adultes < 1` (« au moins un adulte ») : `== 0` aurait laissé passer `-1` | `curl` Vanille -1 / 0 : refus |
| 12 | R4 | Départ avant l'arrivée | Seul le refus d'ordre des dates s'affiche : le nombre de nuits est négatif, donc jamais au-delà de 30 | 10 février -> 1er janvier : un seul refus |
| 13 | R2 | Réservation ou fermeture qui touche une seule borne | Les dates sont comparées en intervalles semi-ouverts : une réservation `CONFIRMEE` ou une fermeture bloque seulement si une nuit est commune ; une réservation `ANNULEE` ne bloque pas | 7 tests du modèle : chevauchements, bornes adjacentes, fermeture, annulation et id ignoré |
| 14 | R5 | Bornes des saisons | Les dates de début et de fin sont incluses pour les saisons haute et moyenne ; le reste est basse | Tests de `saison()` aux bornes des périodes et au changement d'année |
| 15 | R6 | Nuit du vendredi/samedi en haute saison | Les coefficients se multiplient et l'arrondi est fait à l'ariary avec des entiers | Test du vendredi 2027-07-16 et d'un prix de base qui produit un arrondi |
| 16 | R7 | Séjour à cheval sur une période de durée minimale | On regarde toutes les nuits : 5 nuits si une nuit est du 24 décembre au 1er janvier, sinon 3 si une nuit est en haute saison, sinon 1 | Vérifications des seuils Noël/Nouvel An, haute saison et basse saison |
| 17 | R8 | Bornes 7 et 14 nuits | « À partir de » inclut la borne (`>=`) : 6 nuits 0 %, 7 nuits 10 %, 13 nuits 10 %, 14 nuits 15 %. Les paliers sont rangés du plus grand au plus petit dans `REMISES_DUREE` : dans l'autre ordre, 14 nuits s'arrêterait au palier de 7 et donnerait 10 % | Script de test : 0, 1, 3, 6, 7, 8, 13, 14, 15 et 30 nuits |
| 18 | R9 | Séjour dont le départ est le jour même | Compté comme terminé : « départ à la date du jour ou avant », donc `depart <= jour` | Rakoto, date du jour 2027-01-14 : 3 séjours ; la veille : 2 |
| 19 | R9 | Courriel saisi en majuscules ou avec des espaces | Même client : `LOWER(TRIM(email))` des deux côtés dans la requête | `RAKOTO@Exemple.MG` et `  rakoto@exemple.mg  ` : 2 séjours |
| 20 | R9 | Une seule nuit de haute saison dans le séjour | Aucune remise de fidélité, même si les autres nuits sont en basse saison | Faly du 2 au 6 janvier (seule la nuit du 5 est haute) : 0 % ; du 6 au 9 janvier : 8 % |
| 21 | R9 | Séjour terminé mais annulé | Ne compte pas : seules les réservations `CONFIRMEE` sont comptées | Un séjour de Rakoto passé en `ANNULEE` sur une base de test : 1 séjour au lieu de 2 |
| 22 | R10 | Remises de durée et de fidélité au même pourcentage | La longue durée est retenue (`durée >= fidélité`). Avec les taux actuels l'égalité n'arrive jamais, mais le choix est dans `retenirRemise` pour le jour où un taux change | `retenirRemise(8, 8)` : longue durée 8 % |
| 23 | R10 | Remise qui tombe sur un demi | Arrondi le plus proche, 0,5 vers le haut, en entiers : `intdiv(sous_total × pourcentage + 50, 100)` | 5 % de 1 010 (50,5) : 51 ; de 1 005 (50,25) : 50 |
| 24 | R11 | Séjour de plus de 7 nuits | Seules les 7 premières nuits sont taxées : `min(nuits, 7)` | Exemples F (14 nuits) et G (10 nuits) : 28 000 ; 8 nuits pour 1 adulte : 14 000 |
| 25 | R11 | Enfants dans le séjour | La taxe ne dépend que des adultes, et aucune remise ne s'y applique | Exemple D (3 adultes + 1 enfant, 5 nuits) : 30 000 ; exemple H (2 + 2, 6 nuits) : 24 000 |
| 26 | R12 | Arrivée dans 7 jours pile | 30 % du net : « moins de 7 jours » ne comprend pas 7 ; le net entier est exigé à partir de 6 jours (et le jour même) | Arrivée le 25 décembre, date du jour 18 décembre : 184 000 sur 612 000 ; le 24 : 612 000 |
| 27 | R12 | 30 % du net qui n'est pas un nombre entier | Un seul arrondi, directement au millier supérieur : `intdiv(net × 30 + 99 999, 100 000) × 1 000` ; un montant déjà rond ne bouge pas | Net 3 333 (999,9) : 1 000 ; net 3 334 (1 000,2) : 2 000 ; exemple E (405 000 pile) : 405 000 |
| 28 | R12 | Petit net dont 30 % arrondi au millier dépasse le net | Acompte plafonné au net avec `min` | Net 500 : acompte 500 au lieu de 1 000 |
| 29 | R15 | Exception pendant la réservation (erreur SQL, base verrouillée) | `ROLLBACK` dans le `catch`, puis l'exception est relancée : la transaction est toujours fermée. `BEGIN IMMEDIATE` est avant le `try` : s'il échoue, aucune transaction n'est ouverte, donc rien à annuler | `concurrence.php` (b) : le client 2 reçoit « database is locked », puis réussit à rappeler `reserver` sans transaction restée ouverte |
| 30 | R15 | Même séjour réservé deux fois de suite | Le second est refusé : la disponibilité est revérifiée dans la transaction, pas reprise du devis | Vanille 4 → 7 février réservé, puis redemandé : « pas disponible » |
| 31 | R15 | Réservation sans nom ou avec un courriel invalide | Refusée : sans courriel, on ne retrouve pas le client ni ses séjours (R9) ; le devis, lui, reste possible pour un client inconnu | `curl` avec `nom_client` vide et `email=pas-un-courriel` : refus |
| 32 | R13 | Annulation hors haute saison 14, 7 et 2 jours avant | Les bornes incluses donnent 0 %, 30 %, 70 % puis 100 % : `>=` doit être utilisé du palier le plus élevé au plus bas | Rakoto : 27 décembre 0 %, 3 janvier 30 %, 5 janvier 70 % |
| 33 | R14 | Même arrivée en haute saison | Les seuils sont doublés : 28, 14 et 4 jours avant | Vanille : 13 juillet 0 %, 28 juillet 70 %, 7 août 100 % |
| 34 | R13 | Annulation à la date du départ ou après | Refus : on ne calcule aucune pénalité lorsque la réservation est déjà terminée | Annulation au départ : refus |
| 35 | Bonus A | Quelles dates d'arrivée tester ? | Seulement la date de début et les jours où une occupation se termine : si une arrivée libre n'est pas l'une d'elles, la veille est libre aussi, donc elle n'était pas la première. Quelques requêtes au lieu de 365, et la règle de chevauchement reste celle de `compterConflits` | 936 recherches comparées à un essai jour par jour : résultats identiques ; Ylang 3 nuits dès le 8 janvier : 16 janvier |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus | 0 % | 28 ou plus : 0 % |
| 7 à 13 | 30 % | 14 à 27 : 30 % |
| 2 à 6 | 70 % | 4 à 13 : 70 % |
| 0 ou 1, ou arrivée dépassée | 100 % | 0 à 3 : 100 % |

## Réponses aux questions

1. Tableau de chevauchement :

   | Période 1 | Période 2 | Chevauchement ? |
   |---|---|---|
   | 10 → 14 janvier | 14 → 16 janvier | Non : la période 1 n'a pas la nuit du 14, la période 2 commence par elle |
   | 10 → 14 janvier | 13 → 15 janvier | Oui : la nuit du 13 est commune |
   | 10 → 20 janvier | 12 → 13 janvier | Oui : la période 2 est entièrement dans la période 1 |
   | 10 → 12 janvier | 10 → 12 janvier | Oui : mêmes nuits |

   Condition unique : `arrivée1 < départ2` et `arrivée2 < départ1`. Chaque séjour doit commencer avant la fin de l'autre. Les comparaisons sont strictes (`<`), car le jour du départ n'est pas une nuit : avec `<=`, le premier cas serait refusé à tort. C'est la condition de `ReservationModel::compterConflits`, écrite `arrivee < :depart AND depart > :arrivee`.

2. Le jour du départ n'est pas une nuit : le client qui part libère le bungalow le matin, et le suivant peut s'y installer l'après-midi. Refuser cette arrivée ferait perdre une nuit de location à chaque changement de client. Exemple : Rakoto quitte Ylang le 14 janvier à 10 h, Rasoa y arrive le 14 janvier à 14 h, après le ménage ; leurs séjours (10 -> 14 et 14 -> 16) n'ont aucune nuit en commun.

3. « Non applicable » (R9) : la remise de fidélité n'existe pas pour ce séjour, quelles que soient les autres remises. Dans l'exemple E, une nuit est en haute saison, donc la fidélité vaut 0 % alors que Faly a 5 séjours terminés ; même sans aucune autre remise, il ne l'aurait pas. « Non cumulable » (R10) : la remise de fidélité **existe** (8 % pour Faly dans l'exemple C), mais on ne garde qu'une seule remise, la plus forte. La longue durée (10 %) l'emporte, la fidélité est écartée. Si la remise de durée n'existait pas, c'est la fidélité qui s'appliquerait.

4. La taxe n'est comptée que sur les 7 premières nuits du séjour (R11). Dans l'exemple F, il y a 2 adultes et 14 nuits, mais seulement 7 nuits taxées : 2 × 7 × 2 000 = 28 000 Ar. Les 7 nuits suivantes ne paient pas de taxe, et les enfants n'en paient jamais.

5. Le 14 juillet est en saison moyenne, donc les seuils ordinaires s'appliquent : 13 jours avant l'arrivée correspond au palier de 7 à 13 jours et à une pénalité de 30 %. Le 15 juillet est en haute saison, où les seuils sont doublés : 13 jours avant correspond au palier de 4 à 13 jours et à une pénalité de 70 %. Seule la nuit d'arrivée détermine la saison.

6. Il faut conserver l'historique des réservations annulées. Avec `DELETE`, on perdrait notamment le montant de la pénalité et du remboursement, ainsi que la date d'annulation. La ligne conservée avec le statut `ANNULEE` permet de garder une trace de l'opération.

7. Séquence qui produit une double réservation, avec deux clients sur la même période :

   | Instant | Client 1 | Client 2 |
   |---|---|---|
   | 1 | compte les conflits : 0 | |
   | 2 | | compte les conflits : 0 |
   | 3 | insère sa réservation | |
   | 4 | | insère sa réservation |

   Chacun a vérifié avant que l'autre insère : les deux vérifications sont justes au moment où elles sont faites, mais périmées au moment de l'insertion. `BEGIN IMMEDIATE` prend le verrou d'écriture **avant** la vérification. Le client 2 ne peut pas commencer sa propre transaction tant que le client 1 n'a pas fait `COMMIT` ou `ROLLBACK` : il attend, ou il est refusé (« database is locked »). Quand il passe enfin, sa vérification voit la réservation du client 1 et il est refusé. Avec un `BEGIN` simple, le verrou ne serait pris qu'à l'`INSERT`, après la vérification : le problème resterait. Démontré par `concurrence.php`.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.

## Bonus B : déclencheur anti-chevauchement

Le fichier `bonus-declencheur.sql` ajoute un déclencheur qui refuse l'insertion d'une réservation confirmée si une réservation confirmée du même bungalow partage au moins une nuit.

Deux `INSERT` directs pour vérifier le déclencheur après avoir chargé `schema.sql`, `seed.sql` et `bonus-declencheur.sql` :

```sql
INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES
    (1, 'Test A', 'test-a@exemple.mg', '2027-04-01', '2027-04-04', 1, 0, 'CONFIRMEE', 360000, 6000, 108000, '2026-12-18');

INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES
    (1, 'Test B', 'test-b@exemple.mg', '2027-04-03', '2027-04-06', 1, 0, 'CONFIRMEE', 360000, 6000, 108000, '2026-12-18');
```

Le premier `INSERT` réussit. Le second échoue avec `CHEVAUCHEMENT`, car les deux séjours partagent la nuit du 3 avril.

**Réponse à la question bonus :** Non. Le déclencheur protège la contrainte même pour les insertions directes, mais il ne remplace pas la transaction qui regroupe le contrôle de disponibilité et l'insertion. `BEGIN IMMEDIATE` prend le verrou avant le contrôle, évite qu'un autre client fasse un contrôle concurrent à partir du même état et reste nécessaire pour respecter R15. Le déclencheur est une défense supplémentaire au niveau de la base.
- **Symptôme :** le CHECK ajouté dans `schema.sql` pour refuser les fausses dates refusait bien le 30 février, mais un `INSERT` écrit à la main avec `2027-2-5 → 2027-2-9` était accepté par la base.
- **Cause 1 :** `date('2027-02-30')` renvoie le texte tel quel et il faut un modificateur (`'+0 days'`) pour que SQLite recalcule la date (et donne `2027-03-02`, différent du texte saisi).
- **Cause 2 :** pour `2027-2-5`, `date(...)` renvoie `NULL`, donc `arrivee = NULL` vaut `NULL`, et SQLite **accepte** un CHECK qui vaut `NULL` (il ne refuse que s'il vaut faux). Les premiers essais passaient par hasard, à cause de l'autre CHECK `depart > arrivee`.
- **Correction :** `CHECK (arrivee IS date(arrivee, '+0 days'))` : `IS` compare `NULL` comme une valeur, donc `'2027-2-5' IS NULL` vaut faux et la ligne est refusée.
- **Leçon :** un essai qui passe ne prouve pas que la règle est juste et il faut tester chaque contrôle seul, en neutralisant les autres.
