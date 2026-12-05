<?php

namespace App\Entity\Budget;

use App\Entity\Main\User;
use App\Repository\Budget\BuRuleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Auto-categorisation rule: a new item whose label contains the keywords (all or any) gets the category.
 */
#[ORM\Entity(repositoryClass: BuRuleRepository::class)]
class BuRule
{
    const LIST = ['burule_list'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['burule_list'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['burule_list'])]
    #[Assert\NotNull]
    private ?BuCategory $category = null;

    /** @var string[] */
    #[ORM\Column(type: Types::JSON)]
    #[Groups(['burule_list'])]
    #[Assert\Count(min: 1, max: 10)]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    private array $keywords = [];

    #[ORM\Column]
    #[Groups(['burule_list'])]
    private bool $matchAll = true;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getCategory(): ?BuCategory
    {
        return $this->category;
    }

    public function setCategory(?BuCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    /** @return string[] */
    public function getKeywords(): array
    {
        return $this->keywords;
    }

    /** @param string[] $keywords */
    public function setKeywords(array $keywords): static
    {
        $this->keywords = array_values($keywords);

        return $this;
    }

    public function isMatchAll(): bool
    {
        return $this->matchAll;
    }

    public function setMatchAll(bool $matchAll): static
    {
        $this->matchAll = $matchAll;

        return $this;
    }
}
