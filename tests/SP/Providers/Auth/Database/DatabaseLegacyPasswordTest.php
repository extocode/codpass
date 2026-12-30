<?php

namespace SP\Tests\Providers\Auth\Database;

use SP\DataModel\UserLoginData;
use SP\Providers\Auth\Database\Database;
use SP\Services\User\UserService;
use SP\Storage\Database\DatabaseConnectionData;
use SP\Tests\DatabaseTestCase;
use function SP\Tests\setupContext;

/**
 * Tests for the database login with a password hash from before version 4.1.0.
 * At that time the hash came from the cleaned form of the password.
 */
class DatabaseLegacyPasswordTest extends DatabaseTestCase
{
    private static Database $auth;
    private static UserService $userService;
    private static string $login;

    public static function setUpBeforeClass(): void
    {
        $dic = setupContext();

        self::$dataset = 'syspass_user.xml';
        self::$databaseConnectionData = $dic->get(DatabaseConnectionData::class);
        self::$auth = $dic->get(Database::class);
        self::$userService = $dic->get(UserService::class);
    }

    private function login(string $pass): UserLoginData
    {
        $userLoginData = new UserLoginData();
        $userLoginData->setLoginUser(self::$login);
        $userLoginData->setLoginPass($pass);

        return $userLoginData;
    }

    private function storePassword(string $pass): void
    {
        $user = self::$userService->getById(2);
        self::$login = $user->getLogin();
        self::$userService->updatePass(2, $pass);
    }

    public function testHashFromCleanedPassword(): void
    {
        // Version 4.0.x stored the hash of "pa" for the password "pa<ss1".
        $this->storePassword('pa');

        $userLoginData = $this->login('pa<ss1');
        $this->assertTrue(self::$auth->authenticate($userLoginData)->getAuthenticated());
        // The cleaned form goes on, because the key of the user's master password comes from it.
        $this->assertSame('pa', $userLoginData->getLoginPass());

        $this->assertTrue(self::$auth->authenticate($this->login('pa'))->getAuthenticated());
        $this->assertFalse(self::$auth->authenticate($this->login('wrong<x'))->getAuthenticated());
    }

    public function testHashFromFullPassword(): void
    {
        $this->storePassword('pa<ss1');

        $userLoginData = $this->login('pa<ss1');
        $this->assertTrue(self::$auth->authenticate($userLoginData)->getAuthenticated());
        $this->assertSame('pa<ss1', $userLoginData->getLoginPass());

        // The cleaned form is a different password now.
        $this->assertFalse(self::$auth->authenticate($this->login('pa'))->getAuthenticated());
    }
}
