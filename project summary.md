FoodFlow --- Food Delivery & Restaurant Management Platform
> **Project type:** Production-style portfolio project\
> **Backend:** Laravel 12, PHP 8.3+\
> **Database:** MySQL 8\
> **Cache & queues:** Redis\
> **Authentication:** Laravel Sanctum\
> **Payments:** Razorpay test mode + Cash on Delivery (COD)\
> **File storage:** S3-compatible storage (local during development)\
> **Real-time updates:** Laravel Reverb / broadcasting (introduced in a
> later phase)\
> **API documentation:** OpenAPI / Swagger\
> **Testing:** Pest or PHPUnit\
> **Frontend approach:** Build and test the Laravel REST API first. A
> React customer app and dashboards can be added after the backend MVP
> is stable.
---
1. Product vision
Build a multi-restaurant food ordering platform where customers can
discover restaurants, browse menus, place and pay for orders, and track
delivery. Restaurants manage menus and incoming orders. Delivery
partners receive delivery assignments and update delivery progress.
Platform administrators manage restaurants, users, disputes, refunds,
and platform-wide settings.
The goal is not to copy every feature of a large commercial delivery
app. The goal is to demonstrate strong backend engineering: domain
modelling, reliable order processing, payment verification,
authorization, concurrency handling, background jobs, API design,
testing, and operational visibility.
Main user roles
Customer --- browses restaurants, manages addresses, creates a
cart, places orders, pays, tracks orders, and submits reviews.
Restaurant Owner --- manages their restaurant profile, branches,
operating hours, menu, availability, and staff.
Restaurant Manager/Staff --- accepts or rejects orders and
updates preparation status, subject to assigned permissions.
Delivery Partner --- manages availability, sees assigned
deliveries, and updates pickup and delivery status.
Platform Admin --- approves restaurants, manages users, monitors
orders/payments, handles refunds and complaints, and configures
platform settings.
A user may eventually have more than one role, but role assignment and
authorization must be explicit. Do not rely on frontend role checks for
security.
---
2. Scope and delivery strategy
Develop this project in small, reviewable tasks. Do not ask Cursor to
build the entire platform in one prompt. Finish each task, run its
tests, inspect the changes, and commit before starting the next task.
MVP --- required
Authentication and role-aware access
Restaurant onboarding and admin approval
Restaurant branches and operating hours
Menu categories, items, prices, images, and availability
Customer addresses
Restaurant discovery and menu browsing
Cart validation and order placement
Order status lifecycle
Online payment through Razorpay test mode and COD
Payment signature verification and webhook handling
Restaurant order acceptance/rejection
Delivery partner assignment and delivery status
Customer order history and tracking timeline
Notifications for important order events
Admin APIs for operational management
Automated tests and API documentation
Later enhancements --- only after MVP
React customer application and role-based dashboards
Live map tracking and distance-based delivery estimates
Coupons, promotions, and loyalty points
Scheduled orders
Multi-branch restaurant analytics
Ratings, reviews, and complaint workflows
Refund automation
Restaurant settlements and commission reports
Search engine integration
Advanced fraud/risk checks
Docker deployment and CI/CD
Scope rule: Do not start later enhancements while core order
placement, payment handling, and order-state tests are incomplete.
---
3. Architecture decisions
3.1 Application architecture
Start with a modular Laravel monolith, not microservices. Keep
business domains separated in a clear folder structure while deploying
one Laravel application and one primary database.
Suggested high-level structure:
``` text
app/
  Domain/
    Identity/
    Restaurants/
    Menu/
    Customers/
    Cart/
    Orders/
    Payments/
    Delivery/
    Notifications/
    Reviews/
    Administration/
  Http/
    Controllers/Api/V1/
    Middleware/
    Requests/
    Resources/
  Jobs/
  Events/
  Listeners/
  Policies/
  Providers/
  Support/
database/
  factories/
  migrations/
  seeders/
routes/
  api.php
tests/
  Feature/
  Unit/
```
This is a guide, not a reason to create empty folders for every domain
immediately. Add structure when a module is implemented. Keep
controllers thin; put business operations in focused actions/services or
domain classes. Use Laravel's built-in features where they are
appropriate.
3.2 API-first approach
Prefix APIs with `/api/v1`.
Use Form Requests for validation.
Use API Resources to shape responses.
Use Policies/Gates for authorization.
Return consistent JSON errors and appropriate HTTP status codes.
Paginate list endpoints.
Never expose internal exception traces or secrets.
Document endpoints as they are completed.
3.3 Data ownership
A restaurant owns its restaurant profile, branches, menu categories,
menu items, operating hours, and restaurant-side staff membership. A
customer owns their addresses and customer-specific data. Orders belong
to a customer and a restaurant branch. Delivery assignments connect an
order with a delivery partner.
Do not add a generic `tenant_id` to every table without considering
ownership. Use explicit foreign keys such as `restaurant_id`,
`branch_id`, `customer_id`, and `delivery_partner_id`.
3.4 Money and time
Store money as integer minor units (for INR, paise) or use a
carefully chosen fixed-precision decimal strategy consistently. Do
not use floating-point values for money.
Store currency explicitly, defaulting to INR.
Store timestamps in UTC; convert for display using the configured
timezone.
Make tax, delivery fee, platform fee, and commission configurable
rather than scattering constants through code.
Save an order price breakdown at checkout so later menu-price
changes do not alter historical orders.
---
4. Core domain model
The following is an initial design. Refine it while implementing
migrations; do not create every table in the first task.
Identity and access
`users`: name, email, phone (nullable/unique according to product
rules), password, status, timestamps.
`roles` / role assignments, or a well-defined role strategy. If
using a package, understand its tables and policies before adopting
it.
`restaurant_staff`: restaurant/branch, user, role, status,
invited/accepted timestamps.
A user can be a customer and may also have restaurant or delivery
access if the product rules permit it. Authorization must check the
relevant resource relationship.
Restaurants and branches
`restaurants`: owner, name, slug, description, contact details,
approval status, cuisine/metadata, timestamps.
`restaurant_branches`: restaurant, name, address, coordinates
(nullable), contact details, active status.
`restaurant_hours`: branch, weekday, opening time, closing time,
closed flag.
`restaurant_status_events` (optional): audit history for approval
and suspension changes.
Menu
`menu_categories`: restaurant or branch scope, name, sort order,
active flag.
`menu_items`: category, name, description, price, image path,
veg/non-veg marker if used, active flag, preparation estimate.
`menu_item_availability`: item/branch availability, optional
stock/availability rules.
Consider item variants and add-ons in a later schema iteration if
the MVP needs them. Do not overcomplicate the first menu version.
Customer
`customer_addresses`: user, label, recipient/contact, address lines,
city, state, postal code, coordinates, delivery instructions,
default flag.
`customer_favourites` (later): customer and restaurant.
Cart
A cart may be stored in database tables (`carts`, `cart_items`) or
managed as a short-lived server-side resource. Choose one approach and
document it. The server must revalidate all cart data at checkout. Never
trust item prices, fees, discounts, or totals sent by the client.
Orders
`orders`: public order number, customer, restaurant, branch,
delivery address snapshot, status, payment status, currency,
subtotal, discount, tax, delivery fee, platform fee, grand total,
placed/accepted/prepared/picked-up/delivered/cancelled timestamps,
cancellation reason.
`order_items`: order, menu item reference (nullable if item is later
removed), item name snapshot, unit price snapshot, quantity, line
total, selected options snapshot.
`order_status_histories`: order, previous status, new status, actor,
note, timestamp.
`order_adjustments` (optional): discounts, fees, refunds, and manual
adjustments with reason and actor.
Payments
`payments`: order, provider, provider order/reference ID, provider
payment ID, amount, currency, status, paid timestamp, failure
details (safe subset).
`payment_webhook_events`: provider, provider event ID, event type,
payload, received/processed timestamps, processing status. Add a
unique constraint on provider + provider event ID.
`refunds`: payment, provider refund ID, amount, status, reason,
requested/processed timestamps.
Delivery
`delivery_partners`: user, availability status, verification status,
optional vehicle details.
`delivery_assignments`: order, delivery partner, status,
assigned/accepted/picked-up/delivered timestamps, assignment method,
notes.
`delivery_status_histories` (optional): assignment status
transitions and actor.
Platform operations
`notifications` (Laravel standard table if using database
notifications).
`admin_audit_logs`: admin actor, action, subject type/id, safe
metadata, timestamp.
`complaints` / `support_tickets` (later).
`restaurant_settlements` (later, when settlement calculations are
implemented).
Important constraints and indexes
Add appropriate foreign keys, unique constraints, and indexes as each
table is introduced. Examples:
Unique restaurant slug.
Unique public order number.
Unique provider + provider event ID.
Index orders by customer + created time, restaurant/branch +
status + created time, and delivery partner + status.
Index menu items by category and active status.
Ensure an order item belongs to the order being modified.
Use database transactions for checkout and state changes that must
be atomic.
Consider row locking or conditional updates where two requests could
compete for the same resource.
---
5. Order lifecycle and business rules
5.1 Suggested order lifecycle
``` text
PENDING_PAYMENT (online payment flow)
       |
       v
PLACED
       |
       v
ACCEPTED -----> REJECTED
       |
       v
PREPARING
       |
       v
READY_FOR_PICKUP
       |
       v
PICKED_UP
       |
       v
DELIVERED
```
Additional terminal/exception states may include `CANCELLED`,
`PAYMENT_FAILED`, and `REFUND_PENDING` / `REFUNDED`. Keep order status
and payment status separate: an order can be cancelled while its payment
is awaiting a refund.
For COD, the order may be placed without an online payment confirmation.
Define how COD collection is recorded when delivered.
5.2 State-transition rules
Only an authorized restaurant user can accept or reject an order for
their restaurant.
Only accepted orders can move to preparing.
Only preparing orders can move to ready for pickup.
Only an authorized delivery partner can confirm pickup and delivery
for their assignment.
A customer can cancel only within the configured cancellation rules.
Admin overrides must be permission-checked and audited.
Every successful transition writes an order status history record.
Reject invalid transitions with a clear client error.
Do not let clients submit an arbitrary `status` field to update an
order.
Implement transitions through a single application service/action, not
duplicated controller conditionals.
5.3 Checkout rules
At checkout, the server must:
Authenticate the customer.
Load the cart from trusted server-side data.
Confirm the selected branch is active and accepting orders.
Confirm each menu item belongs to that restaurant/branch and is
currently available.
Recalculate prices, quantities, tax, delivery fee, platform fee, and
discount on the server.
Validate the delivery address and serviceability.
Create the order and order-item snapshots in a database transaction.
Create the payment record or COD collection record as appropriate.
Return a safe response with the order identifier and payment
initiation details.
Dispatch notifications/jobs only after the transaction commits.
Use an idempotency key for order creation so a repeated client request
does not create duplicate orders. Enforce this in the database as well
as application code.
---
6. Payment workflow
Razorpay online payment
Customer requests checkout.
Backend calculates the authoritative order total.
Backend creates a local order/payment record in a pending state.
Backend creates a Razorpay order using server-side credentials.
Backend stores the Razorpay order ID and returns only the details
needed by the client.
Client completes the payment flow.
Backend verifies the payment signature using the official
server-side verification process.
Backend also processes Razorpay webhooks as a reliable asynchronous
confirmation path.
Webhook signature is verified against the raw request body and
webhook secret.
The event ID is stored with a unique constraint; duplicate events
are acknowledged safely without applying the same effect twice.
Payment and order state are updated transactionally and
idempotently.
Notifications and downstream work are dispatched after commit.
Security rules:
Never trust a client-side "payment successful" message.
Never store secret keys in source control or expose them to the
frontend.
Never mark a payment paid merely because the browser redirects to a
success page.
Verify webhook signatures and retain enough safe event data for
debugging.
Do not log full card data, secrets, or sensitive payment
credentials.
Handle delayed, duplicated, out-of-order, and failed webhook events.
Use Razorpay test mode during development.
Cash on Delivery
COD availability is configurable by restaurant/branch and platform
rules.
Record payment method and expected amount.
Mark collection only through an authorized delivery workflow or
admin correction.
Record failed collection and cash reconciliation events if COD is
expanded.
---
7. API plan
This is a planning list, not a requirement to create every endpoint at
once. Use resource naming consistently and protect each route with
authentication, role checks, and resource policies.
Authentication
`POST /api/v1/register`
`POST /api/v1/login`
`POST /api/v1/logout`
`GET /api/v1/me`
Customer and addresses
`GET /api/v1/addresses`
`POST /api/v1/addresses`
`GET /api/v1/addresses/{address}`
`PUT /api/v1/addresses/{address}`
`DELETE /api/v1/addresses/{address}`
Restaurant discovery
`GET /api/v1/restaurants`
`GET /api/v1/restaurants/{restaurant}`
`GET /api/v1/restaurants/{restaurant}/branches`
`GET /api/v1/branches/{branch}/menu`
Restaurant management
`POST /api/v1/restaurant-applications`
`GET /api/v1/restaurant/dashboard`
`PUT /api/v1/restaurant/profile`
`POST /api/v1/restaurant/branches`
`PUT /api/v1/restaurant/branches/{branch}`
`POST /api/v1/restaurant/menu/categories`
`POST /api/v1/restaurant/menu/items`
`PUT /api/v1/restaurant/menu/items/{item}`
`PATCH /api/v1/restaurant/menu/items/{item}/availability`
Cart and checkout
`GET /api/v1/cart`
`POST /api/v1/cart/items`
`PATCH /api/v1/cart/items/{cartItem}`
`DELETE /api/v1/cart/items/{cartItem}`
`POST /api/v1/checkout`
Orders
`GET /api/v1/orders`
`GET /api/v1/orders/{order}`
`POST /api/v1/orders/{order}/cancel`
`GET /api/v1/restaurant/orders`
`POST /api/v1/restaurant/orders/{order}/accept`
`POST /api/v1/restaurant/orders/{order}/reject`
`POST /api/v1/restaurant/orders/{order}/start-preparation`
`POST /api/v1/restaurant/orders/{order}/ready`
Payments
`POST /api/v1/payments/razorpay/verify`
`GET /api/v1/orders/{order}/payment`
`POST /api/v1/webhooks/razorpay` (public route protected by webhook
signature verification, not user authentication)
Delivery
`GET /api/v1/delivery/assignments`
`POST /api/v1/delivery/availability`
`POST /api/v1/delivery/assignments/{assignment}/accept`
`POST /api/v1/delivery/assignments/{assignment}/pickup`
`POST /api/v1/delivery/assignments/{assignment}/deliver`
Administration
`GET /api/v1/admin/restaurants/pending`
`POST /api/v1/admin/restaurants/{restaurant}/approve`
`POST /api/v1/admin/restaurants/{restaurant}/reject`
`GET /api/v1/admin/orders`
`GET /api/v1/admin/payments`
`POST /api/v1/admin/orders/{order}/cancel`
Do not expose admin routes to ordinary users. Use dedicated
policies/permissions and audit sensitive actions.
---
8. Background jobs, events, and notifications
Use queues for work that should not make a customer wait for a slow
external service.
Potential jobs:
Send order confirmation.
Notify restaurant about a new order.
Notify customer when the restaurant accepts/rejects the order.
Notify delivery partner about an assignment.
Send pickup and delivery updates.
Process webhook follow-up work.
Generate invoices/receipts.
Send review reminders after delivery.
Potential events:
`OrderPlaced`
`OrderAccepted`
`OrderRejected`
`OrderReadyForPickup`
`DeliveryAssigned`
`OrderPickedUp`
`OrderDelivered`
`PaymentSucceeded`
`PaymentFailed`
`RefundProcessed`
Use listeners to connect events to notifications and other side effects.
Dispatch jobs after database commit. Jobs must be safe to retry; avoid
sending duplicate notifications or applying duplicate financial changes.
Start with database notifications or email/logging in development. Add
SMS/WhatsApp only if credentials and budget are available.
---
9. Real-time updates
Add real-time functionality after the standard REST workflow works
correctly.
Possible channels:
Customer subscribes to updates for their own order.
Restaurant staff subscribes to their restaurant's incoming orders.
Delivery partner subscribes to their own assignments.
Authorization is mandatory for private channels. A customer must not be
able to subscribe to another customer's order. A restaurant must not
receive another restaurant's order events.
Laravel Reverb can be used for broadcasting. Keep polling as a fallback
during early development.
---
10. Security and reliability checklist
Validate every input with Form Requests.
Use policies for customer, restaurant, branch, order, and delivery
ownership.
Scope every query to the authenticated user's permitted resources.
Never trust role IDs, prices, totals, payment status, or ownership
IDs from the browser.
Protect against mass assignment by using validated data and explicit
fields.
Rate-limit login, registration, checkout, and sensitive endpoints.
Store passwords using Laravel's hashing facilities.
Keep secrets in environment variables.
Validate uploads by size, extension, and MIME type; generate safe
storage names.
Use private storage for sensitive documents where appropriate.
Use transactions for checkout, payment updates, and critical state
transitions.
Add database uniqueness constraints for idempotency and webhook
deduplication.
Log meaningful identifiers and outcomes without logging secrets or
sensitive payment data.
Use HTTPS in deployed environments.
Configure CORS narrowly.
Keep dependencies updated.
Add tests for cross-user and cross-restaurant access denial.
---
11. Testing strategy
Use feature tests for API behaviour and unit tests for isolated business
rules.
Essential feature tests
Registration and login validation.
Unauthenticated requests are rejected.
Customer cannot view another customer's address or order.
Restaurant A cannot access Restaurant B's menu management or orders.
Restaurant cannot approve itself.
Inactive restaurant/branch cannot accept new orders.
Unavailable menu items cannot be checked out.
Checkout recalculates totals on the server.
Repeated checkout idempotency key does not create duplicate orders.
Order price snapshots remain unchanged if menu prices later change.
Invalid order-state transitions are rejected.
Payment signature failures do not mark an order paid.
Duplicate webhooks do not duplicate payment effects.
Delivery partner cannot update an assignment belonging to someone
else.
COD collection is recorded only by an authorized actor.
Admin actions are authorized and audited.
Test quality rules
Use factories and seeders for repeatable data.
Do not make real payment, SMS, email, or S3 calls in automated
tests.
Fake queues, notifications, events, and storage where appropriate.
Test both successful and denied access.
Run the complete test suite before major commits.
---
12. Development phases and task sequence
Complete phases in order. Each numbered task should be a separate Cursor
session/prompt or a clearly isolated implementation step. Cursor must
inspect existing code before changing it and must not silently move on
to future tasks.
Phase 0 --- Environment and project setup
Inspect PHP, Composer, MySQL, Git, and Node versions.
Confirm Laravel 12 compatibility.
Create the Laravel project.
Configure `.env` and connect to a local MySQL database.
Verify the application boots and database connection works.
Initialize Git and create the remote repository.
Add a useful `.gitignore` and confirm `.env` is not tracked.
Create `PROJECT_CONTEXT.md` (this document) in the repository.
Exit criteria: Laravel runs locally, database connection works, Git
remote is correct, and no secrets are committed.
Phase 1 --- Foundation
Inspect the default Laravel structure and dependencies.
Configure API routing and `/api/v1` conventions.
Configure consistent API response/error handling where useful.
Install and configure Sanctum for API authentication.
Implement registration, login, logout, and current-user endpoint.
Add request validation and API Resources.
Add initial factories and feature tests.
Document the authentication endpoints.
Exit criteria: Authentication endpoints pass tests and protected
routes reject unauthenticated requests.
Phase 2 --- Roles and authorization
Agree on the role model and permissions.
Implement role assignment safely.
Create policies for restaurant, branch, menu, order, and delivery
resources as they are introduced.
Add tests proving one role cannot access another role's protected
actions.
Seed development accounts for customer, restaurant owner, staff,
delivery partner, and admin.
Exit criteria: Authorization is enforced on the backend and
denied-access tests pass.
Phase 3 --- Restaurant onboarding and branches
Create restaurant migration/model/factory.
Implement restaurant application submission.
Implement admin approval/rejection.
Create branch migration/model and relationships.
Implement branch management.
Add operating hours and open/closed rules.
Add policies and cross-restaurant isolation tests.
Exit criteria: Owners manage only their restaurants; only admins can
approve restaurants.
Phase 4 --- Menu management
Create menu category migration/model.
Implement category CRUD and ordering.
Create menu item migration/model.
Implement menu item CRUD and validation.
Add image upload using local storage first.
Add availability controls.
Implement public restaurant/menu browsing.
Add tests for inactive and unavailable items.
Exit criteria: Public users can browse approved restaurants and
available menus; restaurant users can manage only their own menus.
Phase 5 --- Customer addresses and cart
Create customer address model and migration.
Implement address CRUD and ownership policies.
Decide and document database-backed or server-managed cart storage.
Implement add/update/remove cart items.
Validate restaurant consistency within a cart.
Recalculate item prices from the database whenever cart data is
returned or checked out.
Add cart tests.
Exit criteria: Customers can manage only their own addresses and
carts; client-submitted prices are ignored.
Phase 6 --- Checkout and order engine
Define order and payment status enums/constants.
Create orders and order items with price snapshots.
Create order status history.
Implement server-side checkout calculation.
Add database transaction and idempotency protection.
Implement order creation for COD.
Implement allowed order-state transitions in one application
service/action.
Implement customer order history and detail.
Implement restaurant accept/reject/preparation/ready actions.
Add comprehensive order workflow tests.
Exit criteria: A customer can place a valid COD order and restaurant
staff can process it through preparation. Invalid transitions and
cross-user access are blocked.
Phase 7 --- Online payments
Add Razorpay configuration using environment variables.
Create local payment records.
Implement server-side Razorpay order creation.
Implement payment signature verification.
Implement webhook endpoint and signature validation.
Add webhook event deduplication and idempotent processing.
Handle payment success, failure, delayed confirmation, and duplicate
events.
Add refund data model and basic admin workflow if in MVP scope.
Test payment flows using fakes/mocks and Razorpay test mode.
Exit criteria: No payment is marked successful based only on a
frontend response; webhook retries do not duplicate effects.
Phase 8 --- Delivery workflow
Create delivery partner profile and verification status.
Implement partner availability.
Implement admin/manual assignment first.
Add assignment acceptance and rejection rules.
Implement pickup and delivery transitions.
Record delivery status history.
Notify customer and restaurant of delivery changes.
Add assignment ownership and workflow tests.
Exit criteria: Only the assigned delivery partner or an authorized
admin can update the assignment.
Phase 9 --- Notifications and background processing
Configure a queue connection.
Add queued order notifications.
Add notification preferences or basic channel settings if needed.
Add retry and failure handling.
Make jobs idempotent where side effects can repeat.
Add queue worker instructions to project documentation.
Exit criteria: Core order requests do not wait for notification
delivery; failed jobs can be inspected and retried safely.
Phase 10 --- Real-time order updates
Configure Laravel broadcasting/Reverb.
Define private channels and authorization callbacks.
Broadcast selected order lifecycle events.
Test channel access boundaries.
Document a polling fallback.
Exit criteria: Only authorized customers, restaurant staff, and
delivery partners receive relevant updates.
Phase 11 --- Admin, reporting, and operational tools
Add admin restaurant listing and moderation filters.
Add order and payment search/filter endpoints.
Add basic operational dashboard aggregates.
Add audit logs for sensitive admin actions.
Add pagination and query-performance review.
Add indexes based on actual query patterns.
Exit criteria: Admin operations are permission-protected, auditable,
and usable for basic platform support.
Phase 12 --- Hardening and release
Complete OpenAPI/Swagger documentation.
Review validation, policies, rate limits, CORS, and upload security.
Review N+1 queries and database indexes.
Run the full automated test suite.
Add Docker configuration if useful for reproducible setup.
Configure production environment variables and queue workers.
Add CI workflow to run tests on pushes/pull requests.
Write README with architecture, setup, features, API docs, test
commands, and screenshots.
Prepare demo seed data and test accounts.
Deploy a demo environment if practical; never commit production
secrets.
Exit criteria: A new developer can clone the repository, follow the
README, run the application and tests, and understand the main
workflows.
Phase 13 --- Optional React frontend
Only after the API MVP is stable:
Create a React application.
Add authentication and API client.
Build customer restaurant discovery, menu, cart, checkout, and order
tracking screens.
Build restaurant order-management screens.
Build delivery partner assignment screens.
Build a separate admin dashboard.
Handle loading, empty, validation, and API error states.
Keep all authorization and price calculations on the backend.
---
13. How to work with Cursor
Use Cursor as an implementation assistant, not as the architect making
unchecked decisions.
For every task:
Give Cursor the exact task only.
Ask it to read this complete `PROJECT_CONTEXT.md`.
Ask it to inspect relevant existing files before editing.
Ask it to explain its proposed changes before making risky or broad
changes.
Ask it to implement only the current task.
Ask it to list every changed/created file and explain why it
changed.
Ask it to run relevant tests and report exact commands and results.
Review the diff yourself.
Share the result with your technical reviewer before proceeding.
Commit the completed task to Git.
Rules for Cursor
Do not implement future phases.
Do not rewrite unrelated files.
Do not add packages without explaining why they are needed.
Do not invent business rules; ask when a rule is unclear.
Do not put business logic in controllers.
Do not trust client-provided prices, totals, roles, ownership IDs,
or payment status.
Do not skip tests for authorization, checkout, payments, and order
transitions.
Do not claim tests passed unless they were actually run.
Prefer Laravel conventions and the smallest maintainable
implementation.
If a task reveals a design issue, stop and explain it before making
a large architectural change.
Reusable Cursor prompt
``` text
Read the complete PROJECT_CONTEXT.md before doing anything.

We are working on [PHASE NAME] — [TASK NUMBER AND TITLE].

Act as a senior Laravel engineer. First inspect the existing project and identify the files and conventions relevant to this task.

Implement ONLY this task. Do not implement future tasks or unrelated improvements.

Before editing:
1. Explain the intended approach briefly.
2. List the files you expect to create or modify.
3. Identify any assumptions or business rules that need confirmation.

Then implement the task using Laravel conventions:
- Keep controllers thin.
- Validate requests.
- Enforce authorization on the backend.
- Use database transactions when required.
- Add or update automated tests.
- Do not trust client-provided prices, totals, ownership, roles, or payment status.
- Do not add dependencies without explaining the reason.

After implementation:
1. List all files changed and explain each.
2. Run the relevant tests and show the exact commands and results.
3. Mention any remaining limitations or decisions.
4. Stop and wait for my review. Do not start the next task.
```
---
14. Git workflow
Use small, meaningful commits. Example:
``` bash
git status
git add .
git commit -m "Set up Laravel API foundation"
git push origin main
```
For larger features, use feature branches:
``` bash
git checkout -b feature/restaurant-onboarding
```
Before committing, inspect the diff:
``` bash
git diff
git status
```
Never commit `.env`, credentials, private keys, payment secrets, or real
customer data.
---
15. Definition of done for every task
A task is complete only when:
The requested behaviour works.
Validation and authorization are present where required.
Relevant tests exist and pass.
No unrelated files were changed.
No secrets or debug code were introduced.
The implementation is understandable enough for the developer to
explain in an interview.
The changes have been reviewed and committed.
---
16. Interview talking points this project should demonstrate
By the end, be able to explain with code examples:
Why a modular monolith was selected over microservices.
How restaurant-level data access is isolated.
How Laravel authentication differs from authorization.
How Policies prevent cross-restaurant access.
How checkout is protected against duplicate requests.
Why order item prices are snapshotted.
How database transactions protect order creation.
How payment signatures and webhooks are verified.
How duplicate webhook events are handled.
How order state transitions are controlled.
Why queues are used for notifications.
How private broadcasting channels are authorized.
How tests prove access is denied, not only that success works.
How indexes and query design affect performance.
Do not add a feature only to list it on your resume. Be prepared to
explain the implementation and trade-offs.
---
17. First task to start with
Do not begin coding the whole platform yet.
Start with Phase 0, Task 1: Environment inspection.
Give Cursor this prompt:
``` text
Read the complete PROJECT_CONTEXT.md.

We are starting PHASE 0 — TASK 1: Environment Inspection.

Do not make any changes or install anything yet.

Inspect my development environment and report:
1. PHP version and whether required Laravel extensions are enabled.
2. Composer version.
3. MySQL version and whether the local database server is available.
4. Git version and current repository status, if inside a repository.
5. Node.js and npm versions (for possible future frontend tooling).
6. Whether the environment is ready for Laravel 12.

Show the exact commands used and their results. Identify missing prerequisites and recommend the next smallest step. Then stop and wait for my confirmation.
```
Important: We will complete one task at a time. Share Cursor's
output for review before moving to project creation.