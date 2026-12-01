<?php

namespace modules\userregistrationmodule\controllers;

use Craft;
use craft\base\Element;
use craft\helpers\StringHelper;
use craft\web\Controller;
use modules\userregistrationmodule\UserRegistrationModule;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Saves the educator pre-approval list and approves waiting educators on it.
 */
class PreapprovalsController extends Controller
{
    public function actionSaveAndApprove(): ?Response
    {
        $this->requirePostRequest();
        $this->requireCpRequest();
        $this->requirePermission('administrateUsers');

        $siteId = $this->request->getBodyParam('siteId') ?: Craft::$app->getSites()->getPrimarySite()->id;
        $globalSet = Craft::$app->getGlobals()->getSetById($this->request->getRequiredBodyParam('setId'), $siteId);

        if (!$globalSet || $globalSet->handle !== UserRegistrationModule::PREAPPROVAL_SET) {
            throw new NotFoundHttpException('Global set not found');
        }

        $this->requirePermission('editGlobalSet:' . $globalSet->uid);

        $globalSet->setFieldValuesFromRequest($this->request->getParam('fieldsLocation', 'fields'));
        $globalSet->setScenario(Element::SCENARIO_LIVE);

        if (!Craft::$app->getElements()->saveElement($globalSet)) {
            $this->setFailFlash(StringHelper::upperCaseFirst(Craft::t('app', 'Couldn’t save {type}.', [
                'type' => Craft::t('app', 'global set'),
            ])));
            Craft::$app->getUrlManager()->setRouteParams(['globalSet' => $globalSet]);

            return null;
        }

        $approved = UserRegistrationModule::$instance->approveListedEducators();

        $this->setSuccessFlash(Craft::t('app', 'Saved. Approved {count, plural, =1{# waiting educator} other{# waiting educators}}.', [
            'count' => $approved,
        ]));

        return $this->redirectToPostedUrl($globalSet);
    }
}
