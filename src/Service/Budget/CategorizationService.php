<?php

namespace App\Service\Budget;

use App\Entity\Budget\BuCategory;
use App\Entity\Budget\BuItem;
use App\Entity\Budget\BuRule;
use App\Entity\Main\User;
use App\Repository\Budget\BuRuleRepository;

class CategorizationService
{
    public function __construct(private readonly BuRuleRepository $ruleRepository) {}

    /** Case- and accent-insensitive, so "Café" matches "cafe". */
    public static function normalize(string $text): string
    {
        $text = transliterator_transliterate('NFD; [:Nonspacing Mark:] Remove; NFC', $text) ?: $text;

        return mb_strtolower($text);
    }

    public static function matches(BuRule $rule, string $label): bool
    {
        $label = self::normalize($label);
        $keywords = array_filter(array_map(fn ($k) => self::normalize(trim($k)), $rule->getKeywords()), fn ($k) => $k !== '');
        if (!$keywords) {
            return false;
        }

        $found = array_map(fn ($k) => str_contains($label, $k), $keywords);

        return $rule->isMatchAll() ? !in_array(false, $found, true) : in_array(true, $found, true);
    }

    /** First rule (oldest first) that matches the item label and whose category has the item's type. */
    public function findCategory(User $user, BuItem $item): ?BuCategory
    {
        foreach ($this->ruleRepository->findBy(['user' => $user], ['id' => 'ASC']) as $rule) {
            if ($rule->getCategory()->getType() === $item->getType() && self::matches($rule, (string) $item->getName())) {
                return $rule->getCategory();
            }
        }

        return null;
    }
}
