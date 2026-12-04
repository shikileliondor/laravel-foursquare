# Prompt : implémenter dans l'app Flutter les inscriptions, le calendrier, les sondages et les formations

## Contexte

Tu travailles sur l'application Flutter « Foursquare Côte d'Ivoire ». Les fidèles l'utilisent **sans compte**. Ils peuvent choisir une **église de référence**, dont l'UUID est déjà stocké dans l'app et envoyé en `for_church_id`.

Le backend Laravel est **terminé et testé**. Il expose quatre fonctionnalités à afficher dans l'app :

1. Inscriptions en ligne aux événements
2. Calendrier annuel
3. Sondages anonymes
4. Formation biblique

Tu ne modifies **pas** le backend. Si une route manque ou se comporte autrement que décrit ici, arrête-toi et signale-le. Ne le contourne pas.

## Avant de coder

1. Explore l'app existante : arborescence, gestion d'état, client HTTP, routage, thème, gestion des erreurs, stockage local et sécurisé, écrans Accueil, Événements et Mon église.
2. Réutilise ses conventions et ses composants : cartes, états de chargement, listes vides, messages d'erreur, pagination. N'ajoute une dépendance que si rien d'existant ne convient, et justifie-la.
3. Fais-moi valider un plan court (écrans, fichiers, dépendances) avant d'écrire le code.

## Conventions communes de l'API

- Base : `{API_BASE}/api/v1`. En production : `https://api.studiobeyam.net/api/v1`. Garde la base configurable comme aujourd'hui.
- Succès : `{ "success": true, "data": ... }`. Listes paginées : `{ "success": true, "data": [...], "meta": { "page", "per_page", "total", "last_page" } }`. `per_page` vaut 20 par défaut, 100 au maximum.
- Erreur : `{ "success": false, "error": { "code", "message", "fields"? } }`. Affiche `error.message`. Pour un `422`, place `error.fields` sous les champs concernés.
- Les dates sont en ISO 8601. Affiche-les en heure locale, en français.
- Les champs optionnels peuvent valoir `null`. Masque la ligne, n'invente pas de contenu.
- `429` signifie trop de requêtes. Affiche « Réessayez dans un instant » et ne relance pas automatiquement.
- Les lectures publiques sont mises en cache 60 s côté serveur. Une donnée peut donc avoir jusqu'à une minute de retard.

## Visibilité des raccourcis

Les sondages et formations sont réservés pour l'instant à l'église pilote (Niangon Révélation). La fiche église (`GET /churches/{slug}`) et `data.church` de `GET /home?for_church_id={uuid}` exposent :

- `is_revapp_pilot` (booléen)
- `show_polls` : affiche le raccourci « Sondages » seulement s'il vaut `true`
- `show_courses` : affiche le raccourci « Formation biblique » seulement s'il vaut `true`

Sans église de référence, ou avec une autre église, ces raccourcis restent masqués. Le calendrier et les inscriptions ne dépendent pas de ces réglages.

---

## 1. Inscriptions en ligne

**Où :** sur la fiche d'un événement et sur les séances d'une formation.

**Lecture :** `GET /events/{slug-ou-uuid}`. Seul ce détail contient le formulaire. La liste `/events` et les `sessions` d'une formation ne le contiennent pas : charge donc le détail avant d'ouvrir le formulaire.

Champs utiles :

| Champ                                                     | Usage                                                                                                                                   |
| --------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| `registration_enabled`                                    | `false` : aucun bloc inscription                                                                                                        |
| `registration_open`                                       | `true` : bouton « S'inscrire » actif. `false` avec `registration_enabled` à `true` : afficher « Inscriptions clôturées » ou « Complet » |
| `registration_deadline`                                   | ISO ou `null` : afficher « Inscriptions jusqu'au … »                                                                                    |
| `registration_capacity` / `registration_places_remaining` | `null` : illimité. Sinon, afficher « X places restantes »                                                                               |
| `registration_fields`                                     | champs personnalisés (voir plus bas)                                                                                                    |
| `registration_form_version`                               | à recopier tel quel dans l'envoi                                                                                                        |

**Formulaire.** Champs standards :

- `full_name` : obligatoire, 3 à 120 caractères
- `phone` : obligatoire, 8 à 15 chiffres, `+` initial permis. Les espaces, points et tirets sont acceptés et nettoyés par le serveur.
- `email` : facultatif
- `church_id` : facultatif, UUID d'une église de l'annuaire. Sinon `church_name` en texte libre.

Ajoute ensuite chaque champ de `registration_fields` (`id`, `label`, `type`, `required`, `options` pour `select`), dans l'ordre reçu :

- `text` : une ligne, 255 caractères au maximum
- `textarea` : plusieurs lignes, 2000 caractères au maximum
- `boolean` : interrupteur ou case. Envoyer `true` ou `false`.
- `select` : liste de choix. Envoyer le **libellé exact** de l'option.

**Textes juridiques (obligatoires)**, à afficher au-dessus du bouton d'envoi :

> Les informations obligatoires sont utilisées uniquement pour gérer votre inscription à cet événement. L'église et l'adresse e-mail restent facultatives lorsqu'elles sont indiquées comme telles. Les administrateurs autorisés de l'événement pourront consulter ces informations. Vous pouvez exercer vos droits depuis Paramètres > Confidentialité > Exercer mes droits.

- Case **obligatoire, non précochée** : « J'ai lu la Politique de confidentialité et je demande mon inscription à cet événement. » Le bouton reste inactif tant qu'elle n'est pas cochée. Le libellé contient un lien vers la politique de confidentialité.
- Si l'utilisateur renseigne une église, demande un **consentement distinct** par une seconde case non précochée. Sans cette case cochée, n'envoie ni `church_id` ni `church_name`.
- Ne préremplis pas l'église de référence sans ce consentement.

**Envoi :** `POST /events/{uuid}/register`

```json
{
    "full_name": "Awa Koné",
    "phone": "+2250700000000",
    "email": null,
    "church_id": "uuid-ou-absent",
    "registration_form_version": "<copié du détail>",
    "answers": { "<uuid-du-champ>": "valeur", "<uuid-booléen>": true }
}
```

- N'envoie jamais le champ `website` : c'est un piège anti-robots et il doit rester absent.
- N'envoie pas les champs facultatifs vides dans `answers`.
- `201` : affiche `data.message` (message de confirmation choisi par l'église), puis recharge le détail pour mettre à jour les places.
- `409 ALREADY_REGISTERED` : « Ce numéro est déjà inscrit à cet événement. »
- `409 EVENT_FULL` / `409 REGISTRATION_CLOSED` : message reçu, puis recharge le détail.
- `409 REGISTRATION_FORM_CHANGED` : recharge le détail, **conserve** les saisies des champs standards et signale que le formulaire a été mis à jour.
- `422` : erreurs par champ. Les clés de `answers` sont de la forme `answers.<uuid>`.
- `404 EVENT_NOT_FOUND` : l'événement a été retiré.
- Le serveur limite à 5 inscriptions par minute et 30 par heure par IP. Désactive le bouton pendant l'envoi pour éviter les doubles clics.

---

## 2. Calendrier annuel

**Où :** dans « Mon église » (ou là où l'app place l'agenda), raccourci « Calendrier ».

**Lecture :** `GET /events?church_id={uuid}&from=YYYY-MM-DD&to=YYYY-MM-DD&per_page=100`

- `from` et `to` vont ensemble. Les bornes sont **inclusives**. Un événement qui chevauche la période est inclus, même s'il a commencé avant ou se termine après.
- **Vue annuelle :** demande du 1er janvier au 31 décembre et suis `meta.last_page` jusqu'à la dernière page.
- **Vue mensuelle :** demande le mois affiché. Précharge éventuellement le mois suivant.
- `church_id` ne donne que les événements de l'église. Pour y ajouter les événements nationaux et du district, utilise `for_church_id` à la place, comme le fait déjà la liste des événements. Choisis le même comportement que l'onglet Événements actuel et dis-moi lequel tu as retenu.
- Les filtres existants restent combinables : `category_id`, `search`.
- Un événement sur plusieurs jours apparaît sur chacun de ses jours (`start_at` → `end_at`).

**Écran :**

- Navigation entre années et entre mois, avec un retour rapide à aujourd'hui.
- Pastilles sur les jours qui ont des événements. Un toucher sur un jour liste ses événements, qui ouvrent la fiche existante.
- Liste vide : « Aucune activité prévue pour cette période. »
- Sans église de référence : invite à en choisir une, en réutilisant l'écran existant.

---

## 3. Sondages anonymes

**Où :** raccourci « Sondages » (si `show_polls`) et carte sur l'accueil.

**Carte d'accueil :** `GET /home?for_church_id=…` renvoie `data.active_poll`, qui vaut `null` ou `{ id, title, closes_at }`. Affiche une seule carte tant que `closes_at` n'est pas atteint. Un toucher ouvre le détail.

**Listes :**

- En cours : `GET /polls?for_church_id={uuid}&state=active`
- Clôturés : `GET /polls?for_church_id={uuid}&state=closed`
- `for_church_id` est **obligatoire** : sans lui, la réponse est un `422`. Pour une église non pilote, la liste est vide.

**Détail :** `GET /polls/{id}`

```json
{
    "id": "uuid",
    "title": "…",
    "description": "…ou null",
    "is_open": true,
    "opens_at": "…",
    "closes_at": "…",
    "question_version": "<64 caractères hexadécimaux>",
    "questions": [
        {
            "label": "Votre tranche d'âge ?",
            "type": "single",
            "choices": ["18-25", "26-40", "41+"]
        },
        {
            "label": "Activités souhaitées",
            "type": "multiple",
            "choices": ["Chorale", "Jeunesse", "Évangélisation"]
        }
    ],
    "results_available": false
}
```

- `single` : boutons radio, exactement un choix. `multiple` : cases à cocher, au moins un choix.
- Toutes les questions sont obligatoires.

**Identifiant d'installation :**

- Génère **une seule fois** un UUID v4 `installation_id`, propre aux sondages, et conserve-le en stockage sécurisé.
- Il doit être distinct du `subject_id` des consentements et de tout autre identifiant.
- Ne l'affiche jamais et ne l'envoie à aucune autre route.

**Vote :** `POST /polls/{id}/vote`

```json
{
    "installation_id": "uuid",
    "question_version": "<copié du détail>",
    "answers": [[0], [0, 2]]
}
```

- `answers` suit l'ordre des questions. Chaque élément liste les **index** des choix, à partir de 0.
- `201 { "voted": true }` : remercie, puis mémorise localement que ce sondage a reçu une réponse, pour afficher « Vous avez déjà répondu » sans renvoyer de vote. L'API n'offre pas de route « ai-je voté ? ».
- `409 ALREADY_VOTED` : marque le sondage comme répondu et affiche le message.
- `409 POLL_CLOSED` : affiche le message et passe en mode lecture seule.
- `409 POLL_CHANGED` : recharge le détail, efface les réponses et demande de répondre à nouveau.
- `422` : réponse invalide, à afficher sur la question concernée.
- Le serveur limite à 15 votes par minute et par IP. Désactive le bouton pendant l'envoi.

**Résultats :** si `results_available` vaut `true` (sondage clôturé et résultats publiés par l'église), lis `GET /polls/{id}/results` :

```json
{
    "total": 42,
    "questions": [
        {
            "label": "…",
            "choices": [{ "label": "…", "votes": 10, "percentage": 23.8 }]
        }
    ]
}
```

- Affiche des barres horizontales avec le pourcentage et le nombre de votes, plus le nombre total de participants.
- Pour une question `multiple`, ajoute la mention « Plusieurs réponses possibles : le total peut dépasser 100 % ».
- Si `results_available` vaut `false`, n'appelle pas la route, qui répondrait `404`. Affiche « Les résultats ne sont pas encore publiés. »

---

## 4. Formation biblique

**Où :** raccourci « Formation biblique » dans « Mon église » (si `show_courses`).

**Catalogue :** `GET /courses?for_church_id={uuid}`, avec un filtre facultatif `&category_id={uuid}`.

- `for_church_id` est obligatoire. Tri par titre, paginé.
- Chaque élément contient `id`, `title`, `description`, `trainer`, `level`, `duration`, `category { id, name… }` et `cover` (image, ou `null`).
- Filtre par catégorie : construis les puces à partir des catégories présentes dans les résultats.

**Fiche :** `GET /courses/{id}`, chargée à l'ouverture.

- Texte : `description`, `objectives`, `trainer`, `level`, `duration`, `requirements`, `programme`. Chacun peut valoir `null`.
- **Programme** et **Supports de cours** sont des sections **repliables**.
- `sessions` : liste d'événements de l'église, au même format que `/events`. Chaque séance ouvre la fiche événement existante, qui permet de s'inscrire avec le flux du §1.
- `documents` : `[ { id, title, file_size, display_order, url } ]`, triés par `display_order`.
    - Affiche le titre et la taille lisible (Ko ou Mo).
    - Un toucher ouvre `url` dans un lecteur PDF intégré, avec une option de téléchargement ou de partage.
    - Les fichiers peuvent atteindre 15 Mio : affiche une progression et gère l'échec réseau avec un bouton « Réessayer ».
    - L'URL est publique : n'ajoute aucun en-tête d'authentification.

---

## 5. Notifications liées

**Ouvrir le bon écran.** Le `data` FCM et `GET /notifications` portent `type` et l'identifiant lié. Au toucher, que l'app soit ouverte, en arrière-plan ou fermée :

| `type`           | Champ      | Écran                                     |
| ---------------- | ---------- | ----------------------------------------- |
| `POLL` (nouveau) | `poll_id`  | détail du sondage (`GET /polls/{id}`)     |
| `EVENT`          | `event_id` | fiche événement, avec l'inscription du §1 |
| `NEWS`           | `news_id`  | fiche actualité                           |

Si le contenu renvoie `404` (retiré, sondage clôturé…), afficher « Ce contenu n'est plus disponible » au lieu d'un écran vide.

**Historique limité dans le temps.** `GET /notifications` ne renvoie que les notifications encore utiles. Elles disparaissent :

- à la date d'expiration choisie par l'admin ;
- à la fin de l'événement lié ;
- à la clôture du sondage lié ;
- quand l'actualité liée est retirée ;
- 7 jours après l'envoi pour le verset et la méditation du jour.

Chaque élément expose `expires_at` (ISO 8601 ou `null`). Si l'app garde une copie locale des notifications, elle :

- retire chaque copie dont `expires_at` est passé ;
- resynchronise sa liste avec l'API à chaque ouverture de l'écran Notifications, car l'API reste la référence.

Une notification déjà affichée dans la barre du téléphone ne peut pas être retirée : seul l'historique dans l'app est concerné.

---

## Hors périmètre

- Toute modification du backend ou du panel admin.
- Les comptes utilisateurs : l'app reste sans connexion pour les fidèles.
- La fonctionnalité « Nouveau à l'église » : elle n'est pas encore définie côté backend.

## Critères d'acceptation

- Les quatre fonctionnalités marchent contre l'API locale (Docker, `http://<IP-du-PC>:8000/api/v1`), avec l'église pilote choisie comme église de référence.
- Avec une église non pilote, les raccourcis Sondages et Formation biblique sont masqués, et le calendrier comme les inscriptions fonctionnent toujours.
- Tous les codes d'erreur listés ci-dessus sont traités avec un message en français.
- Chaque écran gère le chargement, la liste vide, l'erreur réseau et le `null`.
- Les cases de consentement ne sont jamais précochées.
- Les tests ou l'analyse statique déjà présents dans l'app passent. Ajoute des tests unitaires pour :
    - la construction de `answers` des sondages ;
    - la construction de `answers` des inscriptions ;
    - le découpage d'une année en pages et en jours du calendrier.

## Livraison

Résume ce qui a été fait, fichier par fichier, et liste ce qui reste ou ce qui pose question. Ne pousse rien, ne publie pas de build et n'envoie rien en production sans mon accord.
