# Message client sur la facture

**InvoiceCustomerComment** (`invoicecustomercomment`) ajoute à la facture PDF PrestaShop le commentaire que le client a laissé au moment de passer sa commande. Le commerçant peut activer ou désactiver cet affichage dans le back-office.

Le commentaire apparaît dès que PrestaShop génère la facture, quel que soit le mode de paiement. Une commande par chèque, virement ou mandat administratif peut donc afficher le commentaire avant l’encaissement.

## Exemple sur une facture

Si le client écrit « Merci de livrer à l’accueil », le PDF affiche sous le texte de la facture :

> message client: Merci de livrer à l’accueil

Le module conserve les retours à la ligne. Si le module [Bandeau des factures PDF](https://github.com/gringo1er-rgb/om_invoicebanner) est installé et qu’une image est active, le commentaire apparaît au-dessus du bandeau.

## Configuration

![Réglage Afficher le commentaire client sur Oui dans le back-office](docs/configuration.png)

*Capture de démonstration du formulaire de configuration.*

1. Ouvre **Modules → Gestionnaire de modules → Message client sur la facture → Configurer**.
2. Choisis **Oui** pour afficher le commentaire ou **Non** pour le masquer, puis clique sur **Enregistrer**.
3. Depuis **Commandes**, ouvre une commande avec un commentaire et télécharge sa facture pour vérifier le résultat.

Le réglage s’applique à chaque nouvelle génération du PDF, y compris pour une ancienne commande. Les fichiers déjà téléchargés ou envoyés conservent leur contenu d’origine.

## Quel message est retenu ?

Le module reprend le premier message non vide qui correspond à la commande, au client et au panier d’origine. Il exclut les messages privés et les interventions des employés. En l’absence de commentaire admissible, la facture ne comporte aucune ligne « message client ».

## Installation

Le module est prévu pour **PrestaShop 9.0 ou supérieur**.

1. Ouvre [la dernière version publiée](https://github.com/gringo1er-rgb/invoicecustomercomment/releases/latest) et télécharge le ZIP `invoicecustomercomment` dans **Assets**.
2. Dans le gestionnaire de modules, clique sur **Installer un module** et sélectionne le ZIP.
3. Ouvre la configuration et active l’affichage du commentaire.

Si tu utilises déjà [HDFactures](https://github.com/gringo1er-rgb/hdfactures), cette fonction est incluse dans le module tout-en-un.
