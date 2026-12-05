<?php

namespace App\Entity\Budget;

use App\Entity\Enum\Budget\TypeType;
use App\Entity\Main\User;
use App\Repository\Budget\BuCategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BuCategoryRepository::class)]
class BuCategory
{
    const SELECT = ['bucat_select'];
    const LIST   = ['bucat_list'];
    const FORM   = ['bucat_form'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['bucat_select', 'bucat_list', 'bucat_form', 'buitem_list', 'burecu_list', 'burecu_form', 'burule_list'])]
    private ?int $id = null;

    #[ORM\Column(enumType: TypeType::class)]
    #[Groups(['bucat_select', 'bucat_list', 'bucat_form', 'buitem_list', 'burecu_list', 'burecu_form', 'burule_list'])]
    #[Assert\NotNull]
    #[Assert\Choice(choices: [TypeType::Expense, TypeType::Income, TypeType::Saving])]
    private ?TypeType $type = null;

    #[ORM\Column(length: 255)]
    #[Groups(['bucat_select', 'bucat_list', 'bucat_form', 'buitem_list', 'burecu_list', 'burecu_form', 'burule_list'])]
    #[Assert\NotBlank]
    private ?string $name = null;

    /**
     * Stored in cents to avoid float rounding drift; exposed as euros via getGoal()/setGoal().
     */
    #[ORM\Column(nullable: true)]
    #[Groups(['bucat_list', 'bucat_form'])]
    private ?int $goal = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['bucat_list', 'bucat_form'])]
    private ?\DateTimeInterface $goalDate = null;

    #[ORM\ManyToOne(inversedBy: 'buCategories')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\OneToMany(mappedBy: 'category', targetEntity: BuItem::class)]
    private Collection $buItems;

    #[ORM\OneToMany(mappedBy: 'category', targetEntity: BuRecurrent::class)]
    private Collection $recurrents;

    public function __construct()
    {
        $this->buItems = new ArrayCollection();
        $this->recurrents = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getType(): ?TypeType
    {
        return $this->type;
    }

    public function setType(?TypeType $type): static
    {
        $this->type = $type;

        return $this;
    }

    #[Groups(['bucat_list'])]
    public function getTypeString(): ?string
    {
        return match ($this->type) {
            TypeType::Expense => 'Dépense',
            TypeType::Income => 'Revenu',
            TypeType::Saving => 'Economie',
            default => null,
        };
    }

    public function getGoal(): ?float
    {
        return $this->goal !== null ? $this->goal / 100 : null;
    }

    public function setGoal(?float $goal): static
    {
        $this->goal = $goal !== null ? (int) round($goal * 100) : null;

        return $this;
    }

    public function getGoalDate(): ?\DateTimeInterface
    {
        return $this->goalDate;
    }

    public function setGoalDate(?\DateTimeInterface $goalDate): static
    {
        $this->goalDate = $goalDate;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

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
            $buItem->setCategory($this);
        }

        return $this;
    }

    public function removeBuItem(BuItem $buItem): static
    {
        if ($this->buItems->removeElement($buItem)) {
            // set the owning side to null (unless already changed)
            if ($buItem->getCategory() === $this) {
                $buItem->setCategory(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BuRecurrent>
     */
    public function getRecurrents(): Collection
    {
        return $this->recurrents;
    }

    public function addRecurrent(BuRecurrent $recurrent): static
    {
        if (!$this->recurrents->contains($recurrent)) {
            $this->recurrents->add($recurrent);
            $recurrent->setCategory($this);
        }

        return $this;
    }

    public function removeRecurrent(BuRecurrent $recurrent): static
    {
        if ($this->recurrents->removeElement($recurrent)) {
            // set the owning side to null (unless already changed)
            if ($recurrent->getCategory() === $this) {
                $recurrent->setCategory(null);
            }
        }

        return $this;
    }
}
