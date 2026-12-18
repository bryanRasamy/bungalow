# Notes du binôme

**Binôme :** Herilalaina Roddy Bryan RASAMIARAMANANA (A) et Hasinirina RAJERISON (B)
**Groupe / classe :** B - S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | | |
| 3 | | |

## Architecture choisie

Routes dans `public/index.php`, une ligne chacune. Classes dans `src/` : un contrôleur par action, les modèles contiennent le SQL et les règles R1 à R15.

| Classe | Rôle |
|---|---|
| `controllers/DevisController` | `POST /devis` : lit la demande, appelle `DevisModel`, affiche les refus ou le résultat |
| `models/DevisModel` | règles du devis ; `validerDates` (R1) |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-2-5` (mois sur un chiffre) | Refusée comme date invalide : la comparaison de textes ne marche qu'au format strict | `curl` : refus « n'est pas une vraie date » |
| 2 | R1 | Arrivée le jour même | Acceptée : seule une arrivée **avant** la date du jour est refusée (`<`, pas `<=`) | Arrivée 2026-12-18, date du jour 2026-12-18 : « Demande acceptable » |
| 3 | R1 | Date du jour (simulation) invalide | Refusée comme les autres dates : sans elle, « dans le passé » n'a pas de sens | `curl` avec `jour=2026-13-01` : refus |
| 4 | R1 | Date invalide et autre erreur ensemble | Seuls les refus de dates s'affichent (section 2.4) | 30 février -> 4 mars : un seul refus |
| 5 | R1 | Fausse date écrite directement dans la base | CHECK `arrivee IS date(arrivee, '+0 days')` : `'+0 days'` force le recalcul (le 30 février devient le 2 mars), `IS` refuse aussi `NULL` (`2027-2-5`, `abc`) | `INSERT` à la main de `2027-02-30`, `2027-2-5 → 2027-2-9`, `abc` : refusés |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
