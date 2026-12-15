<?php

declare(strict_types=1);

namespace Application\Acl;

use Application\Acl\Assertion\CanUpdateCard;
use Application\Acl\Assertion\IsNotSuggestion;
use Application\Acl\Assertion\IsOwner;
use Application\Acl\Assertion\IsOwnerOrResponsible;
use Application\Acl\Assertion\IsSubscriber;
use Application\Acl\Assertion\IsSuggestion;
use Application\Acl\Assertion\SameSite;
use Application\Acl\Assertion\Visibility;
use Application\Enum\CollectionVisibility;
use Application\Model\AbstractModel;
use Application\Model\AntiqueName;
use Application\Model\Artist;
use Application\Model\Card;
use Application\Model\Change;
use Application\Model\Collection;
use Application\Model\Country;
use Application\Model\Dating;
use Application\Model\DocumentType;
use Application\Model\Domain;
use Application\Model\Export;
use Application\Model\File;
use Application\Model\Institution;
use Application\Model\Material;
use Application\Model\News;
use Application\Model\Period;
use Application\Model\Statistic;
use Application\Model\Tag;
use Application\Model\User;
use Ecodev\Felix\Acl\Assertion\All;
use Ecodev\Felix\Acl\Assertion\IsMyself;
use Ecodev\Felix\Acl\Assertion\One;

class Acl extends \Ecodev\Felix\Acl\Acl
{
    public function __construct()
    {
        parent::__construct();

        $this->addRole(User::ROLE_ANONYMOUS);
        $this->addRole(User::ROLE_STUDENT, User::ROLE_ANONYMOUS);
        $this->addRole(User::ROLE_JUNIOR, User::ROLE_STUDENT);
        $this->addRole(User::ROLE_SENIOR, User::ROLE_JUNIOR);
        $this->addRole(User::ROLE_MAJOR, User::ROLE_SENIOR);
        $this->addRole(User::ROLE_ADMINISTRATOR, User::ROLE_ANONYMOUS);

        $artist = $this->createModelResource(Artist::class);
        $card = $this->createModelResource(Card::class);
        $change = $this->createModelResource(Change::class);
        $collection = $this->createModelResource(Collection::class);
        $country = $this->createModelResource(Country::class);
        $dating = $this->createModelResource(Dating::class);
        $institution = $this->createModelResource(Institution::class);
        $tag = $this->createModelResource(Tag::class);
        $user = $this->createModelResource(User::class);
        $file = $this->createModelResource(File::class);
        $export = $this->createModelResource(Export::class);

        $documentType = $this->createModelResource(DocumentType::class);
        $domain = $this->createModelResource(Domain::class);
        $material = $this->createModelResource(Material::class);
        $antiqueName = $this->createModelResource(AntiqueName::class);
        $news = $this->createModelResource(News::class);
        $period = $this->createModelResource(Period::class);
        $statistic = $this->createModelResource(Statistic::class);

        $this->allow(User::ROLE_ANONYMOUS, $artist, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $card, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $country, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $dating, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $institution, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $tag, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $documentType, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $domain, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $material, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $antiqueName, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $news, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $period, 'read');
        $this->allow(User::ROLE_ANONYMOUS, $file, 'read');

        // An export may contain private cards, so only its owner can read it
        $this->allow(User::ROLE_STUDENT, $export, 'read', new IsOwner());
        // Exports are heavy to produce, so they are only for logged-in users
        $this->allow(User::ROLE_STUDENT, $export, 'create', new SameSite());
        $this->allow(User::ROLE_STUDENT, $artist, 'create', new SameSite());
        $this->allow(User::ROLE_STUDENT, $card, 'create', new SameSite());
        $this->allow(User::ROLE_STUDENT, $card, ['update'], new All(new IsSuggestion(), new IsOwnerOrResponsible(), new SameSite()));
        $this->allow(User::ROLE_STUDENT, $file, ['create', 'update', 'delete'], new CanUpdateCard());
        $this->allow(User::ROLE_STUDENT, $collection, 'read');
        $this->allow(User::ROLE_STUDENT, $change, 'read', new IsOwnerOrResponsible());
        $this->allow(User::ROLE_STUDENT, $change, 'create', new SameSite());
        $this->allow(User::ROLE_STUDENT, $collection, 'create', new SameSite());
        // Only the owner can change the settings, delete, or manage the responsibles of a collection
        $this->allow(User::ROLE_STUDENT, $collection, ['update', 'delete', 'manageResponsibles'], new All(new IsOwner(), new SameSite()));
        // Responsibles (and the owner) can curate the cards/images and manage the subscribers
        $this->allow(User::ROLE_STUDENT, $collection, ['linkCard', 'manageSubscribers'], new All(new IsOwnerOrResponsible(), new SameSite()));
        $this->allow(User::ROLE_STUDENT, $institution, 'create', new SameSite());
        $this->allow(User::ROLE_STUDENT, $tag, 'create', new SameSite());
        $this->allow(User::ROLE_STUDENT, $user, 'read');
        $this->allow(User::ROLE_STUDENT, $user, ['update', 'delete'], new All(new IsMyself(), new SameSite()));

        // Adding a card to a collection only requires to manage the collection, and then gives rights on that card. So juniors only get
        // rights via the public collections, which only seniors and above can make public, otherwise they could take over any card they see.
        // Making the collection of a junior public thus trusts them with any card they add to it
        $publicCollections = [CollectionVisibility::Member];
        $this->allow(User::ROLE_JUNIOR, $card, ['update'], new All(new IsOwnerOrResponsible($publicCollections), new SameSite()));
        $this->allow(User::ROLE_JUNIOR, $card, ['delete'], new All(new IsNotSuggestion(), new IsOwnerOrResponsible($publicCollections), new SameSite()));

        // Seniors and above get rights via any collection
        $this->allow(User::ROLE_SENIOR, $card, ['update', 'delete'], new All(new IsOwnerOrResponsible(), new SameSite()));

        // Like administrators, majors add images to any non-private collection. On a private one, they only get the rights of its
        // owner or of a responsible, inherited from students
        $nonPrivateCollections = [CollectionVisibility::Member, CollectionVisibility::Administrator];
        $this->allow(User::ROLE_MAJOR, $collection, ['linkCard'], new All(new Visibility($nonPrivateCollections), new SameSite()));

        // Administrator inherits only read from anonymous, and is allowed **almost** all other privileges
        $this->allow(User::ROLE_ADMINISTRATOR, $artist, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $card, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $card, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $change, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $collection, 'create', new SameSite());
        // Like any other member, an administrator can read the private collections they are responsible or reader of
        $this->allow(User::ROLE_ADMINISTRATOR, $collection, 'read', new One(new IsOwnerOrResponsible(), new IsSubscriber()));
        // Administrators fully manage the non-private collections, and their own ones like any owner
        $this->allow(User::ROLE_ADMINISTRATOR, $collection, null, new All(new One(new IsOwner(), new Visibility([CollectionVisibility::Member, CollectionVisibility::Administrator])), new SameSite()));
        // On a private collection, being a responsible gives the same rights as to any other responsible
        $this->allow(User::ROLE_ADMINISTRATOR, $collection, ['linkCard', 'manageSubscribers'], new All(new IsOwnerOrResponsible(), new SameSite()));
        $this->allow(User::ROLE_ADMINISTRATOR, $institution, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $institution, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $tag, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $tag, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $user, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $user, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $news, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $documentType, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $documentType, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $domain, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $domain, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $material, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $material, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $antiqueName, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $antiqueName, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $news, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $news, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $period, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $period, null, new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $statistic, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $file, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $export, 'read');
        $this->allow(User::ROLE_ADMINISTRATOR, $export, 'create', new SameSite());
        $this->allow(User::ROLE_ADMINISTRATOR, $file, ['create', 'update', 'delete'], new CanUpdateCard());
    }

    /**
     * Returns a message explaining the denial to the end-user.
     *
     * Contrary to getLastDenialMessage(), it does not expose the internals of the API, such as the names of the
     * resources, privileges and assertions.
     */
    public function getUserDenialMessage(AbstractModel $model, string $privilege): string
    {
        // The object, as "this object" and as "an object", with instanceof to support Doctrine proxies
        [$thisObject, $anObject] = match (true) {
            $model instanceof AntiqueName => ['ce nom antique', 'un nom antique'],
            $model instanceof Artist => ['cet artiste', 'un artiste'],
            $model instanceof Card => ['cette fiche', 'une fiche'],
            $model instanceof Change => ['cette suggestion', 'une suggestion'],
            $model instanceof Collection => ['cette collection', 'une collection'],
            $model instanceof Country => ['ce pays', 'un pays'],
            $model instanceof Dating => ['cette datation', 'une datation'],
            $model instanceof DocumentType => ['ce type de document', 'un type de document'],
            $model instanceof Domain => ['ce domaine', 'un domaine'],
            $model instanceof Export => ['cet export', 'un export'],
            $model instanceof File => ['ce fichier', 'un fichier'],
            $model instanceof Institution => ['cette institution', 'une institution'],
            $model instanceof Material => ['ce matériau', 'un matériau'],
            $model instanceof News => ['cette actualité', 'une actualité'],
            $model instanceof Period => ['cette période', 'une période'],
            $model instanceof Statistic => ['ces statistiques', 'des statistiques'],
            $model instanceof Tag => ['ce mot-clé', 'un mot-clé'],
            $model instanceof User => ['cet·te utilisateur·rice', 'un·e utilisateur·rice'],
            default => ['cet élément', 'un élément'],
        };

        $message = match ($privilege) {
            'read' => "Vous n'avez pas accès à $thisObject.",
            'create' => "Vous n'avez pas le droit de créer $anObject.",
            'update' => "Vous n'avez pas le droit de modifier $thisObject.",
            'delete' => "Vous n'avez pas le droit de supprimer $thisObject.",
            'linkCard' => "Vous n'avez pas le droit de modifier le contenu de $thisObject.",
            'manageResponsibles' => "Vous n'avez pas le droit de gérer les responsables de $thisObject.",
            'manageSubscribers' => "Vous n'avez pas le droit de gérer les lecteur·rice·s de $thisObject.",
            default => "Vous n'avez pas le droit d'effectuer cette action.",
        };

        // The client keeps showing the actions of a logged-in user after their session expired
        if (!User::getCurrent()) {
            $message .= " Vous n'êtes pas connecté·e, votre session a peut-être expiré.";
        }

        return $message;
    }
}
