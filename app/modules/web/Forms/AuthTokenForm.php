<?php

declare(strict_types=1);
/**
 * sysPass
 *
 * @author    nuxsmin
 * @link      https://syspass.org
 * @copyright 2012-2019, Rubén Domínguez nuxsmin@$syspass.org
 *
 * This file is part of sysPass.
 *
 * sysPass is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * sysPass is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 *  along with sysPass.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace SP\Modules\Web\Forms;

use Psr\Container\ContainerInterface;
use SP\Core\Acl\Acl;
use SP\Core\Acl\ActionsInterface;
use SP\Core\Exceptions\ValidationException;
use SP\DataModel\AuthTokenData;
use SP\Services\AuthToken\AuthTokenService;

/**
 * Class ApiTokenForm
 *
 * @package SP\Modules\Web\Forms
 */
final class AuthTokenForm extends FormBase implements FormInterface
{
    /**
     * @var AuthTokenData
     */
    protected $authTokenData;

    /**
     * @var bool
     */
    protected $refresh = false;

    /**
     * @var Acl
     */
    private $acl;

    protected function initialize(ContainerInterface $container): void
    {
        $this->acl = $container->get(Acl::class);
    }

    /**
     * Validar el formulario
     *
     * @param $action
     *
     * @throws ValidationException
     */
    public function validate($action): self
    {
        switch ($action) {
            case ActionsInterface::AUTHTOKEN_CREATE:
            case ActionsInterface::AUTHTOKEN_EDIT:
                $this->analyzeRequestData();
                $this->checkCommon();
                break;
        }

        return $this;
    }

    /**
     * Analizar los datos de la petición HTTP
     */
    protected function analyzeRequestData(): void
    {
        $this->refresh = $this->request->analyzeBool('refreshtoken', false);

        $this->authTokenData = new AuthTokenData();
        $this->authTokenData->setId($this->itemId);
        $this->authTokenData->setUserId($this->request->analyzeInt('users'));
        $this->authTokenData->setActionId($this->request->analyzeInt('actions'));
        $this->authTokenData->setHash($this->request->analyzeEncrypted('pass'));
    }

    /**
     * @throws ValidationException
     */
    protected function checkCommon(): void
    {
        if (0 === $this->authTokenData->getUserId()) {
            throw new ValidationException(__u('User not set'));
        }

        if (0 === $this->authTokenData->getActionId()
            || !array_key_exists($this->authTokenData->getActionId(), AuthTokenService::getTokenActions())
        ) {
            throw new ValidationException(__u('Action not set'));
        }

        $this->checkGrant();

        if ((AuthTokenService::isSecuredAction($this->authTokenData->getActionId()) || $this->isRefresh())
            && empty($this->authTokenData->getHash())
        ) {
            throw new ValidationException(__u('Password cannot be blank'));
        }
    }

    /**
     * Makes sure that the token does not give more permissions than its creator has.
     *
     * An application administrator can make each token.
     * A different user can make a token only for the own user and for an action that the own profile permits.
     *
     * @throws ValidationException
     */
    private function checkGrant(): void
    {
        $userData = $this->context->getUserData();

        if ($userData->getIsAdminApp()) {
            return;
        }

        $actionId = $this->authTokenData->getActionId();

        if ((int) $this->authTokenData->getUserId() !== (int) $userData->getId()
            // Each user can search accounts. The profile check has no rule for this action.
            || ($actionId !== ActionsInterface::ACCOUNT_SEARCH && !$this->acl->checkUserAccess($actionId))
        ) {
            throw new ValidationException(__u('You don\'t have permission to do this operation'));
        }
    }

    /**
     * @return bool
     */
    public function isRefresh()
    {
        return $this->refresh;
    }

    /**
     * @return AuthTokenData
     */
    public function getItemData()
    {
        return $this->authTokenData;
    }
}
