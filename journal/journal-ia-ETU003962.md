# Journal d'usage de l'IA individuel

**Nom et prénom :** RAJERISON Hasinirina
**Numéro étudiant :** ETU003962
**Binôme avec :** RASAMIARAMANANA Herilalaina Roddy Bryan (ETU004018)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 14h15 | Copilot SDK dans VS Code, modèle à compléter | Implémenter le coefficient saisonnier R5 dans `DevisModel` | Gardée | Code retenu sans modification personnelle signalée | 13 tests des périodes et bornes R5 réussis | `66dedee` |
| 2 | 14h20 | Copilot SDK dans VS Code, modèle à compléter | Calculer le prix d’une nuit avec saison et majoration week-end pour R6 | Gardée | Code retenu sans modification personnelle signalée | 20 tests R5/R6 réussis, dont l’arrondi entier | `ac92b8a` |
| 3 | 14h28 | Copilot SDK dans VS Code, modèle à compléter | Contrôler le séjour minimal selon les nuits de Noël/Nouvel An et de haute saison (R7) | Gardée | Règle ajoutée au modèle et appelée lors du devis | 7 cas du modèle et 4 vérifications de `/devis` réussis | `5e4ccd7` |
| 4 | 15h39 | Copilot SDK dans VS Code, modèle à compléter | Implémenter l'annulation R13/R14 avec pénalité, remboursement et reste dû | Gardée | Logique ajoutée au modèle et route courte ajoutée | 6 montants R13/R14, 5 cas SQL/route et syntaxe PHP vérifiés | `9c998db` |
| 5 | 16h20 | Copilot SDK dans VS Code, modèle à compléter | Créer le déclencheur SQL Bonus B et répondre à la question sur `BEGIN IMMEDIATE` | Gardée | Déclencheur et preuve avec deux insertions directes ajoutés | Chevauchement refusé avec `CHEVAUCHEMENT`, bornes adjacentes et statut annulé acceptés | |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
