# KimiaTicket

Interface web Laravel destinée à la découverte des événements, à l'achat de billets et à la demande d'organisation d'événements.

## Fonctionnalités principales

| Fonctionnalité | Description |
|---|---|
| Consultation des événements | Affiche les événements disponibles récupérés depuis l'API distante. |
| Recherche | Permet de rechercher un événement par son nom. |
| Filtrage par catégorie | Permet d'afficher les événements selon leur type. Une seule option « Toutes » est proposée. |
| Filtrage par statut | Permet d'afficher les événements en cours, à venir ou passés. |
| Page détaillée | Présente les informations d'un événement à partir de son URL courte. |
| Demande d'événement | Permet à un organisateur de soumettre une demande avec nom, contact, type, description et affiche. |
| Achat de billet | Initie une transaction, affiche les informations de paiement et valide l'achat. |
| Téléchargement du billet | Vérifie la transaction et permet de télécharger le billet lorsque le paiement est validé. |
| Génération PDF | Produit un billet PDF contenant les informations de l'achat et un QR code. |

La documentation détaillée des fonctionnalités, des données utilisées et des parcours utilisateur est disponible dans [docs/FONCTIONNALITES.md](docs/FONCTIONNALITES.md).

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- Node.js et npm
- SQLite, ou une autre base prise en charge par Laravel
- Accès à l'API configurée avec `ENV_POINT_URL`

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Sur Windows PowerShell, remplacer `cp` par :

```powershell
Copy-Item .env.example .env
```

Configurer au minimum :

```dotenv
APP_URL=http://localhost
ENV_POINT_URL=https://api.example.com
```

## Tests

```bash
php artisan test
```
