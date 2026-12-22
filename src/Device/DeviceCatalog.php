<?php

namespace App\Device;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Loads the device files in devices/*.yaml once per request and validates each of them completely.
 *
 * An invalid file fails loudly with InvalidDeviceException instead of being skipped, so a typo in a device
 * file shows up on the first page view and in the test suite rather than as a silently missing device.
 */
final class DeviceCatalog
{
    private const SLUG_PATTERN = '/^[a-z0-9-]{1,64}$/';

    /** @var array<string, Device>|null */
    private ?array $devices = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/devices')]
        private readonly string $directory,
        private readonly DeviceValidator $validator = new DeviceValidator(),
    ) {
    }

    /**
     * @return array<string, Device> devices by slug, sorted by slug
     */
    public function all(): array
    {
        if (null === $this->devices) {
            $this->devices = $this->loadAll();
        }

        return $this->devices;
    }

    public function get(string $slug): ?Device
    {
        return $this->all()[$slug] ?? null;
    }

    /**
     * @throws InvalidDeviceException
     */
    public function loadFile(string $file): Device
    {
        $slug = basename($file, '.yaml');
        if (!preg_match(self::SLUG_PATTERN, $slug)) {
            throw InvalidDeviceException::forFile($file, ['The file name must be 1 to 64 characters of a-z, 0-9 and "-", plus .yaml.']);
        }

        try {
            $raw = Yaml::parseFile($file);
        } catch (ParseException $exception) {
            throw InvalidDeviceException::forFile($file, [$exception->getMessage()], $exception);
        }
        if (!\is_array($raw)) {
            throw InvalidDeviceException::forFile($file, ['The file does not hold a mapping.']);
        }

        try {
            /** @var array<string, mixed> $definition */
            $definition = (new Processor())->processConfiguration(new DeviceConfiguration(), [$raw]);
        } catch (InvalidConfigurationException $exception) {
            throw InvalidDeviceException::forFile($file, [$exception->getMessage()], $exception);
        }

        $problems = $this->validator->validate($definition);
        if ([] !== $problems) {
            throw InvalidDeviceException::forFile($file, $problems);
        }

        return new Device($slug, $definition);
    }

    /**
     * @return array<string, Device>
     */
    private function loadAll(): array
    {
        $files = glob($this->directory.'/*.yaml') ?: [];
        sort($files);

        $devices = [];
        foreach ($files as $file) {
            $device = $this->loadFile($file);
            $devices[$device->slug()] = $device;
        }

        return $devices;
    }
}
