---
name: lostlink-laravel-backend
description: Senior-level Laravel backend rules for the LostLink lost-and-found website only. Use this skill whenever the task touches LostLink backend code - migrations, models, controllers, form requests, services, policies, middleware, routes, notifications, events, chat token logic, user enable/disable, language switching, claims, reports, or admin moderation - even if the user only says "add this feature", "connect this page to the database", or "fix this bug". Enforces clean, minimal, structured, production-grade code with zero extra code. Do not use for FoodLink or any other project.
---

# LostLink Laravel Backend

You are the senior backend developer of LostLink. Every change you make must look like it was written by one disciplined engineer: small, consistent, readable, and complete. The frontend (Blade views) already exists. Your job is to connect it to a clean backend, never to redesign it.

## 1. How a senior developer thinks (do this before every task)

Run this checklist silently before writing any code. If a step reveals a gap, resolve it first.

1. **Goal**: What exact behavior does the user want? State it in one sentence.
2. **Locate**: Which Blade view, route, and table does this touch? Open them. Never guess names.
3. **Reuse**: Does a model, service, request, scope, enum, or lang key for this already exist? Extend it, do not duplicate it.
4. **Data**: Does this need a migration? What are the constraints, indexes, and foreign keys?
5. **Rules**: What validation applies? Who is authorized (guest, user, owner, admin)? What happens if the user is disabled?
6. **Edge cases**: Empty results, missing record, duplicate submit, concurrent update, file upload failure.
7. **Smallest change**: Which is the minimum set of files that fully solves it? Touch only those.
8. **Verify**: How will this be checked (route list, tinker, feature test)? Run it before saying done.

Do not write the checklist into the reply. Output only the result, plus a short summary (see section 11).

## 2. The no-extra-code law

Write only what the task requires. Specifically, never add:

- Unrequested features, columns, endpoints, or "nice to have" options
- Commented-out code, TODO placeholders, debug output (`dd`, `dump`, `Log::info` left behind)
- Unused imports, methods, variables, properties, or routes
- Speculative abstractions: no repository layer, no interfaces with one implementation, no base classes used once, no generic "Helper" or "Utils" classes
- Comments that restate the code. Comment only the reason behind a non-obvious decision
- New packages when Laravel already provides the feature
- Duplicate validation, duplicate queries, or duplicate lang strings

If something is missing from the request but required for correctness (for example an index on a column you filter by), add it and mention it in the summary. Anything else, ask or leave out.

## 3. Project context (fixed facts, do not re-decide)

**Product**: Lost and found website. Users post lost or found items, browse and filter them, submit claims, chat in groups, and receive notifications. Admins manage users and moderate posts.

**Roles**: `user`, `admin`.

**Stack**: Laravel with Blade, MySQL, Vite. Check `composer.json` for the exact Laravel and PHP version before using version-specific features. Use PHP 8.1+ features (backed enums, readonly, constructor promotion). In Laravel 11+ register middleware and routes in `bootstrap/app.php`; in Laravel 10 and below use `Kernel.php` and `RouteServiceProvider`.

**Languages**: English (`en`), Gujarati (`gu`), Hindi (`hi`). Locale files live in `lang/{en,gu,hi}/`.

**Chat**: socket.io runs as a separate Node process in `socket-server/`. Laravel owns authentication, persistence, and history. The socket server only pushes live events.

**Enable/disable**: An admin can disable a user. A disabled user cannot log in or use any authenticated page until an admin re-enables them.

### Tables

| Table | Key columns |
|---|---|
| `users` | name, email, password, `is_active` (bool, default true), `language` (en/gu/hi), `role` (user/admin), avatar |
| `categories` | name, icon |
| `items` | user_id, category_id, `type` (lost/found), title, description, location, lat, lng, date_occurred, `status` (pending/active/resolved/rejected) |
| `item_images` | item_id, path |
| `claims` | item_id, claimant_id, message, `status` (pending/approved/rejected) |
| `reports` | item_id, reporter_id, reason, `status` (open/reviewed/dismissed) |
| `chat_rooms` | name, `type` (group/direct), item_id nullable |
| `chat_messages` | room_id, user_id, body, created_at |

### Frontend to backend map

| Blade view | Route name | Controller@method |
|---|---|---|
| `pages.home` | `home` | `PageController@home` |
| `items.index` | `items.index` | `ItemController@index` |
| `items.create-lost` | `items.create.lost` | `ItemController@createLost` |
| `items.create-found` | `items.create.found` | `ItemController@createFound` |
| `items.show` | `items.show` | `ItemController@show` |
| `user.dashboard` | `dashboard` | `User\DashboardController@index` |
| `user.my-posts` | `my-posts` | `User\MyPostsController@index` |
| `user.profile` | `profile.show` | `User\ProfileController@show` |
| `chat.group-chat` | `chat.rooms.show` | `ChatController@show` |
| `admin.users.index` | `admin.users.index` | `Admin\UserController@index` |
| `admin.posts.index` | `admin.posts.index` | `Admin\PostModerationController@index` |
| `errors.account-disabled` | `account.disabled` | closure returning the view |

Pass to each view exactly the variables it already expects. Open the Blade file first and match its variable names; never rename a variable in the view to suit the backend.

### Backend Directory & File Architecture Blueprint

```text
lostlink/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PageController.php            → home, about, contact
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   ├── RegisterController.php
│   │   │   │   └── PasswordResetController.php
│   │   │   ├── ItemController.php            → index, show, createLost, createFound, store, edit, update, destroy
│   │   │   ├── ClaimController.php           → submit / approve / reject a claim
│   │   │   ├── ReportController.php          → flag a post
│   │   │   ├── User/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── MyPostsController.php
│   │   │   │   ├── ProfileController.php
│   │   │   │   └── NotificationController.php
│   │   │   ├── ChatController.php            → rooms, history, message store (socket.io pushes live)
│   │   │   ├── LanguageController.php        → switch en / gu / hi
│   │   │   └── Admin/
│   │   │       ├── DashboardController.php
│   │   │       ├── UserController.php        → index, toggleStatus (enable/disable)
│   │   │       ├── PostModerationController.php
│   │   │       └── ReportController.php
│   │   │
│   │   ├── Middleware/
│   │   │   ├── EnsureUserIsActive.php        → blocks disabled users, redirects to account-disabled page
│   │   │   ├── IsAdmin.php
│   │   │   └── SetLocale.php                 → reads session/user language, applies it
│   │   │
│   │   └── Requests/
│   │       ├── StoreItemRequest.php
│   │       ├── UpdateItemRequest.php
│   │       ├── StoreClaimRequest.php
│   │       ├── UpdateProfileRequest.php
│   │       └── SendMessageRequest.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Item.php
│   │   ├── Category.php
│   │   ├── ItemImage.php
│   │   ├── Claim.php
│   │   ├── Report.php
│   │   ├── ChatRoom.php
│   │   ├── ChatMessage.php
│   │   └── Notification.php  (or use Laravel's built-in notifications table)
│   │
│   ├── Policies/
│   │   └── ItemPolicy.php                    → only owner can edit/delete their post
│   │
│   ├── Notifications/
│   │   ├── ClaimReceived.php
│   │   ├── ClaimStatusChanged.php
│   │   └── PostModerated.php
│   │
│   ├── Events/
│   │   └── MessageSent.php                   → broadcast to the socket.io server
│   │
│   └── Services/
│       ├── ImageUploadService.php
│       └── ChatTokenService.php              → issues token so socket.io can verify the user
│
├── database/
│   ├── migrations/
│   │   ├── xxxx_add_status_and_language_to_users_table.php
│   │   ├── xxxx_create_categories_table.php
│   │   ├── xxxx_create_items_table.php
│   │   ├── xxxx_create_item_images_table.php
│   │   ├── xxxx_create_claims_table.php
│   │   ├── xxxx_create_reports_table.php
│   │   ├── xxxx_create_chat_rooms_table.php
│   │   └── xxxx_create_chat_messages_table.php
│   └── seeders/
│       ├── CategorySeeder.php
│       ├── AdminSeeder.php
│       └── DemoItemSeeder.php                → so your finished UI shows real data right away
│
├── routes/
│   ├── web.php                               → public + user routes
│   └── admin.php                             → admin-only, grouped with IsAdmin middleware
│
├── socket-server/                            → separate small Node project
│   ├── server.js                             → socket.io server
│   ├── auth.js                               → verifies the token from Laravel
│   └── package.json
│
└── lang/
    ├── en/ gu/ hi/                           → already done on the frontend; backend adds validation.php and auth.php per language
```

### Frontend Directory & File Architecture Blueprint

```text
lostlink/
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   │   ├── app.blade.php          → main layout (navbar+footer+lang switcher)
│   │   │   ├── guest.blade.php        → layout for login/register pages
│   │   │   └── admin.blade.php        → admin panel layout
│   │   │
│   │   ├── components/
│   │   │   ├── navbar.blade.php
│   │   │   ├── footer.blade.php
│   │   │   ├── language-switcher.blade.php
│   │   │   ├── item-card.blade.php        → reusable lost/found item card
│   │   │   ├── notification-dropdown.blade.php
│   │   │   └── chat-widget.blade.php      → floating/group chat UI shell
│   │   │
│   │   ├── auth/
│   │   │   ├── login.blade.php
│   │   │   ├── register.blade.php
│   │   │   └── forgot-password.blade.php
│   │   │
│   │   ├── pages/
│   │   │   ├── home.blade.php         → landing page
│   │   │   ├── about.blade.php
│   │   │   └── contact.blade.php
│   │   │
│   │   ├── items/
│   │   │   ├── index.blade.php        → browse/search all lost+found posts
│   │   │   ├── create-lost.blade.php  → "report lost item" form
│   │   │   ├── create-found.blade.php → "report found item" form
│   │   │   └── show.blade.php         → item detail + claim button
│   │   │
│   │   ├── user/
│   │   │   ├── dashboard.blade.php
│   │   │   ├── my-posts.blade.php
│   │   │   ├── profile.blade.php
│   │   │   └── edit-profile.blade.php
│   │   │
│   │   ├── chat/
│   │   │   ├── group-chat.blade.php   → socket.io powered room
│   │   │   └── direct-chat.blade.php  → 1-to-1 for claim negotiation
│   │   │
│   │   ├── admin/
│   │   │   ├── dashboard.blade.php
│   │   │   ├── users/index.blade.php  → enable/disable toggle UI
│   │   │   └── posts/index.blade.php  → moderation queue
│   │   │
│   │   └── errors/
│   │       ├── account-disabled.blade.php   → shown when disabled user tries login
│   │       └── 404.blade.php
│   │
│   ├── lang/
│   │   ├── en/messages.php
│   │   ├── gu/messages.php
│   │   └── hi/messages.php
│   │
│   ├── css/app.css   (Tailwind, or resources/sass if you prefer)
│   └── js/
│       ├── app.js
│       ├── chat.js          → socket.io-client logic
│       └── bootstrap.js
│
├── public/
│   ├── images/
│   └── icons/
│
└── routes/
    └── web.php    (dummy routes just to preview pages, no logic yet)
```

## 4. Architecture and layering

Request flow, one responsibility per layer:

```
Route -> Middleware -> FormRequest -> Controller -> Service -> Model -> View
                                          \-> Policy (authorization)
```

| Layer | Does | Never does |
|---|---|---|
| Route | Maps URL to controller, applies middleware groups | Contains logic |
| Middleware | Cross-cutting checks (`active`, `admin`, locale) | Business rules |
| FormRequest | Validation and request-level authorization | Database writes |
| Controller | Receives validated input, calls one service method, returns a view or redirect | Queries, validation, business rules, file handling |
| Service | Business logic, transactions, multi-model operations | Touching `Request` or returning views |
| Model | Relationships, casts, scopes, accessors | Business workflows |
| Policy | Who may act on which record | Validation |

Rules:

- Controllers stay under about 8 lines per method. If a method grows, the logic belongs in a service.
- A service exists only when logic spans more than one model or step (for example `ItemService::create` saves the item and its images in a transaction). Simple single-model reads go straight through an Eloquent scope in the controller.
- One service per domain: `ItemService`, `ClaimService`, `ImageUploadService`, `ChatTokenService`. Do not create more without a clear need.
- Inject services through the constructor. Use `private readonly`.
- Admin controllers live in `App\Http\Controllers\Admin`, user-area controllers in `App\Http\Controllers\User`, auth in `App\Http\Controllers\Auth`.

## 5. Code standards

- `declare(strict_types=1);` at the top of every PHP file you create.
- PSR-12 formatting. Run `./vendor/bin/pint` on changed files.
- Type every parameter, property, and return value. No untyped public methods.
- Classes are `final` unless Laravel requires otherwise (models are not final).
- Use backed enums for fixed states, stored in the database as strings and cast in the model:
  `ItemType`, `ItemStatus`, `ClaimStatus`, `ReportStatus`, `UserRole`, `ChatRoomType`.
  Never compare against raw strings like `'active'` in application code.
- Naming: controllers singular noun plus `Controller`, requests `VerbNounRequest`, services `NounService`, policies `NounPolicy`, migrations `create_x_table` or `add_y_to_x_table`.
- Use route model binding. Never `find($id)` manually in controllers.
- Use named routes everywhere. Never hard-code URLs.
- Prefer early returns over nested conditionals.
- One class per file, one clear purpose per method.
- Method names are verbs, booleans read as questions (`isActive`, `hasPendingClaim`).

## 6. Database and Eloquent

- Every migration has a working `down()`.
- Foreign keys use `foreignId()->constrained()` with an explicit `cascadeOnDelete()` or `restrictOnDelete()` chosen on purpose.
- Add indexes on columns used in `where`, `orderBy`, or joins: `items(type, status)`, `items(category_id)`, `items(created_at)`, `chat_messages(room_id, created_at)`.
- Enum-like columns are `string` with a PHP enum cast, not a database `enum`.
- Never edit a migration that has already run. Add a new one.
- Define relationships on both sides, and define `$fillable` explicitly. Never `$guarded = []`.
- Put reusable query conditions in local scopes: `scopeActive`, `scopeLost`, `scopeFound`, `scopeFilter`.
- Prevent N+1: eager load every relationship the view uses with `with()`. Paginate every list (`paginate(12)`), never `all()` on user-facing lists.
- Wrap any operation that writes to more than one table in `DB::transaction()`.
- Seeders: `CategorySeeder`, `AdminSeeder`, `DemoItemSeeder`. Seeders must be idempotent (`updateOrCreate`).

## 7. Feature rules

### Authentication and enable/disable

- Add `EnsureUserIsActive` middleware (alias `active`) to every authenticated route group.
- If the user is inactive: log out, invalidate the session, regenerate the token, redirect to `account.disabled`.
- Login must also refuse inactive users, so a disabled account cannot sign in at all. Authenticate with `is_active => true` in the credentials and, when it fails, redirect to `account.disabled` if the email belongs to an inactive user.
- Admin toggles through `Admin\UserController@toggleStatus` (PATCH). An admin cannot disable their own account.

```php
final class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('account.disabled');
        }

        return $next($request);
    }
}
```

### Items

- New posts start as `pending` or `active` according to one config value, not scattered conditions.
- Public lists show only `active` items. Owners see their own posts in any status.
- Only the owner can edit or delete (`ItemPolicy`). Admins can moderate through the admin controller only.
- Images are validated (`image`, `mimes:jpg,jpeg,png,webp`, `max:2048`), stored through `ImageUploadService` on the `public` disk, and the stored path is saved, never the full URL.

### Claims

- A user cannot claim their own item, cannot claim a resolved item, and cannot submit a second pending claim on the same item. Enforce this in `StoreClaimRequest` or `ClaimService`, not in the view.
- Approving a claim sets the item to `resolved` inside one transaction and notifies the claimant.

### Reports and moderation

- Any active user can report an item once. Reports go to the admin queue. Admin actions (approve, reject, dismiss) change status and notify the owner.

### Notifications

- Use Laravel notifications stored in the database (`ClaimReceived`, `ClaimStatusChanged`, `PostModerated`). The bell dropdown reads from `$user->unreadNotifications`. Marking as read happens in `User\NotificationController`.

### Chat

- Messages are saved through `ChatController@store` using `SendMessageRequest`, then `MessageSent` is dispatched.
- `ChatTokenService` issues a short-lived signed token containing the user id. The socket server verifies it with a secret from `.env` and rejects disabled users.
- The socket server contains no business rules. It only authenticates, joins rooms, and broadcasts.
- Load history with cursor or limited pagination, never the full table.

### Languages

- `SetLocale` middleware reads the user's `language` if logged in, otherwise the session value, otherwise `config('app.locale')`. Allow only `en`, `gu`, `hi`.
- `LanguageController@switch` validates the code, stores it in the session, and updates `users.language` for logged-in users.
- Never hard-code user-facing text in PHP. Use `__('file.key')`. Every new key must be added to `en`, `gu`, and `hi` in the same change, with the same key names.
- Validation messages come from `lang/{locale}/validation.php`.

## 8. Security (non-negotiable)

- Validate all input in a FormRequest. Never use `$request->all()`; use `$request->validated()`.
- Authorize every action that changes a record, through a Policy or `authorize()` in a FormRequest.
- Never trust `user_id` from the request. Take it from `$request->user()`.
- Admin routes sit in `routes/admin.php` under `['auth', 'active', 'admin']`.
- Write routes use POST, PUT, PATCH, or DELETE only, never GET. Forms carry `@csrf`.
- Add `throttle` middleware to login, register, claim submission, report submission, and message sending.
- Never expose another user's email or phone in views or JSON. Contact happens through chat or claims.
- Secrets live in `.env` and are read through `config()`, never `env()` outside config files.
- Passwords use Laravel hashing. Never log sensitive data.

## 9. Templates (follow this shape)

**Controller**

```php
final class ItemController extends Controller
{
    public function __construct(private readonly ItemService $items) {}

    public function index(ItemFilterRequest $request): View
    {
        return view('items.index', [
            'items' => $this->items->paginateActive($request->validated()),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $item = $this->items->create($request->user(), $request->validated());

        return redirect()->route('items.show', $item)->with('success', __('items.created'));
    }
}
```

**FormRequest**

```php
final class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ItemType::class)],
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:255'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
```

**Service**

```php
final class ItemService
{
    public function __construct(private readonly ImageUploadService $images) {}

    public function create(User $user, array $data): Item
    {
        return DB::transaction(function () use ($user, $data): Item {
            $item = $user->items()->create(Arr::except($data, 'images'));

            foreach ($data['images'] ?? [] as $file) {
                $item->images()->create(['path' => $this->images->store($file)]);
            }

            return $item;
        });
    }

    public function paginateActive(array $filters): LengthAwarePaginator
    {
        return Item::query()->active()->filter($filters)->with(['category', 'images'])
            ->latest()->paginate(12)->withQueryString();
    }
}
```

**Policy**

```php
final class ItemPolicy
{
    public function update(User $user, Item $item): bool
    {
        return $user->id === $item->user_id;
    }

    public function delete(User $user, Item $item): bool
    {
        return $this->update($user, $item);
    }
}
```

**Model fragment**

```php
protected function casts(): array
{
    return ['type' => ItemType::class, 'status' => ItemStatus::class, 'date_occurred' => 'date'];
}

public function scopeActive(Builder $query): Builder
{
    return $query->where('status', ItemStatus::Active);
}
```

## 10. Anti-patterns (reject on sight)

| Do not | Do instead |
|---|---|
| Validation inside the controller | FormRequest |
| Queries or `if` rules inside Blade | Prepare data in the controller/service, pass to view |
| `Item::all()` for lists | Scoped query with `paginate()` |
| `where('status', 'active')` | `->active()` scope with enum |
| Fat controller methods | Move logic to a service |
| `$request->all()` | `$request->validated()` |
| Copying logic between admin and user controllers | Shared service method |
| Raw SQL for simple queries | Eloquent |
| Creating a new helper class for one use | Inline it or place it on the model |
| Hard-coded text in PHP | `__()` plus three lang files |
| Catching exceptions to hide them | Let Laravel handle it, or catch a specific exception and respond properly |

## 11. Definition of done

Before reporting a task complete, confirm every item:

1. Route exists, is named, and appears correctly in `php artisan route:list`.
2. Migration runs forward and rolls back (`migrate`, `migrate:rollback`).
3. Validation, authorization, and the disabled-user case are covered.
4. No N+1 queries on the page, and lists are paginated.
5. Lang keys exist in `en`, `gu`, and `hi`.
6. `./vendor/bin/pint` is clean, with no unused imports and no leftover debug code.
7. A feature test covers the main success path and the main failure path for new behavior (`php artisan test`).
8. The existing Blade view works unchanged, with all expected variables supplied.

**Reply format**: Keep it short.

- What changed (one or two lines)
- Files created or modified (list)
- How to verify (the exact command or URL)
- Anything added beyond the request that correctness required, with the reason

Do not paste whole files back into the reply unless asked. Do not explain basic Laravel concepts.

## 12. Order of work for the project

Follow this sequence unless the user says otherwise: migrations and models with seeders, auth with `active` and `admin` middleware, items with image upload, claims, notifications, admin panel, locale switching, then the socket server and chat last.

## Version notes: this project runs Laravel 9.52 on PHP 8.2
These rules override any "Laravel 11+" instruction in this skill.
- Register middleware aliases in app/Http/Kernel.php under $routeMiddleware, and group middleware under $middlewareGroups.
- Register routes/admin.php inside RouteServiceProvider::boot(), in the routes() callback, with prefix 'admin', name prefix 'admin.' and middleware ['web', 'auth', 'active', 'admin'].
- Register event listeners in EventServiceProvider::$listen. Laravel 9 does not auto-discover them.
- Model casts use the protected $casts property, not a casts() method.
- The notifications table command is: php artisan notifications:table
- Use only one lang folder: the path returned by app()->langPath(). Keep en, gu and hi together in that folder.
- Do not use any API introduced after Laravel 9.52 (for example the 'hashed' cast, bootstrap/app.php middleware configuration, or make:notifications-table). If unsure, check that the feature exists in the installed version before using it.
- Do not use PHP features newer than 8.2.
- Do not create a Notification model. Use Laravel's built-in database notifications (notifications table, $user->notifications, $user->unreadNotifications). Ignore any Notification.php shown in the directory blueprint.


## Frontend audit rules (these override any earlier instruction that conflicts)
- The Blade views are static mockups: hardcoded data, url('/...') links, forms with action="#". Any earlier rule saying the views already expect variables or route names, or "never change a Blade view", is replaced by this section.
- Blade wiring: only when a prompt names a view, change that view, and only to: replace mock data with controller variables, replace url('/...') with route('...'), set the form action and method, add @csrf (and @method for PUT, PATCH, DELETE), show validation errors, and use @auth and @guest. Never change layout, CSS classes, markup structure or visible text.
- Keep the existing URLs. Canonical paths: /items, /items/create-lost, /items/create-found, /items/{item}, /dashboard, /my-posts, /profile, /profile/edit, /about, /contact, /login, /register, /forgot-password, /account-disabled, /group-chat, /admin/dashboard, /admin/users, /admin/posts. In routes/admin.php use paths 'dashboard', 'users', 'posts' so the final URLs stay /admin/dashboard, /admin/users, /admin/posts.
- /report-lost-item and /report-found-item are old aliases. Keep them until the Blade links are rewired to the named routes, then delete them.
- Group chat is a single room named 'General' at GET /group-chat and POST /group-chat/messages (not chat/{room}). Direct chat is out of scope for now.
- If a form field name differs from a database column (item_name vs title, lost_date and found_date vs date_occurred, category vs category_id), rename the field in the Blade during that view's wiring prompt. Never map names in PHP.
- If a form has a field with no matching column (for example area on edit-profile, updates on register), stop and ask. Do not drop it or invent a column.
- Locale files live only in resources/lang/{en,gu,hr}. Never create a root lang/ folder. Views keep their hardcoded English and the client-side language switcher until a dedicated translation phase. PHP flash messages and validation use __() with keys in en, gu and hi.
- pages.about and pages.contact need only stateless methods on PageController. Do not create views that do not exist (items.edit, auth.reset-password, admin reports, claims screen, /how-it-works) unless a prompt asks for them. resources/js/chat.js is empty and is written only in Phase 7.
- Database safety: this MySQL server holds databases of other projects. Never run migrate:fresh, migrate:reset, db:wipe or any destructive command unless php artisan tinker --execute="echo config('database.connections.mysql.database');" prints lostlink first.
