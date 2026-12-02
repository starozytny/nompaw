<?php

namespace App\Entity\Main;

use App\Entity\Birthday\BiBirthday;
use App\Entity\Birthday\BiPresent;
use App\Entity\Budget\BuCategory;
use App\Entity\Budget\BuItem;
use App\Entity\Budget\BuRecurrent;
use App\Entity\Crypto\CrTrade;
use App\Entity\DataEntity;
use App\Entity\Holiday\HoProject;
use App\Entity\Holiday\HoPropalActivity;
use App\Entity\Holiday\HoPropalHouse;
use App\Entity\Rando\RaGroupe;
use App\Entity\Rando\RaImage;
use App\Entity\Rando\RaLink;
use App\Entity\Rando\RaPropalAdventure;
use App\Entity\Rando\RaPropalDate;
use App\Entity\Rando\RaRando;
use App\Repository\Main\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Exception;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: UserRepository::class)]
class User extends DataEntity implements UserInterface, PasswordAuthenticatedUserInterface
{
    const FOLDER = "avatars";

    const LIST   = ['user_list'];
    const FORM   = ['user_form'];
    const SELECT = ['user_select'];

    const CODE_ROLE_USER = 0;
    const CODE_ROLE_DEVELOPER = 1;
    const CODE_ROLE_ADMIN = 2;

    const DRIVE_DEFAULT_QUOTA = 250 * 1024 * 1024;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'user_list', 'user_form', 'com_read', 'user_select',
        'pr_date_list', 'pr_house_list', 'pr_act_list',
        'ra_img_list', 'ph_media_list', 'ph_album_list', 'rando_form', 'bi_present_list'
    ])]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Groups(['user_list', 'user_form', 'com_read', 'user_select', 'ra_img_list', 'ph_media_list', 'ph_album_list'])]
    private ?string $username = null;

    #[ORM\Column(length: 180)]
    #[Groups(['user_list', 'user_form', 'com_read', 'user_select', 'ra_img_list', 'ph_media_list', 'ph_album_list', 'bi_present_list'])]
    private ?string $displayName = null;

    #[ORM\Column]
    #[Groups(['user_form'])]
    private array $roles = ["ROLE_USER"];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user_list', 'user_form'])]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user_list', 'user_form', 'com_read', 'user_select', 'ra_img_list', 'ph_media_list', 'ph_album_list'])]
    private ?string $lastname = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['user_list', 'user_form', 'com_read', 'user_select', 'ra_img_list', 'ph_media_list', 'ph_album_list'])]
    private ?string $firstname = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updatedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['user_list'])]
    private ?\DateTime $lastLoginAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lostCode = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $lostAt = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user_list'])]
    private ?string $token = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatar = null;

    #[ORM\Column(length: 40)]
    #[Groups(['user_list'])]
    private ?string $manager = null;

    #[ORM\ManyToOne(inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['user_list', 'user_form'])]
    private ?Society $society = null;

    #[ORM\Column]
    #[Groups(['user_list'])]
    private ?bool $isBlocked = null;

    #[ORM\Column(nullable: true)]
    private ?string $googleId = null;

    #[ORM\Column(nullable: true)]
    private ?string $facebookId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $googleAccessToken = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $googleRefreshToken = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $googleTokenExpiresAt = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: RaLink::class)]
    private Collection $roLinks;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: RaGroupe::class)]
    private Collection $roGroupes;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: RaRando::class)]
    private Collection $raRandos;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: RaPropalDate::class)]
    private Collection $raPropalDates;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: RaPropalAdventure::class)]
    private Collection $raPropalAdventures;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: RaImage::class)]
    private Collection $raImages;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: HoProject::class)]
    private Collection $hoProjects;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: HoPropalHouse::class)]
    private Collection $hoPropalHouses;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: HoPropalActivity::class)]
    private Collection $hoPropalActivities;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: BiBirthday::class)]
    private Collection $biBirthdays;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: BiPresent::class)]
    private Collection $biPresents;

    #[ORM\OneToMany(mappedBy: 'guest', targetEntity: BiPresent::class)]
    private Collection $buyPresents;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: BuItem::class)]
    private Collection $buItems;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: BuCategory::class)]
    private Collection $buCategories;

    #[ORM\Column(nullable: true)]
    private ?int $budgetYear = null;

    /**
     * Stored in cents to avoid float rounding drift; exposed as euros via getBudgetInit()/setBudgetInit().
     */
    #[ORM\Column(nullable: true)]
    private ?int $budgetInit = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: BuRecurrent::class)]
    private Collection $buRecurrents;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: CrTrade::class)]
    private Collection $crTrades;

    #[ORM\Column]
    #[Groups(['user_list', 'user_form'])]
    private bool $photosOnly = false;

    /**
     * Accès explicite d'un compte complet (ROLE_USER classique) à l'espace photos famille.
     * Contrairement à photosOnly (comptes lien-magique), ce flag ne restreint rien : il ajoute
     * juste ROLE_FAMILY_PHOTOS à un compte qui a par ailleurs son accès normal. Nécessaire car
     * certains comptes ROLE_USER (amis) ne doivent pas voir l'espace photos famille par défaut.
     */
    #[ORM\Column]
    #[Groups(['user_list', 'user_form'])]
    private bool $photosAccess = false;

    /**
     * Notes libres de l'espace Running (sensations, douleurs, sommeil...), reprises dans le bilan copiable.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $runningNotes = null;

    /**
     * Quota de l'espace Drive, en octets. Réglable uniquement par un admin (Admin\DriveController).
     */
    #[ORM\Column(type: Types::BIGINT, options: ['default' => self::DRIVE_DEFAULT_QUOTA])]
    private int|string $driveQuota = self::DRIVE_DEFAULT_QUOTA;

    /** Hash du mot de passe d'application WebDAV (/dav) ; null = WebDAV désactivé pour ce compte. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $davPassword = null;

    #[ORM\OneToMany(mappedBy: 'author', targetEntity: \App\Entity\Photo\PhMedia::class)]
    private Collection $phMedia;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: \App\Entity\Photo\PhAccessToken::class)]
    private Collection $phAccessTokens;

    /**
     * @throws Exception
     */
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->token = bin2hex(random_bytes(32));
        $this->manager = "default";
        $this->isBlocked = false;
        $this->roLinks = new ArrayCollection();
        $this->roGroupes = new ArrayCollection();
        $this->raRandos = new ArrayCollection();
        $this->raPropalDates = new ArrayCollection();
        $this->raPropalAdventures = new ArrayCollection();
        $this->raImages = new ArrayCollection();
        $this->hoProjects = new ArrayCollection();
        $this->hoPropalHouses = new ArrayCollection();
        $this->hoPropalActivities = new ArrayCollection();
        $this->biBirthdays = new ArrayCollection();
        $this->biPresents = new ArrayCollection();
        $this->buyPresents = new ArrayCollection();
        $this->buItems = new ArrayCollection();
        $this->buCategories = new ArrayCollection();
        $this->buRecurrents = new ArrayCollection();
        $this->crTrades = new ArrayCollection();
        $this->phMedia = new ArrayCollection();
        $this->phAccessTokens = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['user_list'])]
    public function getHighRole(): string
    {
        $rolesSortedByImportance = ['ROLE_DEVELOPER', 'ROLE_ADMIN', 'ROLE_USER'];
        $rolesLabel = ['Développeur', 'Administrateur', 'Utilisateur'];
        $i = 0;
        foreach ($rolesSortedByImportance as $role)
        {
            if (in_array($role, $this->roles)) return $rolesLabel[$i];
            $i++;
        }

        return $this->isIsBlocked() ? "Bloqué" : "Utilisateur";
    }

    #[Groups(['user_list'])]
    public function getHighRoleCode(): int
    {
        return match ($this->getHighRole()) {
            'Développeur' => self::CODE_ROLE_DEVELOPER,
            'Administrateur' => self::CODE_ROLE_ADMIN,
            default => self::CODE_ROLE_USER,
        };
    }

    public function getHiddenEmail(): string
    {
        $email = $this->getEmail();
        $at = strpos($email, "@");
        $domain = substr($email, $at, strlen($email));
        $firstLetter = substr($email, 0, 1);
        $etoiles = "";
        for($i=1 ; $i < $at ; $i++){
            $etoiles .= "*";
        }
        return $firstLetter . $etoiles . $domain;
    }

    #[Groups(['user_list', 'user_form', 'com_read', 'user_select', 'ra_img_list', 'ph_media_list', 'ph_album_list'])]
    public function getAvatarFile(): ?string
    {
        return $this->getFileOrDefault(
            $this->avatar,
            self::FOLDER, "https://ui-avatars.com/api/?bold=true&background=E19F3D&name=" . substr($this->username, 0, 1)
        );
    }

    #[Groups(['user_list'])]
    public function getIsAdmin(): bool
    {
        return $this->getHighRoleCode() == User::CODE_ROLE_DEVELOPER || $this->getHighRoleCode() == User::CODE_ROLE_ADMIN;
    }

    public function getIsDev(): bool
    {
        return $this->getHighRoleCode() == User::CODE_ROLE_DEVELOPER;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;

        return $this;
    }

    public function getDisplayName(): ?string
    {
        return $this->displayName;
    }

    public function setDisplayName(string $displayName): self
    {
        $this->displayName = $displayName;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        if ($this->isIsBlocked()) {
            return ['ROLE_BLOCKED'];
        }

        // photosOnly accounts (family magic-link guests) are restricted to the photos
        // space and must never carry ROLE_USER, otherwise they'd pass the generic
        // espace-membre/intern-api access_control rules meant for full accounts.
        if ($this->isPhotosOnly()) {
            return ['ROLE_FAMILY_PHOTOS'];
        }

        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        // L'espace photos famille n'est plus ouvert à tout ROLE_USER par défaut (des amis ont
        // parfois un compte complet pour d'autres fonctionnalités) : il faut soit être admin,
        // soit avoir été explicitement autorisé via photosAccess.
        if ($this->photosAccess || $this->getIsAdmin()) {
            $roles[] = 'ROLE_FAMILY_PHOTOS';
        }

        // array_unique() keeps original keys, which can leave gaps (e.g. [0, 2, 3]);
        // json_encode would then serialize this as a JS object instead of an array.
        return array_values(array_unique($roles));
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): self
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(?string $firstname): self
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTime $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getLastLoginAt(): ?\DateTime
    {
        return $this->lastLoginAt;
    }

    public function setLastLoginAt(?\DateTime $lastLoginAt): self
    {
        $this->lastLoginAt = $lastLoginAt;

        return $this;
    }

    public function getLostCode(): ?string
    {
        return $this->lostCode;
    }

    public function setLostCode(?string $lostCode): self
    {
        $this->lostCode = $lostCode;

        return $this;
    }

    public function getLostAt(): ?\DateTime
    {
        return $this->lostAt;
    }

    public function setLostAt(?\DateTime $lostAt): self
    {
        $this->lostAt = $lostAt;

        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(string $token): self
    {
        $this->token = $token;

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): self
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getManager(): ?string
    {
        return $this->manager;
    }

    public function setManager(string $manager): self
    {
        $this->manager = $manager;

        return $this;
    }

    public function getSociety(): ?Society
    {
        return $this->society;
    }

    public function setSociety(?Society $society): self
    {
        $this->society = $society;

        return $this;
    }

    public function isIsBlocked(): ?bool
    {
        return $this->isBlocked;
    }

    public function setIsBlocked(bool $isBlocked): self
    {
        $this->isBlocked = $isBlocked;

        return $this;
    }

    /**
     * @return Collection<int, RaLink>
     */
    public function getRoLinks(): Collection
    {
        return $this->roLinks;
    }

    public function addRoLink(RaLink $roLink): self
    {
        if (!$this->roLinks->contains($roLink)) {
            $this->roLinks->add($roLink);
            $roLink->setUser($this);
        }

        return $this;
    }

    public function removeRoLink(RaLink $roLink): self
    {
        if ($this->roLinks->removeElement($roLink)) {
            // set the owning side to null (unless already changed)
            if ($roLink->getUser() === $this) {
                $roLink->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RaGroupe>
     */
    public function getRoGroupes(): Collection
    {
        return $this->roGroupes;
    }

    public function addRoGroupe(RaGroupe $roGroupe): self
    {
        if (!$this->roGroupes->contains($roGroupe)) {
            $this->roGroupes->add($roGroupe);
            $roGroupe->setAuthor($this);
        }

        return $this;
    }

    public function removeRoGroupe(RaGroupe $roGroupe): self
    {
        if ($this->roGroupes->removeElement($roGroupe)) {
            // set the owning side to null (unless already changed)
            if ($roGroupe->getAuthor() === $this) {
                $roGroupe->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RaRando>
     */
    public function getRaRandos(): Collection
    {
        return $this->raRandos;
    }

    public function addRaRando(RaRando $raRando): self
    {
        if (!$this->raRandos->contains($raRando)) {
            $this->raRandos->add($raRando);
            $raRando->setAuthor($this);
        }

        return $this;
    }

    public function removeRaRando(RaRando $raRando): self
    {
        if ($this->raRandos->removeElement($raRando)) {
            // set the owning side to null (unless already changed)
            if ($raRando->getAuthor() === $this) {
                $raRando->setAuthor(null);
            }
        }

        return $this;
    }

    public function getGoogleAccessToken(): ?string
    {
        return $this->googleAccessToken;
    }

    public function setGoogleAccessToken(?string $googleAccessToken): self
    {
        $this->googleAccessToken = $googleAccessToken;

        return $this;
    }

    public function getGoogleRefreshToken(): ?string
    {
        return $this->googleRefreshToken;
    }

    public function setGoogleRefreshToken(?string $googleRefreshToken): self
    {
        $this->googleRefreshToken = $googleRefreshToken;

        return $this;
    }

    public function getGoogleTokenExpiresAt(): ?\DateTime
    {
        return $this->googleTokenExpiresAt;
    }

    public function setGoogleTokenExpiresAt(?\DateTime $googleTokenExpiresAt): self
    {
        $this->googleTokenExpiresAt = $googleTokenExpiresAt;

        return $this;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function setGoogleId(?string $googleId): self
    {
        $this->googleId = $googleId;

        return $this;
    }

    public function getFacebookId(): ?string
    {
        return $this->facebookId;
    }

    public function setFacebookId(?string $facebookId): self
    {
        $this->facebookId = $facebookId;

        return $this;
    }

    /**
     * @return Collection<int, RaPropalDate>
     */
    public function getRaPropalDates(): Collection
    {
        return $this->raPropalDates;
    }

    public function addRaPropalDate(RaPropalDate $raPropalDate): self
    {
        if (!$this->raPropalDates->contains($raPropalDate)) {
            $this->raPropalDates->add($raPropalDate);
            $raPropalDate->setAuthor($this);
        }

        return $this;
    }

    public function removeRaPropalDate(RaPropalDate $raPropalDate): self
    {
        if ($this->raPropalDates->removeElement($raPropalDate)) {
            // set the owning side to null (unless already changed)
            if ($raPropalDate->getAuthor() === $this) {
                $raPropalDate->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RaPropalAdventure>
     */
    public function getRaPropalAdventures(): Collection
    {
        return $this->raPropalAdventures;
    }

    public function addRaPropalAdventure(RaPropalAdventure $raPropalAdventure): self
    {
        if (!$this->raPropalAdventures->contains($raPropalAdventure)) {
            $this->raPropalAdventures->add($raPropalAdventure);
            $raPropalAdventure->setAuthor($this);
        }

        return $this;
    }

    public function removeRaPropalAdventure(RaPropalAdventure $raPropalAdventure): self
    {
        if ($this->raPropalAdventures->removeElement($raPropalAdventure)) {
            // set the owning side to null (unless already changed)
            if ($raPropalAdventure->getAuthor() === $this) {
                $raPropalAdventure->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RaImage>
     */
    public function getRaImages(): Collection
    {
        return $this->raImages;
    }

    public function addRaImage(RaImage $raImage): self
    {
        if (!$this->raImages->contains($raImage)) {
            $this->raImages->add($raImage);
            $raImage->setAuthor($this);
        }

        return $this;
    }

    public function removeRaImage(RaImage $raImage): self
    {
        if ($this->raImages->removeElement($raImage)) {
            // set the owning side to null (unless already changed)
            if ($raImage->getAuthor() === $this) {
                $raImage->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HoProject>
     */
    public function getHoProjects(): Collection
    {
        return $this->hoProjects;
    }

    public function addHoProject(HoProject $hoProject): self
    {
        if (!$this->hoProjects->contains($hoProject)) {
            $this->hoProjects->add($hoProject);
            $hoProject->setAuthor($this);
        }

        return $this;
    }

    public function removeHoProject(HoProject $hoProject): self
    {
        if ($this->hoProjects->removeElement($hoProject)) {
            // set the owning side to null (unless already changed)
            if ($hoProject->getAuthor() === $this) {
                $hoProject->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HoPropalHouse>
     */
    public function getHoPropalHouses(): Collection
    {
        return $this->hoPropalHouses;
    }

    public function addHoPropalHouse(HoPropalHouse $hoPropalHouse): self
    {
        if (!$this->hoPropalHouses->contains($hoPropalHouse)) {
            $this->hoPropalHouses->add($hoPropalHouse);
            $hoPropalHouse->setAuthor($this);
        }

        return $this;
    }

    public function removeHoPropalHouse(HoPropalHouse $hoPropalHouse): self
    {
        if ($this->hoPropalHouses->removeElement($hoPropalHouse)) {
            // set the owning side to null (unless already changed)
            if ($hoPropalHouse->getAuthor() === $this) {
                $hoPropalHouse->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HoPropalActivity>
     */
    public function getHoPropalActivities(): Collection
    {
        return $this->hoPropalActivities;
    }

    public function addHoPropalActivity(HoPropalActivity $hoPropalActivity): self
    {
        if (!$this->hoPropalActivities->contains($hoPropalActivity)) {
            $this->hoPropalActivities->add($hoPropalActivity);
            $hoPropalActivity->setAuthor($this);
        }

        return $this;
    }

    public function removeHoPropalActivity(HoPropalActivity $hoPropalActivity): self
    {
        if ($this->hoPropalActivities->removeElement($hoPropalActivity)) {
            // set the owning side to null (unless already changed)
            if ($hoPropalActivity->getAuthor() === $this) {
                $hoPropalActivity->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BiBirthday>
     */
    public function getBiBirthdays(): Collection
    {
        return $this->biBirthdays;
    }

    public function addBiBirthday(BiBirthday $biBirthday): self
    {
        if (!$this->biBirthdays->contains($biBirthday)) {
            $this->biBirthdays->add($biBirthday);
            $biBirthday->setAuthor($this);
        }

        return $this;
    }

    public function removeBiBirthday(BiBirthday $biBirthday): self
    {
        if ($this->biBirthdays->removeElement($biBirthday)) {
            // set the owning side to null (unless already changed)
            if ($biBirthday->getAuthor() === $this) {
                $biBirthday->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BiPresent>
     */
    public function getBiPresents(): Collection
    {
        return $this->biPresents;
    }

    public function addBiPresent(BiPresent $biPresent): self
    {
        if (!$this->biPresents->contains($biPresent)) {
            $this->biPresents->add($biPresent);
            $biPresent->setAuthor($this);
        }

        return $this;
    }

    public function removeBiPresent(BiPresent $biPresent): self
    {
        if ($this->biPresents->removeElement($biPresent)) {
            // set the owning side to null (unless already changed)
            if ($biPresent->getAuthor() === $this) {
                $biPresent->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BiPresent>
     */
    public function getBuyPresents(): Collection
    {
        return $this->buyPresents;
    }

    public function addBuyPresent(BiPresent $buyPresent): self
    {
        if (!$this->buyPresents->contains($buyPresent)) {
            $this->buyPresents->add($buyPresent);
            $buyPresent->setGuest($this);
        }

        return $this;
    }

    public function removeBuyPresent(BiPresent $buyPresent): self
    {
        if ($this->buyPresents->removeElement($buyPresent)) {
            // set the owning side to null (unless already changed)
            if ($buyPresent->getGuest() === $this) {
                $buyPresent->setGuest(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BuItem>
     */
    public function getBuItems(): Collection
    {
        return $this->buItems;
    }

    public function addBuItem(BuItem $buItem): static
    {
        if (!$this->buItems->contains($buItem)) {
            $this->buItems->add($buItem);
            $buItem->setUser($this);
        }

        return $this;
    }

    public function removeBuItem(BuItem $buItem): static
    {
        if ($this->buItems->removeElement($buItem)) {
            // set the owning side to null (unless already changed)
            if ($buItem->getUser() === $this) {
                $buItem->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BuCategory>
     */
    public function getBuCategories(): Collection
    {
        return $this->buCategories;
    }

    public function addBuCategory(BuCategory $buCategory): static
    {
        if (!$this->buCategories->contains($buCategory)) {
            $this->buCategories->add($buCategory);
            $buCategory->setUser($this);
        }

        return $this;
    }


    public function removeBuCategory(BuCategory $buCategory): static
    {
        if ($this->buCategories->removeElement($buCategory)) {
            // set the owning side to null (unless already changed)
            if ($buCategory->getUser() === $this) {
                $buCategory->setUser(null);
            }
        }

        return $this;
    }

    public function getBudgetYear(): ?int
    {
        return $this->budgetYear;
    }

    public function setBudgetYear(?int $budgetYear): static
    {
        $this->budgetYear = $budgetYear;

        return $this;
    }

    public function getBudgetInit(): ?float
    {
        return $this->budgetInit !== null ? $this->budgetInit / 100 : null;
    }

    public function setBudgetInit(?float $budgetInit): static
    {
        $this->budgetInit = $budgetInit !== null ? (int) round($budgetInit * 100) : null;

        return $this;
    }

    /**
     * @return Collection<int, BuRecurrent>
     */
    public function getBuRecurrents(): Collection
    {
        return $this->buRecurrents;
    }

    public function addBuRecurrent(BuRecurrent $buRecurrent): static
    {
        if (!$this->buRecurrents->contains($buRecurrent)) {
            $this->buRecurrents->add($buRecurrent);
            $buRecurrent->setUser($this);
        }

        return $this;
    }

    public function removeBuRecurrent(BuRecurrent $buRecurrent): static
    {
        if ($this->buRecurrents->removeElement($buRecurrent)) {
            // set the owning side to null (unless already changed)
            if ($buRecurrent->getUser() === $this) {
                $buRecurrent->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CrTrade>
     */
    public function getCrTrades(): Collection
    {
        return $this->crTrades;
    }

    public function addCrTrade(CrTrade $crTrade): static
    {
        if (!$this->crTrades->contains($crTrade)) {
            $this->crTrades->add($crTrade);
            $crTrade->setUser($this);
        }

        return $this;
    }

    public function removeCrTrade(CrTrade $crTrade): static
    {
        if ($this->crTrades->removeElement($crTrade)) {
            // set the owning side to null (unless already changed)
            if ($crTrade->getUser() === $this) {
                $crTrade->setUser(null);
            }
        }

        return $this;
    }

    public function isPhotosOnly(): bool
    {
        return $this->photosOnly;
    }

    public function setPhotosOnly(bool $photosOnly): static
    {
        $this->photosOnly = $photosOnly;

        return $this;
    }

    public function isPhotosAccess(): bool
    {
        return $this->photosAccess;
    }

    public function setPhotosAccess(bool $photosAccess): static
    {
        $this->photosAccess = $photosAccess;

        return $this;
    }

    public function getRunningNotes(): ?string
    {
        return $this->runningNotes;
    }

    public function setRunningNotes(?string $runningNotes): static
    {
        $this->runningNotes = $runningNotes;

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\Photo\PhMedia>
     */
    public function getPhMedia(): Collection
    {
        return $this->phMedia;
    }

    public function addPhMedia(\App\Entity\Photo\PhMedia $phMedia): static
    {
        if (!$this->phMedia->contains($phMedia)) {
            $this->phMedia->add($phMedia);
            $phMedia->setAuthor($this);
        }

        return $this;
    }

    public function removePhMedia(\App\Entity\Photo\PhMedia $phMedia): static
    {
        if ($this->phMedia->removeElement($phMedia)) {
            if ($phMedia->getAuthor() === $this) {
                $phMedia->setAuthor(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\Photo\PhAccessToken>
     */
    public function getPhAccessTokens(): Collection
    {
        return $this->phAccessTokens;
    }

    public function addPhAccessToken(\App\Entity\Photo\PhAccessToken $phAccessToken): static
    {
        if (!$this->phAccessTokens->contains($phAccessToken)) {
            $this->phAccessTokens->add($phAccessToken);
            $phAccessToken->setUser($this);
        }

        return $this;
    }

    public function removePhAccessToken(\App\Entity\Photo\PhAccessToken $phAccessToken): static
    {
        if ($this->phAccessTokens->removeElement($phAccessToken)) {
            if ($phAccessToken->getUser() === $this) {
                $phAccessToken->setUser(null);
            }
        }

        return $this;
    }

    public function getDavPassword(): ?string
    {
        return $this->davPassword;
    }

    public function setDavPassword(?string $davPassword): static
    {
        $this->davPassword = $davPassword;

        return $this;
    }

    public function getDriveQuota(): int
    {
        return (int) $this->driveQuota;
    }

    public function setDriveQuota(int $driveQuota): static
    {
        $this->driveQuota = $driveQuota;

        return $this;
    }
}
