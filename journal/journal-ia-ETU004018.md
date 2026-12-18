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
| 4 | 12h55 | Claude | Explication de R3 (places, enfants comptés pour une demi-place, arrondi au-dessus) | Gardée (explication) | Aucune | Tableau des places de 0 à 5 enfants refait à la main | `432012e` |
| 5 | 13h05 | Claude | Écrire le contrôle de capacité (R3) et le refus du bungalow inconnu | Gardée | Refus d'un nombre d'enfants négatif ajouté | 12 essais avec `curl` : exemples R3 de l'énoncé, bungalow 9, enfants -2, essais de R1 | `432012e` |
| 6 | 13h20 | Claude | Avis sur mon idée pour R4 : contrôle dans le contrôleur avec `nuits >= 30` et `adultes == 0`, puis écriture du code | Gardée | Mon idée de départ abandonnée : contrôles dans `DevisModel` (réutilisés par la réservation), `> 30` car 30 nuits sont permises, `< 1` car `-1` passait avec `== 0` | 10 février -> 12 mars (30 nuits) : accepté ; `curl` adultes=-1 : refus | `e49c177` |
| 7 | 13h55 | Claude | Réparer la fusion de `dev` et brancher la disponibilité (R2) après `validerDemande` | Gardée | `BungalowModel` de Hasina gardé (avec `getAll`) ; lignes en double retirées de `NOTES.md` | `php -l` sur tous les fichiers ; 15 essais du niveau 1 de l'énoncé | `111e107` |
| 8 | 14h15 | Claude | Écrire la remise de longue durée (R8) et convenir des noms des méthodes du niveau 2 avec mon binôme | Gardée | Paliers dans une constante `REMISES_DUREE`, du plus grand au plus petit ; pas d'affichage provisoire dans la page avant R10 | Script de test sur 10 nombres de nuits, dont les bornes 6, 7, 13 et 14 | `f9d4f43` |
| 9 | 14h45 | Claude | Écrire la remise de fidélité (R9) et le comptage des séjours terminés | Modifiée | Prévu avec un booléen « haute saison » en argument ; `saison()` étant disponible, `remiseFidelite` reçoit directement les nuits | Script de test : 24 cas, dont les exemples C, D, D2, E, le courriel en majuscules et un séjour annulé | `ba8e585` |
| 10 | 14h55 | Claude | Écrire le choix entre remise de durée et de fidélité (R10) et son arrondi | Gardée | Aucune | Script de test : exemples A à H de l'énoncé, égalité simulée, arrondi de 50,5 et 50,25 | `5448491` |
| 11 | 15h03 | Claude | Écrire la taxe de séjour (R11) | Gardée | Aucune | Script de test : exemples A à H, borne de 7 nuits, enfants | `87c5e91` |
| 12 | 15h12 | Claude | Écrire l'acompte (R12) | Gardée | Aucune | Script de test : 18 cas, exemples A à H, arrivée dans 7 et 6 jours, petits nets (500, 3 333, 3 334) | `213a137` |
| 13 | 15h18 | Claude | Assembler le devis complet (`DevisModel::calculer` et le contrôleur) | Modifiée | Première version de `lignesDevis` avec 7 arguments, refaite avec un tableau `$devis` (règle du binôme) | Exemples A à H et séjour minimal de l'énoncé, essais du niveau 1, avec `curl` sur la page | `daa0d99` |
| 14 | 15h36 | Claude | Écrire la réservation sûre (R15), `concurrence.php` | Gardée | Refus d'une réservation sans nom ni courriel valide ajouté | `concurrence.php` lancé : double réservation sans verrou, refus avec ; 12 essais `curl` sur `POST /reserver` | `139a771` |
| 15 | 16h18 | Claude | Écrire le bonus A : prochaine arrivée libre pour un bungalow, un nombre de nuits et une date de début, ajoutée à la page | Gardée | Aucune | Essais dans la page (Ylang dès le 8 janvier : 16 janvier ; Vanille après la fermeture : 8 mars ; bungalow fermé un an : aucune) ; 936 recherches comparées à un essai jour par jour : identiques | `fa1c7c5` |


## Bilan personnel (trois à cinq lignes)

1. L'IA a proposé le CHECK `arrivee = date(arrivee, '+0 days')` pour refuser les fausses dates en base. Il laissait passer `2027-2-5` : la comparaison avec `NULL` donne `NULL`, et SQLite accepte un CHECK qui vaut `NULL`. Je l'ai repéré en lui demandant d'expliquer ce CHECK, puis confirmé par un `INSERT` à la main et corrigé avec `IS`.

2. J'ai compris pourquoi la vérification de disponibilité doit être dans la même transaction que l'insertion, et pourquoi `BEGIN IMMEDIATE` est nécessaire : un `BEGIN` simple ne prend le verrou qu'à l'`INSERT`, donc après la vérification. `concurrence.php` le montre avec deux connexions.

3. R12 : l'acompte vaut 30 % du net (sans la taxe, payée sur place), arrondi au millier supérieur en un seul arrondi, jamais plus que le net et si l'arrivée est dans moins de 7 jours, le net entier est exigé (7 jours pile : 30 %).

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
