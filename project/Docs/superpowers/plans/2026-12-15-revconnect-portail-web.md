# RevConnect Portail Web Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Transformer le frontend public et le panel existants en portail éditorial RevConnect administrable, tout en conservant l’API mobile et les données actuelles.

**Architecture:** Étendre le monolithe Laravel existant : Blade pour le web public indexable, Inertia/React pour l’administration, modèles et API v1 partagés. Ajouter des tables de configuration éditoriale et les champs de publication manquants via migrations additives, puis alimenter les vues publiques exclusivement depuis ces données.

**Tech Stack:** Laravel 12, PHP 8.2, Blade, Inertia.js, React 19, Tailwind CSS 4, Pest, Vite.

**Spec:** `Docs/REVCONNECT_WEB_SPEC.md`

## Global Constraints

- Palette RevConnect : `#B7192B`, `#901322`, `#171717`, `#FFFFFF`, `#F5F5F5`, `#666666`, `#E5E5E5`.
- Titres serif éditoriaux ; interface en Inter ; fond majoritairement blanc ; aucun effet décoratif excessif.
- Conteneur public de 1280 px maximum et grille éditoriale de 12 colonnes.
- Réutiliser les modèles, API, médias, permissions, cache et administration existants.
- Migrations non destructives et compatibilité de l’application mobile préservée.
- Aucun contenu éditorial ou institutionnel codé en dur dans les composants publics.
- Responsive, WCAG 2.2 AA, SEO indexable, cache invalidé après mutation et formulaires limités.

## Review Focus

- Une base vide doit masquer chaque bloc sans casser la grille ni produire de requêtes nulles.
- Un contenu futur, brouillon ou archivé ne doit jamais apparaître publiquement ni dans le sitemap.
- Les routes historiques `/actualites/{slug}` et `/notre-eglise` doivent rester compatibles pendant l’ajout des nouvelles URL.
- Un administrateur territorial ne doit ni lire ni modifier les réglages ou contenus hors de son périmètre.
- Les métadonnées, images et URL doivent rester valides quand les champs optionnels sont absents.

---

### Task 1: Contrats publics et compatibilité des routes

**Files:**

- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/Web/SiteController.php`
- Modify: `tests/Feature/SitePagesTest.php`

**Interfaces:**

- Consumes: modèles `News`, `Event`, `DailyVerse`, `DailyMeditation`, `Course`, `Poll`, `Church`, `DiscoverSection`.
- Produces: routes nommées stables et méthodes de contrôleur pour toutes les pages publiques disponibles.

- [ ] Écrire les tests de réponse, cache, brouillons, alias historiques, recherche et sections vides.
- [ ] Exécuter `php artisan test tests/Feature/SitePagesTest.php` et vérifier l’échec attendu sur les nouvelles routes.
- [ ] Ajouter les routes et requêtes minimales, avec pagination et relations chargées explicitement.
- [ ] Réexécuter le test ciblé jusqu’au vert.

### Task 2: Schéma éditorial et paramètres dynamiques

**Files:**

- Create: `database/migrations/2026_12_15_000001_add_revconnect_editorial_fields.php`
- Create: `database/migrations/2026_12_15_000002_create_site_sections_and_navigation.php`
- Create: `app/Models/SiteSection.php`
- Create: `app/Models/SiteNavigationItem.php`
- Modify: `app/Models/News.php`
- Modify: `app/Models/Setting.php`
- Test: `tests/Feature/RevConnectSettingsTest.php`

**Interfaces:**

- Consumes: `Setting::read/write`, médias existants et mécanisme `RefreshesPublicCache`.
- Produces: champs éditoriaux d’article, réglages de marque/SEO/footer et blocs d’accueil ordonnables.

- [ ] Écrire les tests de valeurs par défaut, validation, ordre, visibilité et invalidation du cache.
- [ ] Vérifier l’échec du test ciblé.
- [ ] Créer les migrations additives, modèles, relations et règles de validation.
- [ ] Vérifier les tests et `php artisan migrate --pretend`.

### Task 3: Design system, header et footer RevConnect

**Files:**

- Modify: `resources/views/site/layout.blade.php`
- Modify: `public/site/site.css`
- Modify: `public/site/site.js`
- Create: `resources/views/site/partials/editorial-header.blade.php`
- Create: `resources/views/site/partials/editorial-footer.blade.php`
- Test: `tests/Feature/RevConnectLayoutTest.php`

**Interfaces:**

- Consumes: réglages, navigation et informations d’église de Task 2.
- Produces: layout public responsive, accessible, sticky, recherche et menu mobile.

- [ ] Écrire les tests du logo, des trois niveaux, des liens dynamiques et de l’accessibilité structurelle.
- [ ] Vérifier l’échec.
- [ ] Implémenter les variables CSS, la typographie, le header, le footer et les interactions clavier/mobile.
- [ ] Vérifier les tests, puis compiler avec `npm run build`.

### Task 4: Accueil éditorial dynamique

**Files:**

- Modify: `app/Http/Controllers/Web/SiteController.php`
- Modify: `resources/views/site/home.blade.php`
- Create: `resources/views/site/partials/editorial-card.blade.php`
- Create: `resources/views/site/partials/section-heading.blade.php`
- Test: `tests/Feature/RevConnectHomeTest.php`

**Interfaces:**

- Consumes: blocs activés/ordonnés, contenus publiés et médias optimisés.
- Produces: accueil 12 colonnes avec une, actualités, verset, vie, agenda, foi, dossiers, TV, formations, église, application et newsletter.

- [ ] Écrire les tests de hiérarchie, ordre, limites, déduplication et masquage des blocs vides.
- [ ] Vérifier l’échec.
- [ ] Construire le view-model et les composants Blade réutilisables.
- [ ] Vérifier les tests ciblés et les requêtes chargées sans N+1.

### Task 5: Pages éditoriales et SEO article

**Files:**

- Modify: `resources/views/site/news-index.blade.php`
- Modify: `resources/views/site/news-show.blade.php`
- Create: `resources/views/site/search.blade.php`
- Create: `resources/views/site/content-index.blade.php`
- Create: `resources/views/site/content-show.blade.php`
- Modify: `resources/views/site/sitemap.blade.php`
- Test: `tests/Feature/RevConnectEditorialPagesTest.php`

**Interfaces:**

- Consumes: routes de Task 1 et champs de Task 2.
- Produces: listes filtrables, article complet, recherche, Open Graph, canonicals, JSON-LD et sitemap enrichi.

- [ ] Écrire les tests des métadonnées, contenu riche assaini, temps de lecture, similaires, plus lus et pagination.
- [ ] Vérifier l’échec.
- [ ] Implémenter les templates et requêtes sans dupliquer les sources de contenu.
- [ ] Vérifier les tests ciblés.

### Task 6: Modules existants sur le web public

**Files:**

- Modify: `resources/views/site/events-index.blade.php`
- Modify: `resources/views/site/event-show.blade.php`
- Modify: `resources/views/site/meditations-index.blade.php`
- Create: `resources/views/site/courses-index.blade.php`
- Create: `resources/views/site/course-show.blade.php`
- Create: `resources/views/site/church-life.blade.php`
- Test: `tests/Feature/RevConnectModulesTest.php`

**Interfaces:**

- Consumes: événements/inscriptions, méditations, formations, sondages, découverte et église déjà exposés par l’API.
- Produces: agenda, programme, foi, formations, médias, pastorat et pages institutionnelles cohérentes.

- [ ] Écrire les tests de visibilité, inscription, filtres, contenus optionnels et états vides.
- [ ] Vérifier l’échec.
- [ ] Ajouter les vues et adaptations de contrôleur minimales.
- [ ] Vérifier les tests ciblés.

### Task 7: Administration « Gestion du site web »

**Files:**

- Modify: `app/Http/Controllers/DashboardController.php`
- Modify: `resources/js/pages/dashboard.tsx`
- Modify: `resources/js/components/app-sidebar.tsx`
- Create: `app/Http/Controllers/SiteManagementController.php`
- Create: `resources/js/pages/site-management/index.tsx`
- Create: `resources/js/pages/site-management/appearance.tsx`
- Create: `resources/js/pages/site-management/homepage.tsx`
- Modify: `routes/web.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/RevConnectAdminTest.php`

**Interfaces:**

- Consumes: API admin, policies, audit logs, réglages et blocs des Tasks 1–2.
- Produces: statistiques réelles, formulaires de configuration, navigation du panel et gestion ordonnée des blocs.

- [ ] Écrire les tests d’autorisation, statistiques, mutations, validation et journalisation.
- [ ] Vérifier l’échec.
- [ ] Implémenter contrôleurs, routes, pages Inertia et composants de formulaires réutilisables.
- [ ] Vérifier les tests ciblés et `npm run build`.

### Task 8: Rôles éditoriaux et permissions granulaires

**Files:**

- Modify: `app/Enums/AdminRole.php`
- Modify: `app/Models/User.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `app/Policies/*Policy.php`
- Create: `database/migrations/2026_12_15_000003_extend_editorial_roles.php`
- Test: `tests/Feature/RevConnectPermissionsTest.php`

**Interfaces:**

- Consumes: périmètres existants et `AuditLog`.
- Produces: administrateur du site, rédacteur en chef, rédacteur, média et pastoral avec capacités explicites.

- [ ] Écrire une matrice de tests création/modification/validation/publication/suppression/configuration par rôle.
- [ ] Vérifier l’échec.
- [ ] Ajouter les rôles de manière rétrocompatible et centraliser les capacités dans les policies/gates.
- [ ] Vérifier les tests ciblés.

### Task 9: Sécurité, accessibilité et vérification finale

**Files:**

- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `resources/views/errors/404.blade.php`
- Modify: `resources/views/errors/500.blade.php`
- Modify: `tests/Feature/SitePagesTest.php`
- Create: `tests/Feature/RevConnectSecurityTest.php`

**Interfaces:**

- Consumes: toutes les fonctionnalités précédentes.
- Produces: garde-fous de formulaires, pages d’erreur de marque et preuve de livraison.

- [ ] Écrire les tests de rate limiting, XSS, permissions, erreurs, absence de cookies publics et cache.
- [ ] Vérifier l’échec puis implémenter les protections minimales.
- [ ] Exécuter `php artisan test` et corriger toute régression.
- [ ] Exécuter `vendor/bin/pint --test`, `npm run build` et `php artisan route:list`.
- [ ] Comparer chaque exigence de `Docs/REVCONNECT_WEB_SPEC.md` aux changements et noter explicitement les éventuels écarts.
