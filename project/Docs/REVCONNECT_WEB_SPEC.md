# RevConnect — Spécification du portail web

Spécification de référence fournie le 15 décembre 2026 pour transformer le site public de l’Église Foursquare Niangon Révélation en média chrétien professionnel.

## Résultat attendu

- Conserver Laravel, l’API v1, les modèles, les médias, le cache, les permissions et la compatibilité mobile existants.
- Créer une identité éditoriale RevConnect inspirée de la hiérarchie de Jeune Afrique, sans reprendre sa marque.
- Utiliser la palette `#B7192B`, `#901322`, `#171717`, `#FFFFFF`, `#F5F5F5`, `#666666`, `#E5E5E5`, avec une police éditoriale serif et Inter pour l’interface.
- Fournir un site responsive, indexable, WCAG 2.2 AA, administrable, sans contenu éditorial codé en dur.
- Ajouter un header à trois niveaux, un footer complet et une page d’accueil éditoriale en grille de 12 colonnes.
- Exposer les contenus existants sous les routes publiques demandées : actualités, vie de l’église, foi, événements, calendrier, programme, formations, témoignages, dossiers, médias, église, recherche et pages légales.
- Enrichir les articles avec métadonnées, auteur, lecture, image, partage, tags, similaires et contenus les plus lus.
- Ajouter à l’administration une section « Gestion du site web » couvrant tableau de bord, publications, blocs d’accueil, navigation, apparence, informations de l’église, événements, médiathèque, communauté et SEO.
- Réutiliser et étendre les rôles/permissions, journaliser les actions sensibles et protéger strictement les données personnelles.

## Ordre imposé

1. Analyse de l’existant.
2. Layout global et design system.
3. Paramètres et sections dynamiques.
4. Page d’accueil.
5. Pages éditoriales.
6. Intégration des modules existants.
7. Administration et permissions.
8. SEO, responsive et sécurité.
9. Tests et corrections.

## Contraintes d’exécution

- Migrations additives uniquement ; aucune perte de données.
- Pas de backend, base ou dépendance parallèle inutile.
- Pas de statistiques fictives en production.
- Les sections vides sont masquées proprement.
- Images optimisées et chargées paresseusement hors contenu prioritaire.
- Validation serveur, CSRF/XSS, contrôle d’accès, rate limiting et téléversements sécurisés.
- Préserver toutes les fonctionnalités existantes et ne rien publier en production.
