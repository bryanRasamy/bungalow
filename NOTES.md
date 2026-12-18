# Notes du binôme

**Binôme :** Herilalaina Roddy Bryan RASAMIARAMANANA et Hasinirina RAJERISON
**Groupe / classe :** B - S5

## Répartition du travail

| Niveau | Bryan RASAMIARAMANANA | Hasinirina RAJERISON |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Remises, taxe, acompte (R8 à R12) | Saisons, week-end, séjour minimal (R5 à R7) |
| 3 | | |

## Architecture choisie

Routes dans `public/index.php`, une ligne chacune. Classes dans `src/` : un contrôleur par action, les modèles contiennent le SQL et les règles R1 à R15.

| Classe | Rôle |
|---|---|
| `controllers/DevisController` | `POST /devis` : lit la demande, cherche le bungalow, appelle `DevisModel` puis, si la demande est valide, `ReservationModel::compterConflits` ; affiche les refus ou le résultat |
| `models/BungalowModel` | table `bungalow` : `getAll`, `getById` |
| `models/ReservationModel` | table `reservation` + `fermeture` : `compterConflits` compte en une requête les réservations `CONFIRMEE` et les fermetures qui ont au moins une nuit en commun avec la demande (R2), avec un id à ignorer ; `compterSejoursTermines` compte les séjours terminés d'un client par son courriel (R9) |
| `models/DevisModel` | règles du devis ; `validerDemande` regroupe R1 (dates), R3 (capacité) et R4 (durée, adulte) ; `saison` donne le coefficient R5 ; `prixNuit` calcule le prix saisonnier et week-end R6 ; `sejourMinimal` vérifie la durée minimale R7 ; `remiseDuree` donne le pourcentage de remise de longue durée (R8) ; `contientHauteSaison` dit si au moins une nuit est en haute saison ; `remiseFidelite` donne le pourcentage de fidélité, 0 en haute saison (R9) ; `choisirRemise` garde la plus forte des deux et calcule son montant (R10) |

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

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
