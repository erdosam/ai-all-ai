## Application
By default, using Yii2 advanced template, the applications are `backend`, `frontend`, and `console`.
The `common` is not considered as application.
Application can be added, e.g. in mall there's application `api`.
In this document, alias `@app` will be used to point to "current" Yii application.
But, while generating the code, `@app` should be replaced by `backend`, `frontend`, etc.

## Module
Is group of features that has similar purpose. For example loyalty feature.
In loyalty feature, user can do collect, redeem, manage loyalty rules, etc.
The module folder format is `@app[/modules/<MODULE-NAME>[/modules/<SUB-MODULE-NAME>[..]]]`

## Service
Is a class that handle non business logic. Such as storing file to cloud storage, sending request to vendor APIs, etc.

A method that returns a result from a vendor, e.g. `fetchSomethingFromVendor()`, must return a 3-tupple:
`[bool $success, mixed $result, int $statusCode]`.
- `$success` is `true` when the call succeeded, `false` when it failed.
- `$result` is the decoded response payload when it succeeded, the error message when it failed.
- `$statusCode` is the vendor http status code, taken from the response when it succeeded and from the thrown exception's response when it failed.

The method never throws, it catches, logs with `Yii::error($errMessage, "service")`, and returns the failure tupple.
The caller always destructures the same three positions:
```php
[$ok, $data, $statusCode] = $this->vendorService->fetchSomethingFromVendor($params);
```
The vendor status code is only reported. The business logic model decides whether a failed call is a business error (`addError()`), and the controller decides the http status of the endpoint.

Example and format of the service class:
```php
namespace frontend\modules\loyalty\services;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use Yii;
use yii\base\BaseObject;
class RewardService extends BaseObject
{
    public $baseUrl;
    private $client;
    public function __construct(private OtherService $otherService, $config = [])
    {
        parent::__construct($config);
        $this->client = new Client([
            "http_errors" => true,
            "base_uri" => $this->baseUrl,
        ]);
    }
    public function fetchSomethingFromVendor($params)
    {
        $statusCode = 500;
        try {
            $response = $this->client->post('/some/path/to/fetch', [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => $params, // or `body` depends on the vendor doc
            ]);
            $data = $this->validateResponse($response);
            return [true, $data, $response->getStatusCode()];
        } catch (BadResponseException $exc) {
            $statusCode = $exc->getResponse()->getStatusCode();
            $errMessage = $exc->getMessage();
        } catch (\Exception $exc) {
            $errMessage = $exc->getMessage();
        }
        Yii::error($errMessage, "service");

        return [false, $errMessage, $statusCode];
    }
}
```

## Business Logic Model
Will be used as a class that handle one and only one business model.
The model must be in `@app[/modules/<MODULE-NAME>[/modules/<SUB-MODULE-NAME>[..]]]/models/` folder.

The model can be used by controller whithin the same module, and not its submodule.
E.g. model `@app/modules/loyalty/models/CollectRewardCalculation.php` is only used in a contoller inside folder `@app/modules/loyalty/controllers/` and test unit class.

The model should have a test unit, the name format is 
`@app/tests/unit/[<MODULE-NAME>_[<SUB-MODULE-NAME>_[..]]][MODEL-NAME]Test.php`.
Examples of test unit name are `@app/tests/unit/Loyalty_CollectRewardCalculationTest.php`, and `@app/tests/unit/Loyalty_Manager_CollectRewardRuleTest.php`.

The model will have one public function that execute the logic, name it `execute()`.

The model can depend on services. These services should be injected through `__construct()` function.

## Throwing exception
All http errors should be thrown from controller, not model. All errors that are thrown from model is wrapped / enveloped by try-catch in the main function.

Example and format of the model class:
```php
namespace frontend\modules\loyalty\models;
use yii\base\Model;
class CollectRewardCalculation extends Model
{
    // attributes are generated based on what input required for a business logic to run
    public $attribute1;
    public $attribute2;
    public function rules()
    {
        // rules are generated based on the attributes, ai should decide the validator for each attributes
        return [];
    }
    public function execute()
    {
        // validate first
        if (!$this->validate()) {
            return false;
        }
        // bussiness logic execution
        // large process should be separated in a private method
        try {
            // each subprocess should throw yii\base\Exception if it failed
            $this->subProcess1();
            $this->subProcess2();
            $this->subProcess3();
        } catch (Exception $exc) {
            $this->addError("result", $exc->getMessage());
        }
        return !$this->hasErrors();
    }
    public function toArray()
    {
        return []; // define what should be return as http response payload/body
    }
}
```
### Test unit of a bussiness logic model
It's just example, but the format should be like this.
```php
use frontend\modules\loyalty\models\CollectRewardCalculation;
class Loyalty_CollectRewardCalculationTest extends Codeception\Test\Unit
{
    public function _fixtures() { ... }
    protected function before() { ... }
    protected function after() { ... }
    public function testHappyCalculation()
    {
        $form = Yii::createObject(CollectRewardCalculation::class);
        $form->setAttributes([...]);
        $result = $form->execute();
        codecept_debug($form->getErrorSummary(true));
        verify($result)->true();
        // other verifications if any
    }
}
```

## Controller
Is group of actions where each actions will use one business logic model.
It can be a rest controller (`yii\rest\Controller`) or a web controller (`yii\web\Controller`).
Everything is the same for both — controller name, permission, one action one model, http errors thrown from the controller.
The only difference is the action method, see "Web controller" below.
Controller name should be at most 2 words since it will be used as path. Name the container as sub feature.
E.g. in `loyalty` module, since collect is part of a loyalty, `@app/modules/loyalty/controllers/CollectController.php`

One action will handle/use one business logic model.
The action is guarded by permission `@app[_<module-name>[_<sub-module-name>[..]]]:collect::calculate`.
E.g. for model `@app\modules\loyalty\models\CollectRewardCalculation` the action in the controller `CollectController` would be:
```php
namespace frontend\modules\loyalty\controllers;
use frontend\modules\loyalty\models\CollectRewardCalculation;
use frontend\modules\loyalty\models\CollectSubmittor;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\rest\Controller;
class CollectController extends Controller
{
    public function behaviors()
    {
        return [
            "access" => [
                "class" => AccessControl::class,
                "rules" => [
                    [
                        "allow" => true,
                        "roles" => ["frontend_loyalty:collect::calculate"],
                        "actions" => ["calculate"],
                    ],
                    [
                        "allow" => true,
                        "roles" => ["frontend_loyalty:collect::submit"],
                        "actions" => ["submit"],
                    ],
                ],
            ],
            "verbs" => [
                "class" => VerbFilter::class,
                "actions" => [
                    "calculate" => ["POST"],
                    "submit" => ["POST"],
                ],
            ],
        ];
    }
    public function actionCalculate()
    {
        $form = Yii::createObject(CollectRewardCalculation::class);
        $form->load($this->request->post(), ""); // empty string since it's rest API
        //$form->load(Yii::$app->request->post(), ""); // for old yii2
        $form->execute();
        return $form;
    }
    public function actionSubmit()
    {
        $form = Yii::createObject(CollectSubmittor::class);
        $form->load(Yii::$app->request->post(), "");
        $form->execute();
        return $form;
    }
}
```

### Web controller
Extends `yii\web\Controller`. The `behaviors()` are the same, except the action accepts both verbs (`"calculate" => ["GET", "POST"]`): GET renders the form, POST submits it.

The action returns a rendered view or a redirect, never the model, so `toArray()` is not used. The errors of the business logic model are shown as flash messages.
```php
public function actionCalculate()
{
    $form = Yii::createObject(CollectRewardCalculation::class);
    $request = $this->request; // old yii2 use Yii::$app->request
    if ($request->isPost) {
        $form->load($request->post()); // not load($post, '') like the rest controller, the view posts the inputs under the model form name
        if ($form->execute()) {
            return $this->redirect(["route"]);
        }
        foreach ($form->getErrorSummary(true) as $error) {
            Yii::$app->session->addFlash("error", $error);
        }
    }
    return $this->render("calculate", [
        "model" => $form,
    ]);
}
```
