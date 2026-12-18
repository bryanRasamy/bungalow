# Journal d'usage de l'IA individuel

**Nom et prénom :** RASAMIARAMANANA Herilalaina Roddy Bryan
**Numéro étudiant :** ETU004018
**Binôme avec :** RAJERISON Hasinirina (ETU003962)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h50 | Claude | Passer les colonnes de dates en type `DATE` avec des CHECK pour R1 | Modifiée | Type `TEXT` gardé (SQLite n'a pas de vrai type date) ; CHECK écrit `date(x, '+0 days')`, car `date('2027-02-30')` est renvoyée telle quelle | `INSERT` direct d'un 30 février : refusé par la base | `869f1fb` |
| 2 | 12h10 | Claude | Écrire `validerDates` (R1) et la route `POST /devis` | Gardée | Ajout du contrôle de la date du jour simulée | 9 essais avec `curl`, dont le 30 février et `2027-2-5` | `869f1fb` |
| 3 | 12h30 | Claude | Explication de `date(debut, '+0 days')` dans le CHECK | Modifiée | En l'expliquant, le CHECK `=` laissait passer `2027-2-5 -> 2027-2-9` (un CHECK qui vaut `NULL` est accepté) : remplacé par `IS` | `INSERT` à la main de `2027-2-5`, `abc`, `2027-02-30` : refusés ; `2027-02-10` accepté | `869f1fb` |
| 4 | 12h55 | Claude | Explication de R3 (places, enfants comptés pour une demi-place, arrondi au-dessus) | Gardée (explication) | Aucune | Tableau des places de 0 à 5 enfants refait à la main |  |
| 5 | 13h05 | Claude | Écrire le contrôle de capacité (R3) et le refus du bungalow inconnu | Gardée | Refus d'un nombre d'enfants négatif ajouté | 12 essais avec `curl` : exemples R3 de l'énoncé, bungalow 9, enfants -2, essais de R1 |  |

## Bilan personnel (trois à cinq lignes)



## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
