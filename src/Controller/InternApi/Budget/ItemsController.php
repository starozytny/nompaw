<?php

namespace App\Controller\InternApi\Budget;

use App\Entity\Budget\BuItem;
use App\Entity\Enum\Budget\TypeType;
use App\Repository\Budget\BuCategoryRepository;
use App\Repository\Budget\BuItemRepository;
use App\Service\Api\ApiResponse;
use App\Service\Budget\CategorizationService;
use App\Service\Data\DataBudget;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/intern/api/budget/items', name: 'intern_api_budget_items_')]
class ItemsController extends AbstractController
{
    public function submitForm($type, BuItemRepository $repository, BuItem $obj, Request $request, ApiResponse $apiResponse,
                               ValidatorService $validator, DataBudget $dataEntity, BuCategoryRepository $categoryRepository,
                               CategorizationService $categorization): JsonResponse
    {
        if ($type == "update" && $obj->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden('Accès non autorisé.');
        }

        $data = json_decode($request->getContent());
        if ($data === null) {
            return $apiResponse->apiJsonResponseBadRequest('Les données sont vides.');
        }

        $obj = $dataEntity->setDataItem($obj, $data);
        $obj->setUser($this->getUser());

        $category = $categoryRepository->findOneBy(['id' => $data->category, 'user' => $this->getUser()]);
        $obj->setCategory($category ?? ($type == "create" ? $categorization->findCategory($this->getUser(), $obj) : null));

        if($type == "update") {
            $obj->setUpdatedAt(new \DateTime());
        }

        $noErrors = $validator->validate($obj);
        if ($noErrors !== true) {
            return $apiResponse->apiJsonResponseValidationFailed($noErrors);
        }

        $repository->save($obj, true);
        return $apiResponse->apiJsonResponse($obj, BuItem::LIST);
    }

    #[Route('/create', name: 'create', options: ['expose' => true], methods: 'POST')]
    public function create(Request $request, ApiResponse $apiResponse, ValidatorService $validator,
                           DataBudget $dataEntity, BuItemRepository $repository, BuCategoryRepository $categoryRepository,
                           CategorizationService $categorization): Response
    {
        return $this->submitForm("create", $repository, new BuItem(), $request, $apiResponse, $validator, $dataEntity, $categoryRepository, $categorization);
    }

    #[Route('/update/{id}', name: 'update', options: ['expose' => true], methods: 'PUT')]
    public function update(Request $request, BuItem $obj, ApiResponse $apiResponse, ValidatorService $validator,
                           DataBudget $dataEntity, BuItemRepository $repository, BuCategoryRepository $categoryRepository,
                           CategorizationService $categorization): Response
    {
        return $this->submitForm("update", $repository, $obj, $request, $apiResponse, $validator, $dataEntity, $categoryRepository, $categorization);
    }

    #[Route('/delete/{id}', name: 'delete', options: ['expose' => true], methods: 'DELETE')]
    public function delete(BuItem $obj, BuItemRepository $repository, ApiResponse $apiResponse): Response
    {
        if ($obj->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden('Accès non autorisé.');
        }

        if($obj->getRecurrenceId()){
            $obj->setType(TypeType::Deleted);
            $repository->save($obj, true);

            return $apiResponse->apiJsonResponse($obj, BuItem::LIST);
        }

        // économie utilisée <-> revenu lié : affichés en 1 ligne, supprimés ensemble
        if ($obj->getLinkedItemId()) {
            $linked = $repository->find($obj->getLinkedItemId());
            if ($linked && $linked->getUser() === $obj->getUser()) {
                $repository->remove($linked);
            }
        }

        $repository->remove($obj, true);
        return $apiResponse->apiJsonResponseSuccessful("ok");
    }

    #[Route('/active/{id}', name: 'active', options: ['expose' => true], methods: 'PUT')]
    public function active(BuItem $obj, BuItemRepository $repository, ApiResponse $apiResponse): Response
    {
        if ($obj->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden('Accès non autorisé.');
        }

        $obj->setIsActive(true);
        $obj->setUpdatedAt(new \DateTime());

        $repository->save($obj, true);
        return $apiResponse->apiJsonResponse($obj, BuItem::LIST);
    }

    #[Route('/cancel/{id}', name: 'cancel', options: ['expose' => true], methods: 'PUT')]
    public function cancel(BuItem $obj, BuItemRepository $repository, ApiResponse $apiResponse): Response
    {
        if ($obj->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden('Accès non autorisé.');
        }

        if($obj->getRecurrenceId() && $obj->getType() === TypeType::Deleted){
            $obj->setType($obj->getLastType());
            $obj->setDateAt(new \DateTime());
            $obj->setUpdatedAt(new \DateTime());

            $repository->save($obj, true);
            return $apiResponse->apiJsonResponse($obj, BuItem::LIST);
        }

        return $apiResponse->apiJsonResponseBadRequest('Cette opération ne peut pas être annulée.');
    }
}
