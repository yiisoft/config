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
         * @var array{'config-plugin-file'?: string, 'config-plugin'?: PackageConfigurationType, 'config-plugin-environments'?: EnvironmentsConfigurationType, ...} $composerExtra
         */
        if (isset($composerExtra['config-plugin-file'])) {
            /**
             * @var array<string, mixed> $extra
             */
            $extra = require $this->path . '/' . $composerExtra['config-plugin-file'];
        } else {
            $extra = $composerExtra;
        }

        /**
         * @var array{'config-plugin'?: PackageConfigurationType, 'config-plugin-environments'?: EnvironmentsConfigurationType, ...} $extra
         */
        $this->options = new Options($extra);

        $this->packageConfiguration = (array) ($extra['config-plugin'] ?? []);

        $this->environmentsConfiguration = $extra['config-plugin-environments'] ?? [];
    }

    public static function forRootPackage(Composer $composer): self
    {
        return new self(
            /** @phpstan-ignore-next-line argument.type */
            realpath(dirname(Factory::getComposerFile())),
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
