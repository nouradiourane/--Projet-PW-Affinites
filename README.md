# Affinités — Projet de Programmation Web

## Lancement avec Docker

Prérequis : Docker et Docker Compose.

Depuis le dossier qui contient `docker-compose.yml` :

```bash
docker compose up -d --build
docker compose exec app sh -lc "cd /var/www/Affinites && composer install"
docker compose exec app sh -lc "cd /var/www/Affinites && php bin/console doctrine:database:create --if-not-exists"
docker compose exec app sh -lc "cd /var/www/Affinites && php bin/console doctrine:migrations:migrate --no-interaction"
docker compose exec app sh -lc "cd /var/www/Affinites && php bin/console app:charger-profils"
```

Attendre que MySQL soit prêt avant les commandes Doctrine.

- Site : http://localhost:8000
- phpMyAdmin : http://localhost:8081

Pour arrêter les conteneurs :

```bash
docker compose down
```

Pour supprimer également les données MySQL de démonstration :

```bash
docker compose down -v
```

## Routes

Routes relevées dans les attributs `#[Route]` des contrôleurs. Vérifier la liste effective dans l'environnement Docker avec :

```bash
docker compose exec app sh -lc "cd /var/www/Affinites && php bin/console debug:router"
```

| Méthode | Chemin | Nom |
|---|---|---|
| GET | `/profils` | `profil_index` |
| GET | `/profils/{id}` | `profil_show` |
| GET, POST | `/profils/nouveau` | `profil_nouveau` |
| GET, POST | `/profils/{id}/modifier` | `profil_modifier` |
| GET | `/decouvrir` | `profil_decouvrir` |
| GET | `/coeur` | `app_coeur` |
| POST | `/profils/{id}/coeur` | `coeur_envoyer` |
| GET | `/mes-coeurs` | `coeur_mes_coeurs` |
| POST | `/coeurs/{id}/retirer` | `coeur_retirer` |
| GET | `/statistiques` | `stats_index` |
| GET | `/demo/connexion` | `demo_connexion` |
| POST | `/demo/connexion/{id}` | `demo_choisir` |
| POST | `/demo/deconnexion` | `demo_deconnexion` |

## Choix techniques

- Application réalisée avec Symfony 6.4 et PHP 8.1 ou supérieur.
- Doctrine ORM et Doctrine Migrations pour la persistance et l'évolution du schéma.
- MySQL pour la base de données.
- Docker Compose pour lancer PHP-FPM, Nginx, MySQL et phpMyAdmin.
- La commande `app:charger-profils` ajoute les profils de démonstration manquants ; elle vérifie les pseudos existants pour éviter les doublons.

## Limites et points à vérifier

- Le démarrage complet n'a pas été exécuté dans cet environnement : Docker n'y est pas disponible.
- Après le lancement, vérifier les migrations, la commande `app:charger-profils`, les routes affichées par `debug:router` et les parcours du site.
- Compléter cette section avec les éventuels problèmes réellement constatés pendant les tests ; ne pas déclarer qu'il n'y en a aucun sans les avoir testés.
