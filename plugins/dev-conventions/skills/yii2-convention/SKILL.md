---
name: yii2-convention
description: This skill should be used when generating or reviewing PHP code in a Yii2 (advanced template) application — for example when the user asks to "create a use case", "create a business logic model", "add a Yii2 controller action" for a non-CRUD endpoint, "add a web controller", "render a view", "show a form with flash errors", "create a Yii2 module", "add a service class", "call a vendor/third-party API", "upload to cloud storage", "change an application config value", "register a component", "follow Yii2 convention", or generates code touching a `backend/modules/**/models`, `frontend/modules/**/models`, `console/modules/**/models`, the corresponding `**/controllers`, `**/services`, or `**/views` folder, or any `config/main.php`, `config/main-local.php`, or `environments/` file.
version: 0.7.1
---

# Yii2 Application Convention

Defines how Yii2 (advanced template) applications are organized — applications, modules, services, use cases, and controllers — and the exact code shape to generate for each.

## Core Concepts

### Application
The advanced template ships three applications: `backend`, `frontend`, `console`. `common` is not an application; other applications may be added per project (e.g. `api`). Use the alias `@app` to refer to the current application in convention text and paths; when generating code, replace `@app` with the concrete application name (`backend`, `frontend`, etc.) in namespaces and file paths.

### Configuration
An application's default configuration lives in `@app/config/main.php` — `backend/config/main.php`, `frontend/config/main.php`, `console/config/main.php`, and so on. That is where a new component, module registration, or changed default value belongs when it concerns that one application.

A default value used by more than one application — all of them, or just two — goes in `common/config/main.php` instead, declared once. Do not copy the same setting into each application's `main.php`; the copies drift. Only the applications that genuinely differ override the common value in their own `main.php`.

Never modify `main-local.php` under `environments/`. Those files are templates the `init` script copies into each application's `config/` folder, and the copy is a machine-local, gitignored file a developer hand-edits for host-specific values (database credentials, local URLs, debug toggles). A default placed there reaches nobody else's machine and is overwritten the next time `init` runs. Put it in the application's `main.php` instead, and let `main-local.php` override only what genuinely differs per machine.

### Module
A module groups features that share a purpose (e.g. `loyalty`, covering collect, redeem, and rule management). Nest module folders as:
`@app[/modules/<MODULE-NAME>[/modules/<SUB-MODULE-NAME>[..]]]`

### Service
A service handles non-business logic: external I/O such as cloud storage uploads or third-party API calls. Inject services into use cases through `__construct()`.

Every service method that returns a result obtained from a vendor — an HTTP call to a third-party API, a cloud storage operation, any outbound request — returns a **3-tuple**, the same three positions on success and on failure:

```php
[bool $success, mixed $result, int $statusCode]
```

- `$success` — `true` when the call succeeded, `false` when it failed.
- `$result` — the decoded response payload on success; the error message on failure.
- `$statusCode` — the vendor's HTTP status code, taken from the response on success and from the thrown exception's response on failure.

Such a method does not throw and does not return a bare payload. Wrap the request in `try`/`catch`, log the failure with `Yii::error($message, "service")`, and return the failure tuple. The caller always destructures the same three positions:

```php
[$ok, $data, $statusCode] = $this->vendorService->fetchSomethingFromVendor($params);
```

The vendor's status code is reported, not re-thrown: the calling use case decides whether a failed vendor call is a business error (`addError()`), and the controller alone decides the status the endpoint returns. A vendor's 404 is not automatically the endpoint's 404.

Generate services following `examples/service.php`.

### Constructor property promotion (PHP8)
Any class extending `yii\base\BaseObject` — directly, or via `Component`/`Model`, which covers both Service and Use Case classes — declares its injected dependencies as typed, `private`, promoted constructor properties, instead of separate property declarations with manual assignment. Keep the trailing `$config = []` parameter and forward it to `parent::__construct($config)`, since `Yii::createObject()` and Yii2's `Yii::configure()` mechanism rely on it:

```php
public function __construct(private MyType $att1, private MyType2 $att2, $config = [])
{
    parent::__construct($config);
}
```

This applies to injected collaborators only. A use case's public, request-bound attributes (populated by `load()`, validated by `rules()`) stay plain public properties, not constructor parameters.

### Class references (`::class`)
Reference a class with PHP's native `::class` constant — `AccessControl::class`, `CollectRewardCalculation::class` — never Yii2's legacy `BaseObject::className()` helper, deprecated since Yii 2.0.14. On a class name, `::class` works on every supported PHP version.

For an **instance**, `$object::class` requires **PHP 8.0 or newer** — it is a parse error on PHP 7.x and below. Check the application's PHP version before using it:

```php
$className = $object::class;        // PHP >= 8.0 only
$className = get_class($object);    // PHP 7.x and below (and still valid on PHP 8)
```

Either way, never `$object->className()`. When the project's PHP version is unknown or mixed, `get_class($object)` is the safe choice.

Do not sweep the codebase for this. Leave existing `::className()` calls untouched in files the current task does not already modify; convert them only in files being changed anyway, as incidental cleanup within that change.

### Use Case (Business Logic Model)
A use case — the term used interchangeably with "business logic model" in this codebase — handles exactly one non-CRUD business process behind one endpoint — a REST endpoint or a web action: an operation that is more than create/read/update/delete on a single entity, typically validating and orchestrating across more than one entity and/or service. Plain single-entity CRUD does not need a use case; expose it directly through Yii2's standard REST/ActiveRecord controller instead.

- Location: `@app[/modules/<MODULE-NAME>[/modules/<SUB-MODULE-NAME>[..]]]/models/`.
- Usable only by controllers within the same module (not submodules) and by its own test class.
- Extends `yii\base\Model`.
- Public attributes represent the inputs the operation needs; `rules()` declares validators for each attribute.
- Exposes exactly one public method, `execute()`, which validates first (`$this->validate()`), then runs the logic. Split large logic into private subprocess methods.
- Each subprocess should throw `yii\base\Exception` on failure; `execute()` catches it and reports via `$this->addError()`.
- Never throws an HTTP exception (`yii\web\HttpException` or a subclass) — a use case only knows business/validation failure, not HTTP status codes. It reports failure by returning `false` from `execute()` with errors added; only the controller decides what HTTP response that becomes.
- Depends on services injected via `__construct()`, using PHP8 constructor property promotion (see "Constructor property promotion" above).
- Implements `toArray()` to define the HTTP response payload. A REST controller serializes the model through it; a web controller renders a view instead and leaves it unused.

Generate use cases following `examples/business-logic-model.php`.

### Test unit for a use case
- File: `@app/tests/unit/[<MODULE-NAME>_[<SUB-MODULE-NAME>_[..]]][MODEL-NAME]Test.php` (e.g. `Loyalty_CollectRewardCalculationTest.php`, `Loyalty_Manager_CollectRewardRuleTest.php`).
- Extends `Codeception\Test\Unit`.
- Builds the use case with `Yii::createObject()`, sets attributes with `setAttributes()`, calls `execute()`, then asserts the result with `verify()`.

Generate tests following `examples/model-test.php`.

### Controller
Groups actions where each action uses exactly one use case. These rules hold for every controller, whatever its base class:

- Name controllers with at most 2 words, since the name becomes a URL path segment; name it after the sub-feature (e.g. `CollectController` inside the `loyalty` module).
- Guard every action with an `AccessControl` rule using permission name `@app[_<module-name>[_<sub-module-name>[..]]]:<controller-name>::<action-name>` (e.g. `frontend_loyalty:collect::calculate`), and declare the action's allowed verbs in `VerbFilter`.
- Build the use case with `Yii::createObject()` and populate it with `load()`. The form name argument differs by controller type — see below.
- Owns all HTTP-level error handling: the controller is the only place allowed to throw `yii\web\HttpException` (or a subclass, e.g. `NotFoundHttpException`) when an action needs to surface a specific HTTP status.

Only the action body differs between a REST and a web controller.

#### REST controller (`yii\rest\Controller`)
The action answers with a payload. Build the model, `load($this->request->post(), "")` — empty form name, since a REST client posts the attributes flat — call `execute()`, and return the model — Yii2 serializes it through `toArray()`. The action never renders a view.

Generate REST controllers following `examples/controller.php`.

#### Web controller (`yii\web\Controller`)
The action answers with a rendered view or a redirect, never the model, so `toArray()` goes unused — the view decides what is displayed. One action serves both verbs: GET renders the form, POST submits it (`"calculate" => ["GET", "POST"]` in `VerbFilter`).

Action body:

1. Build the use case with `Yii::createObject()`.
2. Only on POST (`$this->request->isPost`; old Yii2 without `$this->request`: `Yii::$app->request`), `load($request->post())` and call `execute()`. No empty form name here, unlike a REST action: the view posts its inputs under the model's form name (`CollectRewardCalculation[attribute1]`), which is what `load()` expects by default.
3. `execute()` returned `true` → `return $this->redirect([...])`.
4. `execute()` returned `false` → push every message from `$form->getErrorSummary(true)` into the session with `Yii::$app->session->addFlash("error", $message)`, then fall through to the render.
5. Otherwise — a GET, or a POST that failed — `return $this->render("<view>", ["model" => $form]);`

Use case errors reach the page as flash messages; the use case itself still knows nothing about HTTP or about views.

Generate web controllers following `examples/web-controller.php`.

## Workflow

1. Identify the module (and submodule, if any) the feature belongs to.
2. Confirm the feature actually needs a use case — a new API endpoint whose process is more than plain CRUD on one entity. If it's plain CRUD, use Yii2's standard REST/ActiveRecord controller instead and skip the rest of this workflow.
3. Create the use case under `<module>/models/`, following `examples/business-logic-model.php`.
4. Create its test under `@app/tests/unit/`, following `examples/model-test.php`.
5. Add or extend the controller under `<module>/controllers/`, wiring the new action's permission and verbs into `behaviors()`. Follow `examples/controller.php` when the endpoint answers with a payload (`yii\rest\Controller`), `examples/web-controller.php` when it answers with a page (`yii\web\Controller`).

## Additional Resources

- `examples/business-logic-model.php` — use case template (attributes, `rules()`, `execute()`, `toArray()`).
- `examples/controller.php` — REST controller template (`yii\rest\Controller`) with `AccessControl` and `VerbFilter`; the action returns the model.
- `examples/model-test.php` — Codeception unit test template for a use case.
- `examples/web-controller.php` — web controller template (`yii\web\Controller`): POST branch, redirect on success, error flashes, render on GET.
- `examples/service.php` — service template: Guzzle client built in the constructor, vendor call returning the `[success, result, statusCode]` 3-tuple.
