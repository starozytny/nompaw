<?php

namespace App\Controller\InternApi\Budget;

use App\Entity\Budget\BuItem;
use App\Entity\Budget\BuRule;
use App\Repository\Budget\BuCategoryRepository;
use App\Repository\Budget\BuItemRepository;
use App\Repository\Budget\BuRuleRepository;
use App\Service\Api\ApiResponse;
use App\Service\Budget\CategorizationService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/intern/api/budget/rules', name: 'intern_api_budget_rules_')]
class RulesController extends AbstractController
{
    #[Route('/list', name: 'list', options: ['expose' => true], methods: 'GET')]
    public function list(BuRuleRepository $repository, ApiResponse $apiResponse): Response
    {
        return $apiResponse->apiJsonResponse($repository->findBy(['user' => $this->getUser()], ['id' => 'ASC']), BuRule::LIST);
    }

    /** Builds an unsaved rule from the payload; null if the category is not the user's. */
    private function buildRule(BuRule $obj, object $data, BuCategoryRepository $categoryRepository): ?BuRule
    {
        $category = $categoryRepository->findOneBy(['id' => $data->category ?? 0, 'user' => $this->getUser()]);
        if (!$category) {
            return null;
        }

        $keywords = array_values(array_unique(array_filter(array_map(
            fn ($k) => is_string($k) ? trim($k) : '', is_array($data->keywords ?? null) ? $data->keywords : []
        ))));

        return $obj->setUser($this->getUser())->setCategory($category)->setKeywords($keywords)->setMatchAll((bool) ($data->matchAll ?? true));
    }

    /** @return BuItem[] uncategorised items of the rule's type that match it */
    private function matchingItems(BuRule $rule, BuItemRepository $itemRepository): array
    {
        return array_values(array_filter(
            $itemRepository->findUncategorized($this->getUser(), $rule->getCategory()->getType()),
            fn (BuItem $item) => CategorizationService::matches($rule, (string) $item->getName())
        ));
    }

    #[Route('/preview', name: 'preview', options: ['expose' => true], methods: 'POST')]
    public function preview(Request $request, ApiResponse $apiResponse, BuCategoryRepository $categoryRepository, BuItemRepository $itemRepository): Response
    {
        $data = json_decode($request->getContent());
        $rule = $data ? $this->buildRule(new BuRule(), $data, $categoryRepository) : null;
        if (!$rule) {
            return $apiResponse->apiJsonResponseBadRequest('Données invalides.');
        }

        return $apiResponse->apiJsonResponse($this->matchingItems($rule, $itemRepository), BuItem::LIST);
    }

    private function submitForm(BuRule $obj, Request $request, ApiResponse $apiResponse, ValidatorService $validator, BuRuleRepository $repository,
                                BuCategoryRepository $categoryRepository, BuItemRepository $itemRepository): JsonResponse
    {
        if ($obj->getId() && $obj->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden('Accès non autorisé.');
        }

        $data = json_decode($request->getContent());
        if ($data === null) {
            return $apiResponse->apiJsonResponseBadRequest('Les données sont vides.');
        }

        $obj = $this->buildRule($obj, $data, $categoryRepository);
        if (!$obj) {
            return $apiResponse->apiJsonResponseBadRequest('Catégorie invalide.');
        }

        $noErrors = $validator->validate($obj);
        if ($noErrors !== true) {
            return $apiResponse->apiJsonResponseValidationFailed($noErrors);
        }

        $repository->save($obj, true);

        // Retroactive step: only items ticked by the user, re-checked server side, and never an item that already has a category.
        $ids = is_array($data->applyItemIds ?? null) ? array_map('intval', $data->applyItemIds) : [];
        if ($ids) {
            foreach ($this->matchingItems($obj, $itemRepository) as $item) {
                if (in_array($item->getId(), $ids, true)) {
                    $item->setCategory($obj->getCategory());
                }
            }
            $itemRepository->getEntityManager()->flush();
        }

        return $apiResponse->apiJsonResponse($obj, BuRule::LIST);
    }

    #[Route('/create', name: 'create', options: ['expose' => true], methods: 'POST')]
    public function create(Request $request, ApiResponse $apiResponse, ValidatorService $validator, BuRuleRepository $repository,
                           BuCategoryRepository $categoryRepository, BuItemRepository $itemRepository): Response
    {
        return $this->submitForm(new BuRule(), $request, $apiResponse, $validator, $repository, $categoryRepository, $itemRepository);
    }

    #[Route('/update/{id}', name: 'update', options: ['expose' => true], methods: 'PUT')]
    public function update(BuRule $obj, Request $request, ApiResponse $apiResponse, ValidatorService $validator, BuRuleRepository $repository,
                           BuCategoryRepository $categoryRepository, BuItemRepository $itemRepository): Response
    {
        return $this->submitForm($obj, $request, $apiResponse, $validator, $repository, $categoryRepository, $itemRepository);
    }

    #[Route('/delete/{id}', name: 'delete', options: ['expose' => true], methods: 'DELETE')]
    public function delete(BuRule $obj, BuRuleRepository $repository, ApiResponse $apiResponse): Response
    {
        if ($obj->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden('Accès non autorisé.');
        }

        $repository->remove($obj, true);

        return $apiResponse->apiJsonResponseSuccessful("ok");
    }
}
