<?php

namespace SP\Tests\Modules\Web\Forms;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SP\Core\Acl\ActionsInterface;
use SP\Core\Exceptions\ValidationException;
use SP\Modules\Web\Forms\UserForm;
use function SP\Tests\setupContext;

/**
 * Tests for the guard against the deletion of the own user.
 */
class UserFormTest extends TestCase
{
    /**
     * The session user of setupContext() has the id 1.
     * The route gives the id of a single delete as a string.
     */
    #[DataProvider('ownUserProvider')]
    public function testDeleteOwnUserIsRefused($itemId)
    {
        $this->expectException(ValidationException::class);

        (new UserForm(setupContext(), $itemId))->validate(ActionsInterface::USER_DELETE);
    }

    #[DataProvider('otherUserProvider')]
    public function testDeleteOtherUserIsPermitted($itemId)
    {
        $form = new UserForm(setupContext(), $itemId);

        $this->assertSame($form, $form->validate(ActionsInterface::USER_DELETE));
    }

    public static function ownUserProvider(): array
    {
        return [['1'], [1], [['2', '1']], [[2, 1]]];
    }

    public static function otherUserProvider(): array
    {
        return [['2'], [2], [['2', '3']], [null]];
    }
}
