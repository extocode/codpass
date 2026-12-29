<?php

namespace SP\Tests\Services\Install;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SP\Config\Config;
use SP\Core\Exceptions\SPException;
use SP\Services\Install\InstallData;
use SP\Services\Install\Installer;

use function SP\Tests\setupContext;

/**
 * Regression test for CVE-2026-129110.
 * The installer must not run on an installed instance.
 */
#[Group('unit')]
class InstallerGuardTest extends TestCase
{
    public function testRunFailsWhenInstalled(): void
    {
        $dic = setupContext();
        $config = $dic->get(Config::class);
        $configData = $config->getConfigData();
        $dbHost = $configData->getDbHost();
        $configData->setInstalled(true);
        $config->updateConfig($configData);

        $params = new InstallData();
        $params->setAdminLogin('attacker');
        $params->setAdminPass('attacker_pass');
        $params->setMasterPassword('00123456789');
        $params->setDbAdminUser('root');
        $params->setDbAdminPass('root');
        $params->setDbName('rogue');
        $params->setDbHost('rogue.example.org');

        try {
            $dic->get(Installer::class)->run($params);
            $this->fail('The installer ran on an installed instance');
        } catch (SPException $e) {
            $this->assertSame('The application is already installed', $e->getMessage());
        }

        // The configuration must stay unchanged.
        $this->assertTrue($config->getConfigData()->isInstalled());
        $this->assertSame($dbHost, $config->getConfigData()->getDbHost());
    }
}
