<?php

namespace SP\Tests\Services\Account;

use SP\Core\Acl\AccountPermissionException;
use SP\Core\Acl\Acl;
use SP\Core\Context\ContextInterface;
use SP\DataModel\PublicLinkData;
use SP\Services\Account\AccountAclService;
use SP\Services\Account\AccountService;
use SP\Services\PublicLink\PublicLinkService;
use SP\Services\User\UserLoginResponse;
use SP\Storage\Database\DatabaseConnectionData;
use SP\Tests\DatabaseTestCase;
use SP\Util\PasswordUtil;

use function SP\Tests\setupContext;

/**
 * Regression tests for CVE-2026-65708, CVE-2026-65709 and CVE-2026-65710.
 * A request that refers to an account by its ID must obey the account ACL.
 * These tests need the test database.
 */
class AccountAccessCheckTest extends DatabaseTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::$dataset = 'syspass_accountAcl.xml';
        self::$databaseConnectionData = setupContext()->get(DatabaseConnectionData::class);
    }

    /**
     * Makes a new container for the given user.
     * AccountAclService keeps the user data from its start, so each user needs a new container.
     */
    private function containerForUser(int $userId, int $groupId)
    {
        AccountAclService::$useCache = false;

        $dic = setupContext();

        $userData = new UserLoginResponse();
        $userData->setId($userId);
        $userData->setUserGroupId($groupId);
        $userData->setIsAdminApp(0);
        $userData->setIsAdminAcc(0);

        $dic->get(ContextInterface::class)->setUserData($userData);

        return $dic;
    }

    public function testUserWithAccessPasses(): void
    {
        $accountService = $this->containerForUser(2, 2)->get(AccountService::class);

        $accountService->checkAccess(Acl::ACCOUNT_VIEW, 1);
        $accountService->checkAccess(Acl::ACCOUNT_EDIT, 1);
        $accountService->checkAccess(Acl::ACCOUNT_EDIT_PASS, 1);
        $accountService->checkAccess(Acl::ACCOUNT_EDIT_RESTORE, 1);
        $accountService->checkAccess(Acl::ACCOUNT_DELETE, 1);

        $this->addToAssertionCount(2);
    }

    public function testUserWithoutAccessFails(): void
    {
        $accountService = $this->containerForUser(4, 3)->get(AccountService::class);

        foreach ([Acl::ACCOUNT_VIEW, Acl::ACCOUNT_VIEW_PASS, Acl::ACCOUNT_EDIT, Acl::ACCOUNT_EDIT_PASS, Acl::ACCOUNT_EDIT_RESTORE, Acl::ACCOUNT_DELETE] as $actionId) {
            try {
                $accountService->checkAccess($actionId, 1);
                $this->fail('No account ACL check for action ' . $actionId);
            } catch (AccountPermissionException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testPublicLinkWithoutAccessFails(): void
    {
        $data = new PublicLinkData();
        $data->setItemId(1);
        $data->setHash(PasswordUtil::generateRandomBytes());
        $data->setTypeId(1);

        $this->expectException(AccountPermissionException::class);

        $this->containerForUser(4, 3)->get(PublicLinkService::class)->create($data);
    }
}
