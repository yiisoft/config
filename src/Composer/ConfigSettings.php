<?php

declare(strict_types=1);

namespace Yiisoft\Config\Composer;

use Composer\Composer;
use Composer\Factory;
use Composer\Package\BasePackage;

use function dirname;

/**
 * @internal
 * @phpstan-type PackageConfigurationType = array<string, string|list<string>>
 * @phpstan-type EnvironmentsConfigurationType = array<string, array<string, string|string[]>>
 */
final class ConfigSettings
{
    private readonly Options $options;

    /**
     * @var PackageConfigurationType
     */
    private readonly array $packageConfiguration;

    /**
     * @var EnvironmentsConfigurationType
     */
    private readonly array $environmentsConfiguration;

    /**
     * @param array<mixed> $composerExtra
     */
    private function __construct(
        private readonly string $path,
        array $composerExtra,
    ) {
        /**
         * @var string|null $configPluginFile
         */
        $configPluginFile = $composerExtra['config-plugin-file'] ?? null;

        if ($configPluginFile !== null) {
            /**
             * @var array<string, mixed> $extra
             */
            $extra = require $this->path . '/' . $configPluginFile;
        } else {
            $extra = $composerExtra;
        }

        $this->options = new Options($extra);

        /** @var PackageConfigurationType $packageConfiguration */
        $packageConfiguration = (array) ($extra['config-plugin'] ?? []);
        $this->packageConfiguration = $packageConfiguration;

        /** @var EnvironmentsConfigurationType $environmentsConfiguration */
        $environmentsConfiguration = $extra['config-plugin-environments'] ?? [];
        $this->environmentsConfiguration = $environmentsConfiguration;
    }

    public static function forRootPackage(Composer $composer): self
    {
        /**
         * @var non-empty-string $rootPath Because the Composer file always exists when the plugin is running.
         */
        $rootPath = realpath(dirname(Factory::getComposerFile()));
        return new self(
            $rootPath,
            $composer->getPackage()->getExtra(),
        );
    }

    public static function forVendorPackage(Composer $composer, BasePackage $package): self
    {
        /**
         * @var string $rootPath Because we use library and composer-plugins only which always has installation path.
         * @see PackagesListBuilder::getAllPackages()
         */
        $rootPath = $composer->getInstallationManager()->getInstallPath($package);
        return new self($rootPath, $package->getExtra());
    }

    public function path(): string
    {
        return $this->path;
    }

    public function configPath(): string
    {
        $sourceDirectory = $this->options->sourceDirectory();
        return $this->path . (empty($sourceDirectory) ? '' : "/$sourceDirectory");
    }

    public function options(): Options
    {
        return $this->options;
    }

    /**
     * Returns the root package configuration.
     *
     * @return PackageConfigurationType The root package configuration.
     */
    public function packageConfiguration(): array
    {
        return $this->packageConfiguration;
    }

    /**
     * Returns the environments configuration.
     *
     * @return EnvironmentsConfigurationType The environments configuration.
     */
    public function environmentsConfiguration(): array
    {
        return $this->environmentsConfiguration;
    }
}
