# API v1 — guide court pour l'IA frontend

Construis le front Foursquare Côte d'Ivoire avec cette API Laravel. Base de production : `https://api.studiobeyam.net/api/v1`. En local ([DOCKER.md](DOCKER.md)), remplacer seulement cette base par `http://127.0.0.1:8000/api/v1`. Sur un téléphone Android branché en USB, lancer d'abord `adb reverse tcp:8000 tcp:8000` ; en Wi-Fi, utiliser `http://<IP du PC>:8000/api/v1`. Envoyer `Accept: application/json`. Les routes publiques ci-dessous ne demandent pas de connexion.

## Lire les réponses

- Objet : `{ "success": true, "data": { ... } }` ; liste : `{ "success": true, "data": [ ... ], "meta": { "page": 1, "per_page": 20, "total": 42, "last_page": 3 } }`.
- Utiliser `data`, pas la réponse entière, pour alimenter les composants. Les listes acceptent `page` et `per_page` (20 par défaut, 100 maximum).
- Erreur : `{ "success": false, "error": { "code": "...", "message": "..." } }`. Une erreur `422` ajoute `error.fields` avec les messages de validation par champ.

```js
const base = 'https://api.studiobeyam.net/api/v1';
const response = await fetch(`${base}/home`, {
    headers: { Accept: 'application/json' },
});
const json = await response.json();
if (!response.ok || !json.success)
    throw new Error(json.error?.message ?? 'Erreur API');
const home = json.data;
```

## Routes publiques

| Écran / besoin | Requête                 | Données principales                                                                                                           |
| -------------- | ----------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| Accueil        | `GET /home`             | `daily_verse`, `social_links`, `donation_url`, `banners`, `featured_news`, `featured_event`, `latest_news`, `upcoming_events` |
| Versets        | `GET /verses`           | Historique paginé des versets publiés, du plus récent au plus ancien                                                          |
| Verset du jour | `GET /verses/today`     | Verset national du jour ou `data: null`                                                                                       |
| Méditations    | `GET /meditations`      | Historique paginé (extraits), du plus récent au plus ancien                                                                   |
| Méditation     | `GET /meditations/{id}` | Texte complet (`content` HTML) ; `GET /meditations/today` pour celle du jour ou `data: null`                                  |
| Découvrir      | `GET /discover`         | Rubriques institutionnelles publiées, dans leur ordre d’affichage                                                             |
| Rubrique       | `GET /discover/{key}`   | Texte, images et responsables publiés pour `national-office`                                                                  |
| Actualités     | `GET /news`             | Liste paginée ; filtres `search`, `scope`, `district_id`, `church_id`                                                         |
| Actualité      | `GET /news/{slug}`      | Détail, notamment `content`                                                                                                   |
| Événements     | `GET /events`           | Liste paginée ; filtres `search`, `status=upcoming` (ou `ongoing`, `past`), `scope`, `district_id`, `church_id`               |
| Événement      | `GET /events/{slug}`    | Détail de l'événement                                                                                                         |
| Districts      | `GET /districts`        | Liste paginée ; chaque district a `id`, `name`, `churches_count` (églises actives)                                            |
| Églises        | `GET /churches`         | Liste paginée ; filtres `search`, `district_id`, `commune`                                                                    |
| Église         | `GET /churches/{slug}`  | Détail, dont `district`, `image`, coordonnées et contacts éventuels                                                           |

Pour les détails publics, utiliser le **slug** dans l'URL ; les identifiants des objets et des filtres sont des UUID. Les listes publiques ne montrent que les contenus publiés et les structures actives.

**Église de référence (sans compte)** : stocker l'`id` de l'église choisie et l'envoyer en `for_church_id` sur `/home`, `/news`, `/events` et `/notifications` : on reçoit le national, le district et l'église. Sans église : `/home` ne montre que le national. Au premier lancement, proposer `data.launch_church` de `/home`. Quand l'église change, renvoyer aussi `POST /devices` avec le nouveau `church_id` (notifications).

Filtres Actus/Événements : Toutes = `for_church_id`, National = `scope=NATIONAL`, District = `scope=DISTRICT`, Mon église = `scope=CHURCH`. Chaque élément porte `source.label` (« Foursquare Côte d'Ivoire », nom du district ou de l'église) et `category?.name`.

Historique des notifications : `GET /notifications?for_church_id=…` ; ouvrir `news_slug` ou `event_slug`. Les détails acceptent aussi l'identifiant (`/news/{id}`).

Inscription à un événement si `registration_open` est vrai : `POST /events/{slug}/register` avec `full_name`, `phone`, `email?`, `church_id?`. Réponses : `201`, `409 ALREADY_REGISTERED`, `409 REGISTRATION_CLOSED`, `422` (champs invalides).

Hiérarchie : districts → églises. Le niveau Zone n'existe plus : `GET /zones`, les filtres `zone_id`, le champ `zone` des églises et `zones_count` des districts ont été retirés. Portées possibles : `NATIONAL`, `DISTRICT`, `CHURCH`.

## Champs utiles au front

- Actualité : `title`, `slug`, `excerpt`, `published_at`, `cover?.url`. `content` est présent sur la route de détail ; on peut aussi demander `?full=1` sur `/news`.
- Événement : `title`, `slug`, `description`, `start_at`, `end_at`, `time_status` (`UPCOMING`, `ONGOING`, `PAST`), `venue_name`, `commune`, `cover?.url`.
- Église : `name`, `slug`, `pastor_name`, `pastor_photo?.url`, `assistant_pastor_name`, `assistant_pastor_photo?.url` (toujours présents, `null` si vides), `address`, `commune`, `quartier`, `district?.name`, `image?.url`, `latitude`, `longitude`, `secretariat_phone`, `official_whatsapp`.
- Bannière : `title`, `subtitle`, `media?.url`, `button_text`, `link_type`, puis `news_id`, `event_id`, `church_id` ou `external_url` selon le lien. Les liens internes donnent un **ID**, tandis que les routes de détail publiques demandent un **slug** : retrouver le slug dans des données déjà chargées ou prévoir une évolution de l'API.
- Une image peut être absente et `media.url` peut être relatif : le résoudre par rapport à l'origine de l'API. Les dates sont au format ISO 8601.

## Si le front comprend une administration

`POST /auth/login` avec `{ "email": "...", "password": "..." }` renvoie `data.user` et `data.token`. Envoyer ensuite `Authorization: Bearer <token>` à `GET /auth/me`, `POST /auth/logout` et aux routes `/admin/*`. Ne pas utiliser ces routes pour le site public.

Les ressources admin `districts`, `churches`, `news`, `events`, `banners`, `notifications`, `verses` et `national-leaders` ont des routes de liste, création, détail, modification (`PATCH`) et suppression. `discover-sections` expose uniquement liste, détail et modification, car ses six rubriques sont fixes. `POST /admin/media` accepte un formulaire multipart avec le champ `file` (JPEG, PNG ou WebP, 5 Mo maximum). `POST /devices` est public et sert à enregistrer un token FCM avec `fcm_token` et `platform` (`android`, `ios` ou `web`).

Le champ `daily_verse` de `/home` est national et ne dépend jamais de `for_church_id`. Une notification de type `DAILY_VERSE` contient `daily_verse_id`, son titre est `Verset du jour · {reference}` et son corps le texte du verset ; ouvrir cette notification mène à l’historique des versets. Une notification `DAILY_MEDITATION` contient `daily_meditation_id` : l’ouvrir mène au détail `GET /meditations/{id}`. `/home` contient aussi `daily_meditation` (sans `content`). Une notification `POLL` contient `poll_id` : l’ouvrir mène au détail `GET /polls/{id}`.

**Historique limité dans le temps.** `GET /notifications` ne renvoie que les notifications encore utiles : elles disparaissent à leur date `expires_at` choisie dans le panel, à la fin de l’événement lié, à la clôture du sondage lié, quand l’actualité liée n’est plus publiée, et 7 jours après l’envoi pour le verset et la méditation du jour. Une notification supprimée dans le panel, ou dont l’actualité, l’événement, le sondage, le verset ou la méditation est supprimé, disparaît aussitôt. Chaque élément expose `expires_at` (ISO 8601 ou `null`) : si l’application garde des copies locales, elle les retire après cette date et resynchronise sa liste avec l’API, qui reste la référence (une suppression ou une actualité dépubliée n’a pas de date connue d’avance).

**Vérifier les copies locales.** `GET /notifications?for_church_id=…&ids=uuid1,uuid2,…` (100 identifiants au plus, séparés par des virgules, `422` au-delà) ne renvoie que celles de ces notifications encore visibles, sur une seule page. L’application efface toute copie absente de la réponse : supprimée, expirée ou devenue inutile. Envoyer le même `for_church_id` que pour l’historique. À faire à l’ouverture de l’écran des notifications et au retour de l’application au premier plan. La notification déjà affichée dans la barre système du téléphone n’est pas concernée.

Chaque image (`cover`, `image`…) fournit `url` (1600 px au plus) et `thumb_url` (miniature WebP de 600 px) : utiliser `thumb_url` dans les listes et cartes, `url` en plein écran. Les lectures publiques peuvent avoir jusqu’à 60 s de retard (cache serveur et cache de l’hébergeur).

Afficher les états de chargement, les listes vides et `error.message`. Gérer `401` comme une déconnexion admin, `404` comme un contenu introuvable et `422` avec `error.fields`. Les champs optionnels peuvent être `null` : ne pas inventer de contenu. Pour les autres détails, voir [API.md](API.md).

## Inscriptions, calendrier, sondages et formations REVAPP

Les sondages et formations sont activés pour l'église pilote Niangon Révélation.
Le serveur identifie cette église par `REVAPP_PILOT_CHURCH_SLUG`, qui reprend par
défaut le slug du seeder de lancement. La fiche église expose `is_revapp_pilot`
pour permettre à Flutter d'afficher les entrées de navigation réservées au pilote.

**Visibilité et navigation.** La fiche église et `data.church` sur `GET /home`
exposent `show_polls` et `show_courses`. Ces réglages valent `true` par défaut
pour l'église pilote et sont exposés à `false` pour les autres églises. Un
administrateur habilité peut modifier l'un ou l'autre via
`PATCH /admin/churches/{id}`, en envoyant de vrais booléens JSON. Quand un
réglage vaut `false`, masquer le raccourci correspondant. La publication de
chaque contenu est indépendante, et un détail publié déjà partagé reste accessible.
Sur l'accueil, `active_poll` vaut `null` ou contient seulement `id`, `title`
et `closes_at`. Utiliser cet aperçu pour une seule carte tant que l'heure de
clôture n'est pas atteinte. Charger les questions au toucher avec
`GET /polls/{id}`. Dans Mon église, charger le catalogue au toucher sur
Formation biblique, puis les supports à l'ouverture de la fiche. Présenter
Programme et Supports de cours comme des sections repliables.

**Inscriptions personnalisées.** Le détail `GET /events/{slug-ou-uuid}` fournit
`registration_enabled`, `registration_open`, `registration_deadline` (ISO 8601 ou
`null`), `registration_capacity`, `registration_places_remaining` (`null` pour
une capacité illimitée) et `registration_fields`. Chaque champ a un UUID `id`,
un `label`, un `type` (`text`, `textarea`, `boolean` ou `select`), un booléen
`required` et, pour `select`, une liste `options`. Les champs standards restent
identiques. Dans `POST /events/{id}/register`, envoyer `answers` sous forme d'objet
associant chaque UUID à sa valeur. Pour `boolean`, envoyer `true` ou `false`.
Pour `select`, envoyer le libellé exact. Recopier `registration_form_version`
du détail pour tout formulaire personnalisé. Si le serveur renvoie
`409 REGISTRATION_FORM_CHANGED`, recharger la fiche. La confirmation est dans
`data.message`.
Une capacité atteinte donne `409 EVENT_FULL`, une inscription clôturée donne
`409 REGISTRATION_CLOSED` et une réponse invalide donne `422`.
Les réponses personnelles restent dans le périmètre administratif. Pour un
événement du pilote, le super administrateur doit attribuer la consultation et,
si nécessaire, le droit d'export séparément dans la fiche de l'administrateur.
Le panel modifie les champs sur la fiche événement. Retirer un champ ne supprime
pas les réponses déjà reçues.

**Calendrier.** Appeler `GET /events?church_id={uuid}&from=2027-01-01&to=2027-01-31`.
Les bornes au format `YYYY-MM-DD` sont inclusives et les événements chevauchant
la période sont inclus. Pour la vue annuelle, demander l'année entière et suivre
`meta.last_page`. Les filtres et le détail d'événement existants restent utilisables.

**Sondages anonymes.** `GET /polls?for_church_id={uuid}&state=active` liste les
sondages ouverts et `state=closed` les sondages clôturés. Le détail
`GET /polls/{id}` contient `questions` (libellé, type `single` ou `multiple`,
liste de choix) et `question_version`. Envoyer à `POST /polls/{id}/vote` un
`installation_id` (UUID stable et distinct des autres fonctionnalités),
`question_version` recopiée du détail et `answers` dans l'ordre des questions,
par exemple `[[0], [0, 2]]`. Les index des choix commencent à zéro. La limitation
est par installation. Les erreurs de conflit possibles sont `ALREADY_VOTED`,
`POLL_CLOSED` et `POLL_CHANGED`. Quand `results_available` est vrai,
`GET /polls/{id}/results` renvoie les agrégats par question et le nombre de
participants. Pour une question à choix multiple, la somme des pourcentages peut
dépasser 100 %.

**Formations bibliques.** `GET /courses?for_church_id={uuid}` liste les formations
publiées, avec un filtre facultatif `category_id`. `GET /courses/{id}` fournit
le programme, les `sessions` (événements de la même église) et les `documents`
PDF publiés, dans l'ordre prévu. Chaque document fournit `id`, `title`,
`file_size`, `display_order` et `url`. Utiliser `url` pour charger le fichier
dans le lecteur PDF ou le télécharger. Pour une session, utiliser son UUID
d'événement et la route d'inscription habituelle. Le panel permet d'enregistrer
la formation, d'y associer des événements, puis d'ajouter et de publier ses PDF
(15 Mio maximum par fichier, sous réserve des limites PHP du serveur).

## Confidentialité et consentements

L’application génère une fois un UUID aléatoire `subject_id`, le conserve dans son stockage sécurisé et l’utilise uniquement pour les événements de consentement. Chaque action utilise aussi un nouvel UUID `action_id` afin qu’une nouvelle tentative réseau ne crée pas de doublon.

Accorder un consentement :

```http
POST /privacy/consents
```

```json
{
    "action_id": "UUID unique de cette action",
    "subject_id": "UUID stable de cette installation",
    "purpose": "PUSH_NOTIFICATIONS",
    "policy_version": "2026-11-26",
    "platform": "android",
    "church_id": null,
    "event_id": null
}
```

Retirer un consentement avec un **nouvel** `action_id` :

```http
POST /privacy/consents/withdrawals
```

Les finalités acceptées sont `CHURCH_PERSONALIZATION`, `PUSH_NOTIFICATIONS` et `EVENT_CHURCH_ASSOCIATION`. Les plateformes sont `android`, `ios` et `web`. `church_id` et `event_id` sont facultatifs et servent à conserver le contexte exact du consentement. Un même `action_id` rejoué renvoie le premier enregistrement sans créer de doublon.

Demande d’accès, rectification, suppression, opposition ou portabilité :

```http
POST /privacy/data-requests
```

```json
{
    "type": "DELETION",
    "full_name": "Jean Kouassi",
    "phone": "+2250708091011",
    "email": null,
    "event_id": null,
    "details": "Inscription concernée et informations utiles.",
    "privacy_notice_version": "2026-11-26"
}
```

`phone` ou `email` est obligatoire. La réponse `201` contient une référence `DCP-...` à afficher et à faire conserver à l’utilisateur. L’API ne permet volontairement pas de relire publiquement la demande ni les données personnelles associées.
