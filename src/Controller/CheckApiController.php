<?php

namespace App\Controller;

use App\Device\Device;
use App\Device\DeviceCatalog;
use App\Dto\CheckInput;
use App\Entity\CheckResult;
use App\Entity\CheckStatus;
use App\Repository\CheckResultRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * JSON API for the marked results of a device. The checklist page and app:checks:report read the same data.
 *
 * Errors come back as JSON with title, status and detail through the serializer's error renderer, because every
 * route here has the json format. A path or method that matches no route has no format, so its error is HTML
 * unless the request accepts JSON.
 */
#[Route('/api/devices/{slug}/checks', requirements: ['slug' => '[a-z0-9-]+'], format: 'json')]
final class CheckApiController extends AbstractController
{
    public function __construct(
        private readonly DeviceCatalog $catalog,
        private readonly CheckResultRepository $results,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Returns every stored result of the device by control id. Controls without one are absent.
     */
    #[Route('', name: 'api_checks_list', methods: ['GET'])]
    public function list(string $slug): JsonResponse
    {
        $device = $this->device($slug);

        $checks = [];
        foreach ($this->results->findByDeviceIndexed($slug) as $controlId => $result) {
            if ($device->hasControl($controlId)) {
                $checks[$controlId] = $result->toArray();
            }
        }

        return new JsonResponse(['device' => $slug, 'checks' => (object) $checks]);
    }

    /**
     * Stores the result of one control. A blank result (untested, no note) deletes the stored row instead.
     */
    #[Route('/{controlId}', name: 'api_checks_save', requirements: ['controlId' => '[a-z0-9-]+'], methods: ['PUT'])]
    public function save(string $slug, string $controlId, #[MapRequestPayload] CheckInput $input): Response
    {
        $device = $this->device($slug);
        if (!$device->hasControl($controlId)) {
            throw $this->createNotFoundException(\sprintf('Device "%s" has no control "%s".', $slug, $controlId));
        }

        $status = CheckStatus::from($input->status);
        $symptoms = array_values(array_unique($input->symptoms));
        $note = trim($input->note);

        if (CheckStatus::Fault !== $status && [] !== $symptoms) {
            throw new UnprocessableEntityHttpException('Symptoms can only be set for a fault.');
        }
        $unknown = array_diff($symptoms, $device->symptomsOf($controlId));
        if ([] !== $unknown) {
            throw new UnprocessableEntityHttpException(\sprintf('Control "%s" offers no symptom "%s".', $controlId, implode('", "', $unknown)));
        }

        $result = $this->results->findOneForControl($slug, $controlId);

        if (CheckStatus::Untested === $status && '' === $note) {
            if (null !== $result) {
                $this->entityManager->remove($result);
                $this->entityManager->flush();
            }

            return new Response(null, Response::HTTP_NO_CONTENT);
        }

        if (null === $result) {
            $result = new CheckResult($slug, $controlId);
            $this->entityManager->persist($result);
        }
        $result->update($status, $symptoms, $note, new \DateTimeImmutable());
        $this->entityManager->flush();

        return new JsonResponse($result->toArray());
    }

    private function device(string $slug): Device
    {
        return $this->catalog->get($slug) ?? throw $this->createNotFoundException(\sprintf('There is no device "%s".', $slug));
    }
}
