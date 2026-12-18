# Journal de bord individuel

**Nom et prénom :** RASAMIARAMANANA Herilalaina Roddy Bryan
**Numéro étudiant :** ETU004018
**Binôme avec :** RAJERISON Hasinirina (ETU003962)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h20 | 1 | Validation des dates (R1), route `POST /devis` | `869f1fb` | 30 février -> 4 mars : refus ; 10 -> 10 février : refus ; Ylang 10 -> 12 décembre 2026 : refus (passé) ; arrivée le jour même : accepté | CHECK de la base : `date(x)` acceptait le 30 février (ajout de `'+0 days'`), et `=` laissait passer `2027-2-5` (remplacé par `IS`) |
| 2 | 18/12 13h10 | 1 | Contrôle de capacité (R3), bungalow inconnu | `432012e` | Ylang 2 / 1 : refus ; Vanille 2 / 4 : accepté ; Vanille 2 / 5 : refus ; bungalow 9 : refus | `validerDates` remplacée par `validerDemande` pour afficher R1 et R3 ensemble ; enfants négatifs refusés |
| 3 | 18/12 13h25 | 1 | Durée maximale et adulte obligatoire (R4) | `e49c177` | 10 février -> 13 mars : refus (31 nuits) ; 10 février -> 12 mars : accepté (30) ; Vanille 0 / 1 : refus ; Ylang 0 / 6 sur 31 nuits : trois refus ensemble | `>= 30` et `== 0` prévus au départ, corrigés en `> 30` et `< 1` |
| 4 | 18/12 13h58 | 1 | Correction de la fusion dans `dev` : `DevisController` appelle `validerDemande` puis `compterConflits` (R2) | `111e107` | 15 essais du niveau 1 de l'énoncé : tous conformes ; Ylang 14 -> 16 janvier 2 / 1 : seul le refus de capacité | La fusion avait collé les deux versions de `DevisController` et `BungalowModel` (erreurs PHP) |
| 5 | 18/12 14h20 | 2 | Remise de longue durée (R8) : pourcentage selon le nombre de nuits | `f9d4f43` | 6 nuits : 0 % ; 7 : 10 % ; 13 : 10 % ; 14 : 15 % ; 30 : 15 % | Seulement le pourcentage : le montant et le choix entre les remises viendront avec R10 |
| 6 | 18/12 14h50 | 2 | Remise de fidélité (R9) : séjours terminés comptés en base, aucune remise en haute saison | `ba8e585` | Faly : 5 séjours, 8 % ; Rakoto : 2 séjours, 5 % ; exemple E (Faly en juillet) : 0 % ; courriel en majuscules : même client | Le test de haute saison est dans `contientHauteSaison`, réutilisable par R7 |
| 7 | 18/12 15h00 | 2 | Choix de la remise et montant (R10) | `5448491` | Exemples A à H : B 133 200, C durée retenue, D 74 880, D2 46 800, E aucune, F 555 000 ; égalité 8 / 8 : durée ; 5 % de 1 010 : 51 | Choix séparé du calcul (`retenirRemise`) pour pouvoir tester l'égalité, impossible avec les taux actuels |
| 8 | 18/12 15h05 | 2 | Taxe de séjour (R11) et réponse à la question 4 | `87c5e91` | A 12 000 ; B 28 000 ; D 30 000 (enfant exonéré) ; F 28 000 (14 nuits, 7 taxées) ; H 24 000 | Plafond de 7 nuits avec `min`, enfants jamais comptés |
| 9 | 18/12 15h15 | 2 | Acompte (R12) : 30 % du net arrondi au millier supérieur, net entier si arrivée dans moins de 7 jours | `213a137` | A 184 000 ; B 360 000 ; E 405 000 (déjà rond) ; F 944 000 ; G 2 340 000 (net entier, arrivée dans 3 jours) ; H 519 000 ; 7 jours pile : 30 % | Un seul arrondi, directement au millier, pour éviter un double arrondi ; plafond au net |
| 10 | 18/12 15h20 | 2 | Assemblage du devis complet dans `POST /devis` (nuits, sous-total, remise, net, taxe, total, acompte, détail nuit par nuit) | `daa0d99` | Exemples A à H de l'énoncé dans la page : tous les montants conformes ; séjour minimal 24 -> 27 décembre et 14 -> 16 juillet : refus, 20 -> 23 décembre : accepté | Montants regroupés dans un tableau `$devis` au lieu de 7 arguments |
| 11 | 18/12 15h39 | 3 | Réservation sûre (R15) : route `POST /reserver`, transaction `BEGIN IMMEDIATE`, `concurrence.php`, réponse à la question 7 | `139a771` | Réservation Vanille 4 -> 7 février : n° 11, acompte 184 000 ; seconde demande : refus ; Vanille 10 -> 15 août : net 1 458 000, taxe 20 000, versé 438 000 ; `concurrence.php` : 2 réservations sans verrou, 1 avec | `BEGIN IMMEDIATE` avec `exec`, pas `beginTransaction()` ; nom et courriel obligatoires pour réserver |
| 12 | 18/12 16h20 | Bonus | Bonus A : prochaine arrivée libre (bloc dans la page, route `POST /prochaine-arrivee`) | `fa1c7c5` | Ylang 3 nuits dès le 8 janvier : 16 janvier ; Vanille 5 nuits dès le 27 février : 8 mars (après la fermeture) ; Baobab 7 nuits dès le 1er février : 9 février ; bungalow fermé plus d'un an : aucune ; 936 recherches identiques à l'essai jour par jour | Seules la date de début et les fins d'occupation sont testées |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `55eb793` | Requête `compterConflits` juste (`<` et `>`, `CONFIRMEE`, fermetures, id ignoré) : 8 cas de l'énoncé vérifiés. Mais `DevisController` refait le contrôle des dates de R1 avec son propre message et ne passe pas par `validerDemande` : la règle est écrite deux fois, et R2 doit être contrôlée seulement si la demande est valide (section 2.4). Messages de commit « test » et « verification » à remplacer par la tâche | `111e107` |
| 2 | `5e4ccd7` | Aucune | |
| 3 | `9c998db` | R13 et R14 justes : essais de l'énoncé et 37 cas aux bornes vérifiés (seuils doublés en haute saison, seule la nuit d'arrivée compte, arrivée dépassée : 100 %). Mais `SAISON_HAUTE` et `CENT` sont recopiés dans `ReservationModel` alors qu'ils existent dans `DevisModel` (règle écrite deux fois) ; les seuils de haute saison sont recopiés au lieu d'être calculés « × 2 » comme le dit R14 ; les montants du message d'annulation ne sont pas formatés (« 136800 Ar ») | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | aa4b839 |
| 2 | `niveau-2` | 6343521 |
| 3 | `niveau-3` | 94c88e8 |
