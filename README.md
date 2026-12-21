# Esomba Logistique — e-commerce de véhicules

Application académique PHP 8.1+ / MySQL 8.0.16+, organisée en pages PHP et fonctions partagées. Les commandes sont une simulation : aucun paiement réel n’est collecté. La validation d’une commande marque les véhicules comme vendus.

## Architecture

```text
config/bootstrap.php       configuration PDO, session et démarrage partagé
includes/functions.php     échappement, CSRF, authentification, panier
includes/header.php        navigation et messages flash
includes/footer.php        pied de page et Bootstrap
admin/                     CRUD véhicules, comptes et consultation commandes
assets/css/                styles responsives
assets/images/             visuels de démonstration et image par défaut
uploads/vehicules/          photos ajoutées par un administrateur
database.sql               schéma relationnel et données de démonstration
```

### Mise en route (XAMPP)

1. Démarrer Apache et MySQL.
2. Importer `database.sql` dans phpMyAdmin ou avec le client MySQL.
3. Vérifier `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` dans l’environnement PHP. Par défaut : `127.0.0.1`, `3306`, `esomba_logistique`, `root`, mot de passe vide.
   Vous pouvez aussi copier `.env.example` vers `.env`. Cette configuration locale est chargée automatiquement par `config/bootstrap.php`.
4. Copier le projet dans le dossier servi par Apache (ou démarrer `php -S 127.0.0.1:8000` à sa racine).
5. Créer un compte via l’inscription ou utiliser le compte administrateur de démonstration inclus dans `database.sql` :

   ```text
   E-mail : admin@esomba.cd
   Mot de passe : 12345
   ```

   Ce mot de passe est volontairement simple pour la démonstration locale. Pour une base déjà créée, importer `database-admin.sql`.

6. Vérifier que `uploads/vehicules/` est accessible en écriture au processus PHP. Les photos sont servies directement depuis ce dossier; ne le déplacez pas sans adapter aussi leur mode de livraison dans l’application.

Pour ajouter la gestion automatique des réservations sur une base déjà créée, importer `database-reservations.sql`. Les réservations sont automatiquement remises disponibles après la durée définie par `RESERVATION_HOURS` (48 heures par défaut).

Pour ajouter les galeries de photos sur une base déjà créée, importer `database-vehicle-images.sql`. Chaque nouvelle fiche véhicule doit avoir au moins 3 photos JPEG, PNG ou WebP (5 Mo maximum chacune). Les photos existantes peuvent être complétées depuis l’administration; la fiche publique les présente en galerie.

Bootstrap est chargé depuis jsDelivr; une démonstration hors ligne doit télécharger et servir localement Bootstrap. Configurez HTTPS en production pour que le cookie de session soit marqué `Secure`.

## Déploiement sur Kennhosting (ou hébergement PHP/MySQL)

Le projet est prévu pour un hébergement web mutualisé avec PHP et MySQL. Avant de souscrire ou de déployer, confirmez dans l’offre Kennhosting la disponibilité de **PHP 8.1 ou plus**, **MySQL 8.0.16 ou plus**, ainsi que des extensions PHP `PDO MySQL`, `mbstring` et `fileinfo`. Le panneau et les versions exactes dépendent de l’offre.

1. Dans le panneau d’hébergement, créez une base MySQL et un utilisateur, puis attribuez-lui les privilèges sur cette base.
2. Sélectionnez cette base dans phpMyAdmin et importez `database-production.sql`. Ce schéma ne contient ni données de démonstration ni compte admin avec mot de passe connu. N’utilisez pas `database.sql` en production : il inclut les données de démonstration et un compte admin de test.
3. Téléversez les fichiers du site dans le dossier racine du domaine (souvent `public_html`), sans téléverser `.git`, `.vscode` ni les fichiers SQL. Gardez les fichiers `.htaccess` et `.user.ini`; ils protègent les dossiers internes et règlent la taille des photos.
4. Copiez `.env.example` sous le nom `.env`, puis remplacez les valeurs de base de données par celles fournies par Kennhosting (le préfixe du nom de base et de l’utilisateur est souvent requis). Ne publiez et ne partagez jamais ce fichier. Le `.htaccess` racine en bloque l’accès HTTP.
5. Activez le certificat SSL/HTTPS dans le panneau avant de tester la connexion. Le cookie de session devient alors `Secure` automatiquement.
6. Vérifiez que `uploads/vehicules/` est accessible en écriture par PHP. Commencez par les permissions `755`; si l’hébergeur le demande, utilisez `775`, jamais `777`. Le dossier bloque déjà l’exécution des scripts téléversés.
7. Créez un compte depuis la page d’inscription, puis promouvez uniquement ce compte en administrateur depuis phpMyAdmin en remplaçant l’adresse ci-dessous :

   ```sql
   UPDATE utilisateurs SET role = 'admin'
   WHERE email = 'votre-adresse@example.com';
   ```

8. Testez inscription, connexion, catalogue, ajout de photos et commande. Configurez des sauvegardes régulières de la base et des photos.

Les paiements restent **simulés** dans cette version : ne l’utilisez pas pour encaisser de vrais paiements. Une passerelle officielle et ses validations serveur sont nécessaires avant une mise en vente réelle.

## Modèle de données (MCD/MLD)

- `utilisateurs (1) — (N) commandes`
- `commandes (1) — (N) details_commandes`
- `marques (1) — (N) vehicules`
- `vehicules (0..1) — (N) details_commandes`; l’identifiant du véhicule dans le détail devient NULL si la fiche est supprimée, mais les informations de vente sont conservées dans les colonnes snapshot.
- Le panier est gardé en session et ne persiste pas entre appareils; les véhicules sont des articles uniques (quantité 1).

Les index couvrent la recherche par statut, marque, vedette, prix et l’historique de commandes par client/date. InnoDB, clés étrangères et contraintes contrôlent l’intégrité.

## Sécurité incluse et limites académiques

- PDO en mode exception, requêtes paramétrées, émulation désactivée.
- Validation serveur, `htmlspecialchars` à l’affichage, hachage `password_hash` / vérification `password_verify`.
- Cookie de session HttpOnly/SameSite, mode strict, renouvellement à la connexion, invalidation des comptes désactivés.
- Jeton CSRF sur toutes les mutations via formulaires, contrôles d’accès admin côté serveur.
- Photos multiples limitées à 5 Mo chacune, JPEG/PNG/WebP validés par MIME et nom aléatoire.
- Le paiement est simulé. Pour la production, ajouter une passerelle de paiement, une gestion de stock/réservation, limitation des tentatives de connexion, journalisation métier, politique de sauvegarde et stockage sécurisé des images.

## Paiements (extension académique)

- Pour une base déjà créée, importer `database-payment.sql` dans phpMyAdmin. Pour une nouvelle base, `database.sql` crée également la table `paiements`.
- Les prix de démonstration sont traités comme des montants en CDF. La conversion USD utilise le taux de démonstration par défaut `PAYMENT_CDF_PER_USD=2800`; définir cette variable côté serveur pour un autre taux. Ce taux n'est ni une cotation garantie ni un taux de change officiel.
- Les données bancaires réelles ne sont pas connues et ne sont donc pas inventées. Configurer `ESOMBA_BANK_NAME`, `ESOMBA_ACCOUNT_USD`, `ESOMBA_ACCOUNT_CDF` et `ESOMBA_BANK_SWIFT` dans l'environnement Apache. Le virement reste désactivé tant que ces coordonnées ne sont pas présentes.
- Les pages marquent le paiement mobile/carte comme « validé (simulation) » sans contacter les opérateurs, banques ni réseaux de cartes. La carte utilisée est un formulaire local de test : PAN et CVV ne sont pas postés ni enregistrés; seul un masque `**** 1234` est conservé. Ne jamais saisir de véritable carte.
- Mobile Money demande un contrat marchand et une API officielle de M-Pesa, Airtel Money, Orange Money ou Afrimoney. La connexion à une API de paiement réelle, ses webhooks signés et le flux 3-D Secure doivent être implémentés par l'intermédiaire du prestataire retenu avant toute mise en production.
- Un virement et le paiement à la livraison mettent le véhicule en réservation. L'administrateur confirme ou refuse le paiement après vérification hors application. Un acompte (30 %) réserve le véhicule; le solde reste dû à l'agence.

### Paragraphe à intégrer au rapport

Le module de paiement a été conçu pour refléter les usages en RDC — Mobile Money, virement et règlement à la livraison — tout en proposant une devise CDF ou USD. Les tentatives et leurs références sont enregistrées dans une table séparée, reliée aux commandes par clé étrangère; l'insertion de la commande, de ses lignes, du paiement et la réservation du véhicule sont atomiques grâce à une transaction PDO. Les numéros Mobile Money et cartes sont masqués dans l'historique. Dans cette version académique, aucun opérateur ni réseau bancaire n'est appelé : l'autorisation de carte/mobile est une simulation explicitement signalée, tandis que les virements restent en attente jusqu'à validation manuelle. Le numéro de carte complet et le CVV sont contrôlés localement dans le navigateur, jamais transmis au serveur ni enregistrés. Cette limitation réduit la collecte de données sensibles mais ne constitue pas une intégration PCI DSS; en production, il faudra utiliser une passerelle certifiée et ses jetons/webhooks sécurisés.

## Rapport écrit (8–12 pages)

1. **Introduction et contexte** (1 page) : Esomba Logistique, problématique, objectifs et périmètre.
2. **Analyse des besoins** (1 page) : acteurs client/admin, cas d’utilisation et exigences non fonctionnelles.
3. **Architecture** (1–1,5 page) : PHP, PDO, MySQL, sessions, séparation config/fonctions/pages/admin; schéma d’architecture.
4. **Conception des données** (1,5–2 pages) : MCD puis MLD, cardinalités, dictionnaire des tables, clés, contraintes et index.
5. **Réalisation** (2 pages) : catalogue, panier, commande transactionnelle, compte client et administration; captures d’écran.
6. **Sécurité et qualité** (1–1,5 page) : requêtes préparées, validation, XSS, CSRF, sessions, mots de passe et upload.
7. **Difficultés et solutions** (1 page) : panier/session, concurrence de vente, transactions, conservation des détails, validation d’images.
8. **Tests, résultats et limites** (1 page) : cas de test, résultats, limites de la simulation et améliorations.
9. **Conclusion et perspectives** (0,5 page) : bilan et évolutions possibles.

## Checklist de démonstration

- [ ] Importer le SQL sans erreur et vérifier les marques/véhicules de démonstration.
- [ ] Charger l’accueil, filtrer le catalogue par marque et rechercher un modèle.
- [ ] Consulter une fiche disponible, ajouter au panier, retirer un article et vider le panier.
- [ ] Tenter une commande sans connexion, puis s’inscrire, se connecter et confirmer la commande.
- [ ] Vérifier la confirmation, l’historique client et le passage du véhicule au statut vendu.
- [ ] Vérifier qu’une seconde commande du même véhicule est refusée.
- [ ] Modifier le profil et vérifier la persistance des changements.
- [ ] Vérifier qu’un client ne peut pas ouvrir l’administration.
- [ ] En admin, créer/modifier/supprimer une fiche et essayer un type d’image non permis.
- [ ] Gérer rôle/activation d’un compte; vérifier la protection du dernier admin actif et l’impossibilité de se supprimer soi-même.
- [ ] Vérifier l’affichage mobile, les formulaires sans CSRF et les tentatives d’injection/XSS en environnement local.
#   E s o m b a  
 