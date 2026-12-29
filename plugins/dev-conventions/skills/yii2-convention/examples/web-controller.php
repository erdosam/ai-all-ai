<?php
namespace frontend\modules\loyalty\controllers;

use frontend\modules\loyalty\models\CollectRewardCalculation;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

/**
 * Web controller template — same structure as examples/controller.php
 * (one action = one use case, 2-word name, same permission format, owns all
 * HTTP errors); only the action body differs, because the action answers with
 * a rendered view or a redirect instead of a serialized model.
 */
class CollectController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['frontend_loyalty:collect::calculate'],
                        'actions' => ['calculate'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    // GET renders the form, POST submits it — one action serves both.
                    'calculate' => ['GET', 'POST'],
                ],
            ],
        ];
    }

    public function actionCalculate()
    {
        $form = Yii::createObject(CollectRewardCalculation::class);
        $request = $this->request; // Old Yii2: Yii::$app->request
        if ($request->isPost) {
            // No empty form name here (unlike the REST template): the view
            // posts its inputs under the model's form name.
            $form->load($request->post());
            if ($form->execute()) {
                return $this->redirect(['route']);
            }
            // execute() returned false: surface the use case's errors as
            // flash messages and fall through to re-render the form.
            foreach ($form->getErrorSummary(true) as $error) {
                Yii::$app->session->addFlash('error', $error);
            }
        }

        return $this->render('calculate', [
            'model' => $form,
        ]);
    }
}
