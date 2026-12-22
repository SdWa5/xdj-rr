<?php

namespace App\Controller;

use App\Device\DeviceCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The device list and the checklist page of one device.
 */
final class DeviceController extends AbstractController
{
    /** Escapes <, >, &, ' and " so the JSON can sit inside a <script> element. */
    private const SCRIPT_JSON_FLAGS = \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT | \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE;

    public function __construct(private readonly DeviceCatalog $catalog)
    {
    }

    #[Route('/', name: 'device_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('device/index.html.twig', ['devices' => $this->catalog->all()]);
    }

    #[Route('/devices/{slug}', name: 'device_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $device = $this->catalog->get($slug) ?? throw $this->createNotFoundException(\sprintf('There is no device "%s".', $slug));

        return $this->render('device/show.html.twig', [
            'device' => $device,
            'definition' => $device->definition(),
            'client_json' => json_encode($device->clientData(), self::SCRIPT_JSON_FLAGS),
            'api_url' => $this->generateUrl('api_checks_list', ['slug' => $slug]),
        ]);
    }
}
