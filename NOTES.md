# Notes du binôme

**Binôme :** Herilalaina Roddy Bryan RASAMIARAMANANA (A) et Hasinirina RAJERISON (B)
**Groupe / classe :** S5 Grp B
**Groupe / classe :** B - S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | Disponibilite (R2) |
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | | |
| 3 | | |

## Architecture choisie

Routes dans `public/index.php`, une ligne chacune. Classes dans `src/` : un contrôleur par action, les modèles contiennent le SQL et les règles R1 à R15.

| Classe | Rôle |
|---|---|
| `controllers/DevisController` | `POST /devis` : lit la demande, cherche le bungalow, appelle `DevisModel`, affiche les refus ou le résultat |
| `models/BungalowModel` | table `bungalow` : `getById` |
| `models/DevisModel` | règles du devis ; `validerDemande` regroupe R1 (dates), R3 (capacité) et R4 (durée, adulte) |

| Classe | Rôle |
|---|---|
| `Bungalows\models\BungalowModel` | Lit la liste des bungalows et recherche un bungalow par identifiant. |
| `Bungalows\models\ReservationModel` | Compte les réservations confirmées et les fermetures qui chevauchent une demande (R2). |
| `Bungalows\controllers\DevisController` | Transmet une demande valide au modèle de disponibilité et affiche son résultat (R2, provisoire). |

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

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
