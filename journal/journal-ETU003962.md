# Journal de bord individuel

**Nom et prénom :** RAJERISON Hasinirina
**Numéro étudiant :** ETU003962
**Binôme avec :** RASAMIARAMANANA Herilalaina Roddy Bryan (ETU004018)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h55 | 1 | Modèle de disponibilité (R2) | 402218d | 7 cas en mémoire : chevauchements, bornes adjacentes, fermeture, annulation et id ignoré | Requête SQL unique avec paramètres liés |
| 2 | 18/12 13h03 | 1 | Contrôleur de disponibilité (R2) | 26b074f | Route testée : bungalow disponible, conflit et date invalide | Contrôleur provisoire ; validations complètes à intégrer |
| 3 | 18/12 13h07 | 1 | disponibilité (R2) | a3c87aa| Route testée : statut disponible et refus de conflit affichés | Statut du bungalow sélectionné mis en évidence sans modifier le style |
| 4 | 18/12 13h32 | 1 | Refus d’un bungalow inconnu | 55eb793 | Requête avec id 999 refusée ; disponibilités et conflits encore corrects | Le contrôleur vérifie maintenant le bungalow avec `BungalowModel` |
| 5 | 18/12 14h15 | 2 | Coefficient des saisons (R5) |66dedee | Bornes haute, moyenne et basse testées, y compris le passage d'année | `saison()` retourne 150, 120 ou 100 |
| 6 | 18/12 14h20 | 2 | Prix d'une nuit avec week-end (R6) | ac92b8a | Semaine, vendredi, samedi, haute saison et arrondi testés | Coefficients saisonnier et week-end multipliés sans flottants |
| 7 | 18/12 14h28 | 2 | Séjour minimal (R7) | 5e4ccd7 | 7 cas du modèle et 4 vérifications de `/devis`, dont les bornes Noël/Nouvel An et un conflit R2 | `sejourMinimal()` vérifie toutes les nuits du séjour |
| 8 | 18/12 15h39 | 3 | Annulation des réservations (R13, R14) | 9c998db | Cas ordinaires et haute saison testés ; refus déjà annulée et séjour terminé préparés | Pénalité, remboursement et reste dû calculés en entiers |
| 9 | 18/12 16h20 | Bonus | Déclencheur anti-chevauchement (Bonus B) |e38e352| Deux `INSERT` directs : le premier réussit, le second renvoie `CHEVAUCHEMENT` ; réservation adjacente acceptée | Protection SQL complémentaire à `BEGIN IMMEDIATE` |




## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |
