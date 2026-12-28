# Documentation des fonctionnalités

## 1. Consultation des événements

### Description
La page d'accueil récupère la liste des événements depuis l'API distante via `ENV_POINT_URL` et les affiche sous forme de cartes.

### Informations affichées
- Nom de l'événement
- Type d'événement
- Dates de début et de fin
- Salle et adresse
- Organisateur
- Types de billets et quantité restante
- Affiche de l'événement

### Comportement en cas d'erreur
Si l'API ne répond pas ou retourne une erreur, la liste est affichée vide avec un message d'impossibilité de récupération.

## 2. Recherche et filtres

### Recherche par nom
La recherche compare le texte saisi avec le nom de chaque événement, sans tenir compte de la casse.

### Filtre par catégorie
Les catégories sont construites à partir du type d'événement. Les valeurs `Toutes`, `Tous`, `Tout` ou `all` ne sont pas ajoutées comme catégories répétées.

Une seule option « Toutes » est conservée pour réinitialiser le filtre de catégorie.

### Filtre par statut
Les événements sont classés automatiquement :
- En cours : la date du jour est comprise entre les dates de début et de fin.
- À venir : la date de début est postérieure à la date du jour.
- Passé : la date de fin est antérieure à la date du jour.

Une seule option « Tous » est disponible pour réinitialiser le filtre de statut.

## 3. Page détaillée d'un événement

### Description
Depuis une carte événement, l'utilisateur accède à une page dédiée identifiée par l'URL courte de l'événement.

### Actions disponibles
- Consulter les informations complètes
- Choisir un type de billet
- Renseigner les informations d'achat
- Initier une transaction
- Suivre la validation du paiement

## 4. Demande d'organisation d'un événement

### Parcours utilisateur
1. L'utilisateur ouvre la page « Demander un événement ».
2. Il renseigne les champs obligatoires.
3. Il peut joindre une affiche facultative.
4. Il valide le formulaire.
5. Le système affiche un message de succès ou d'erreur.

### Champs du formulaire

| Champ | Type | Obligatoire | Règle |
|---|---|---:|---|
| Nom de l'événement | Texte | Oui | 255 caractères maximum |
| Contact organisateur | Texte | Oui | Email ou numéro de téléphone, 255 caractères maximum |
| Type d'événement | Liste | Oui | Valeur sélectionnée parmi les types proposés |
| Description | Texte multiligne | Oui | Requise |
| Affiche | Image | Non | JPEG, PNG ou WebP, 5 Mo maximum |
| Statut | Texte caché | Non | Valeur `en_attente` appliquée automatiquement |

### Transmission
Les données sont envoyées à `POST /api/v1/demande-evenement`.

- Si une affiche est jointe, la demande est envoyée en multipart avec le fichier.
- Sans affiche, les données sont envoyées au format JSON.
- En cas d'API indisponible ou de réponse en erreur, les valeurs saisies sont conservées et un message explicite est affiché.

## 5. Achat de billet

### Données de transaction
La transaction prend en compte :
- Type de billet
- Quantité
- Nom complet
- Numéro du client
- Service de paiement
- Événement concerné
- Devise

### API transmise
- Création : `POST /api/v1/transactions/initier`
- Récapitulatif : `GET /api/v1/transactions/{reference}/recapitulatif`
- Validation : `POST /api/v1/transactions/{reference}/valider-paiement`
- Confirmation : `GET /api/v1/transactions/{reference}/confirmation`

Une clé d'idempotence est relayée lorsque son format est valide afin d'éviter la création répétée d'une même transaction.

## 6. Téléchargement du billet

### Description
L'utilisateur saisit sa référence de transaction. Le système vérifie son existence et son statut de paiement.

### Résultats possibles
- Transaction introuvable : affichage d'un message d'erreur.
- Paiement non validé : affichage d'un message indiquant que le paiement n'est pas valide.
- Billet indisponible : affichage d'un message d'indisponibilité.
- Paiement valide : redirection vers l'URL de téléchargement du billet.

## 7. Génération du billet PDF

Le billet PDF contient :
- Nom du client
- Nom de l'événement
- Lieu
- Type et quantité de billets
- Prix, devise et montant total
- Date d'achat
- Date et heure de l'événement
- Affiche de l'événement
- Identifiant court du billet
- QR code de vérification
