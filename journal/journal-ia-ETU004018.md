# Journal d'usage de l'IA individuel

**Nom et prénom :** RASAMIARAMANANA Herilalaina Roddy Bryan
**Numéro étudiant :** ETU004018
**Binôme avec :** RAJERISON Hasinirina (ETU003962)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h50 | Claude | Passer les colonnes de dates en type `DATE` avec des CHECK pour R1 | Modifiée | Type `TEXT` gardé (SQLite n'a pas de vrai type date) ; CHECK écrit `date(x, '+0 days')`, car `date('2027-02-30')` est renvoyée telle quelle | `INSERT` direct d'un 30 février : refusé par la base |  |
| 2 | 12h10 | Claude | Écrire `validerDates` (R1) et la route `POST /devis` | Gardée | Ajout du contrôle de la date du jour simulée | 9 essais avec `curl`, dont le 30 février et `2027-2-5` |  |
| 3 | 12h30 | Claude | Explication de `date(debut, '+0 days')` dans le CHECK | Modifiée | En l'expliquant, le CHECK `=` laissait passer `2027-2-5 -> 2027-2-9` (un CHECK qui vaut `NULL` est accepté) : remplacé par `IS` | `INSERT` à la main de `2027-2-5`, `abc`, `2027-02-30` : refusés ; `2027-02-10` accepté | `Pas de commit` |

## Bilan personnel (trois à cinq lignes)



## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
