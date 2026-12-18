<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Service Desk mobile API

Signed-in web users can open `/service-desk/api-docs` for the interactive Swagger UI; the **Service Desk > API Documentation** menu link is shown only to admins. The UI uses locally hosted assets and the current application URL; it does not send the specification to an online validator. Use `authorization.token` from `POST /api/login` verbatim in **Authorize**, including its `bearer ` prefix. API calls in **Try it out** are real and can change application data.

Swagger UI 5.36.0 assets and their licenses are included in `public/plugins/swagger-ui`; no separate asset build is needed for this page.

The [OpenAPI 3 specification](service-desk-mobile.openapi.json) can also be imported into a compatible API client. Set the server to the application's base URL. Never use real credentials or tokens in untrusted hosted documentation tools.

Run the application migrations before using these endpoints. The category restructuring migration requires existing Service Desk requests, routing rules and categories to be cleared first; it does not delete data automatically. After migration, configure departments and staff, then categories, subcategories, and routing rules in that order. At least one active department with active staff is required before creating a category. Each request requires a matching route; otherwise it returns a validation error. Category audience settings for employees and parents are stored separately from the category master. Employee endpoints use the existing session header `Authorization: bearer <token>` and `Accept: application/json`. The server identifies the employee from the session; clients cannot choose another employee's requests.

Service Desk settings use wizard tabs for departments and staff, categories, subcategories, and routing rules. A routing rule can be saved for multiple subcategories at once. The selected branch, organization, and destination department apply to all of them; existing rules with the same subcategory, branch, and organization are updated. The routing table supports text search, branch and department filters, and pagination; choose **All-branch rules only** to show rules without a specific branch.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/service-desk/form-options` | Mobile form categories, active branches, default branch, and inbox access |
| GET | `/api/service-desk/categories` | Employee-available categories |
| POST | `/api/service-desk/requests` | Create an employee request |
| GET | `/api/service-desk/requests` | Paginated requests created by the authenticated employee |
| GET | `/api/service-desk/requests/{id}` | Request detail, restricted to the requester or authorized department staff |
| GET | `/api/service-desk/inbox` | Active requests for the employee's Service Desk departments or all departments for admins |
| GET | `/api/service-desk/departments` | Active destination departments for authorized staff |
| GET | `/api/service-desk/departments/{department}/members` | Active staff available for assignment |
| POST | `/api/service-desk/requests/{id}/transfer` | Transfer or assign a request for authorized staff |
| GET | `/api/service-desk/public/categories` | Parent-available categories |
| GET | `/api/service-desk/public/branches` | Active branches |
| POST | `/api/service-desk/public/requests` | Create a parent request without employee login |
| POST | `/api/service-desk/public/requests/lookup` | Look up parent requests using a portal username and their tracking tokens |
| GET | `/api/service-desk/public/requests/{tracking_token}` | Parent request detail |

Employee creation accepts `service_category_id`, `service_subcategory_id`, `subject`, `description`, `requested_priority` (`low`, `medium`, `high`, or `critical`), optional `branch_id`, optional `location_label`, and optional multiple files as `attachments[]` in multipart form data (PDF, JPG, JPEG, PNG, WEBP or GIF; maximum 5 MB per file). `branch_id` selects an active destination branch for routing; if omitted or null, the employee's employment branch is used. If the employee has no employment branch, the legacy API behavior leaves it unset, so clients should require an explicit destination. Available branches are listed at `GET /api/service-desk/public/branches`. The employee's organization is still used for organization-specific routing.

The employee web form sets the initial priority to Normal (`medium`); staff can review it afterward. The mobile API continues to require `requested_priority`.

### Mobile employee workflow

1. Sign in with `POST /api/login`, then send its complete `authorization.token` as `Authorization` and `Accept: application/json`. `GET /api/service-desk/form-options` returns `data.categories` with subcategories, `data.branches`, `data.default_branch_id`, and `data.can_access_inbox`. If the default branch is null or not in the active branch list, ask the employee to select an active branch.
2. Create a request with `POST /api/service-desk/requests`. Send the chosen category, subcategory, branch, subject, and description, plus `"requested_priority": "medium"` for Normal. Attach files as described below. Save the returned `data.id` for the detail screen.
3. Use `GET /api/service-desk/requests?page=1` for My Requests and `GET /api/service-desk/requests/{id}` for detail. Lists are paginated in `data` with `current_page`, `last_page`, and `total`.
4. If `can_access_inbox` is true, use `GET /api/service-desk/inbox?page=1` for Incoming Requests. Non-admin staff see active requests for their Service Desk departments, including unassigned requests and those assigned to other staff. Admins see all departments; other employees receive 403.
5. To transfer an incoming request, obtain destinations from `GET /api/service-desk/departments` and optionally staff from `GET /api/service-desk/departments/{department}/members`. Send `POST /api/service-desk/requests/{id}/transfer`, for example:

```json
{
  "service_department_id": 2,
  "assigned_user_ids": [10, 11],
  "reason": "Handled by the IT team"
}
```

Only current department staff or an admin can transfer; destination staff must be active department members. A reason is required when the department changes. Assigning within the same department does not require a reason; an empty `assigned_user_ids` clears assignments. Refresh the inbox after transfer: the previous staff member may lose access to that request. Handle HTTP 403 (session or permission), 404 (missing resource), and 422 (invalid input or no matching route) explicitly.

`GET /api/service-desk/categories` returns each available category with a `subcategories` array. The parent endpoint provides the same structure for parent-enabled categories. Submit both the category's `id` as `service_category_id` and its selected child's `id` as `service_subcategory_id`; the subcategory must belong to that category. Routing uses the subcategory, destination branch, and employee organization. This is a breaking change for clients using the old single-category request format.

To attach files, send `multipart/form-data` instead of JSON. Add one `attachments[]` field per file, together with the normal text fields:

```sh
curl -X POST "https://example.test/api/service-desk/requests" \
  -H "Authorization: bearer <session-token>" -H "Accept: application/json" \
  -F "service_category_id=1" -F "service_subcategory_id=1" -F "branch_id=1" \
  -F "subject=Cannot access email" -F "description=Please help me access my email." \
  -F "requested_priority=medium" -F "location_label=Main office" \
  -F "attachments[]=@screenshot.png" -F "attachments[]=@document.pdf"
```

In mobile clients, let the HTTP library set the multipart `Content-Type` and boundary. Keep the returned request ID and attachment IDs to retrieve files via `GET /api/service-desk/requests/{id}/attachments/{attachment}` using the employee session. PDFs download; images display inline. The parent public creation endpoint does not accept attachments.

Parent creation accepts `portal_username` (nullable string, maximum 150 characters), `requester_name`, `branch_id`, `service_category_id`, `service_subcategory_id`, `subject`, `description`, and at least one of `requester_email` or `requester_phone`. Optional fields are `student_name`, `student_class`, and `location_label`. The response contains a `tracking_token` only at creation; the client must store it securely.

The portal username is supplied by the caller and is **not authenticated**. It must not be used by itself as proof of ownership. For lookup, send the username and the secret token for each request to retrieve:

```json
{
  "portal_username": "parent-example",
  "tracking_tokens": ["<tracking-token-1>", "<tracking-token-2>"]
}
```

The response contains only matching requests for which a valid token was supplied; missing, incorrect, or other users' tokens do not reveal requests. The array accepts 1–100 distinct tokens. Requests created without a portal username cannot be found by username but remain accessible with their individual tracking tokens. Account-wide lookup without saved tokens requires a trusted portal authentication integration.

## MHIS HUB Visitor Management

The Visitor Management module provides employee invitations, host approvals, walk-in registration, a unified Security Desk for check-in/check-out, visit history, reports, and configurable visitor categories and purposes.

Run the application migrations to create the visitor tables. Run `php artisan db:seed --class=RoleSeeder` to add the `security`, `ga`, and `visitor-manager` roles, then assign those roles through the existing user-role management screens. Security and branch-level roles require the user's employee record to have an employment branch. Admin users can access all branches.

Invitation and arrival notifications use the configured Laravel mail transport. Each visit uses a random opaque QR token, and lookups use only its hash. A pending approval temporarily retains an encrypted token copy so the visitor can receive the QR code after approval; that copy is removed after processing. The token is also shown once when the invitation is created.

The employee invitation API is `POST /api/visitor/invitations` and uses the existing `auth_login` middleware. It accepts the same validated invitation fields as the web form and calls the shared `VisitorManagementService`; successful invitations return HTTP 201, while invitations awaiting host approval return HTTP 202. Guest email delivery and inline QR generation are handled by the service flow for both web and API requests.

### Guest-completed and bulk invitations

Employees can use **Visitor Management > Guest Registration Links** to create a batch with a fixed host, category, purpose, branch, schedule, and notes. A batch can create up to 100 one-time links for manual sharing, send links to a list of email addresses (one per line), or do both. Every link in a batch uses the same visit details; create separate batches when interviewees have different schedules or hosts.

Mobile clients can create the same kind of batch with `POST /api/visitor/invitation-links`. It uses the visitor API bearer-session authentication and the same branch, host, date, and link-count validation as the web form. Send `recipient_emails` as an array; use `share_link_count` for additional links to share manually:

```json
{
  "name": "Interview Day",
  "host_employee_id": 10,
  "branch_id": 1,
  "visitor_category_id": 1,
  "visitor_purpose_id": 2,
  "visit_date": "2027-01-20",
  "expected_arrival_time": "09:00",
  "expected_departure_time": "10:00",
  "share_link_count": 1,
  "recipient_emails": ["candidate@example.com"]
}
```

The endpoint returns HTTP 201 with the batch ID and each link URL. `delivery_status` is `sent` for emailed links, `manual` for links to share yourself, and `failed` if email delivery fails; failed recipients are also listed in `email_failures`. The batch can contain at most 100 links total and must have at least one recipient email or manual link. Validation errors return HTTP 422.

**Batch list:** `GET /api/visitor/invitation-links?per_page=20&page=1` returns a Laravel paginated response containing only batches created by the authenticated user. Each item includes its event details and link/submission/revocation counts.

**Batch detail:** `GET /api/visitor/invitation-links/{batch_id}` returns the batch and its links. Active links include their share URL; submitted links include the visit code and visitor details. Links are only visible to the user who created the batch; another user's batch returns 404. Link `status` is `waiting_for_guest`, `submitted`, `revoked`, or `expired`.

The public recipient page is `GET /visitor/register/{token}` and submission is `POST /visitor/register/{token}` with `full_name`, at least one of `phone` or `email`, and optional `company`. The email uses the existing branded visitor invitation template and links the guest to the registration form. Tokens are hashed for lookup and stored encrypted so only the batch owner can retrieve active sharing links. Each link is single-use and expires at the batch expiry (defaults to the visit date). The recipient cannot change the invitation details. Successful submission creates the actual visit through `VisitorManagementService`, so existing category/purpose approval rules, host notifications, and visitor email/QR delivery continue to apply. Batch owners can inspect link status and revoke unused links from the batch page.

### Mobile Visitor API

All endpoints require the existing `Authorization: bearer <token>` session header and an active employee profile. Send `Accept: application/json`. The server identifies the creator or host from the session; clients must not send a user or employee ID to select whose visits to access. The host list contains visits assigned to the logged-in employee; monitoring contains visits registered by the logged-in user for a different host. If the logged-in user created the visit for themselves as host, it appears only in the host list. Either the host or creator can view details, but only the creator can cancel. An inaccessible or nonexistent visit returns 404.

**Form options:** `GET /api/visitor/form-options` returns:

```json
{
  "data": {
    "branches": [{"id": 1, "name": "School"}],
    "categories": [{"id": 1, "name": "Guest", "requires_approval": false, "requires_additional_info": false}],
    "purposes": [{"id": 1, "name": "Meeting", "requires_approval": false}],
    "default_branch_id": 1,
    "default_host_employee_id": 10
  }
}
```

Non-admin users can register visits only in their assigned branch. `GET /api/visitor/hosts?search=Name&per_page=20&page=1` returns a Laravel paginated response. Each host in `data` contains the employee `id`, name, branch, level, position, organization, and `avatar` URL. The name search matches the personal full name or account name. Both search and pagination parameters are optional; `per_page` is 1–100.

```json
{
  "data": [
    {
      "id": 10,
      "name": "Host Name",
      "branch": "Head Office",
      "level": "Senior",
      "position": "Director",
      "organization": "Operations",
      "avatar": "https://example.test/storage/avatars/host.png"
    }
  ],
  "current_page": 1,
  "per_page": 20,
  "total": 1
}
```

**Create:** `POST /api/visitor/invitations` accepts JSON or multipart form data. Dates in the example are illustrative:

```json
{
  "full_name": "Guest Name",
  "phone": "08123456789",
  "email": null,
  "company": "Example",
  "visitor_category_id": 1,
  "visitor_purpose_id": 1,
  "branch_id": 1,
  "host_employee_id": 10,
  "monitor_employee_ids": [11, 12],
  "visit_date": "2027-01-20",
  "expected_arrival_time": "09:00",
  "expected_departure_time": "10:00",
  "notes": "Meeting"
}
```

Provide at least one of `phone` or `email`. `visitor_category_id`, `visitor_purpose_id`, `company`, `notes`, `expected_departure_date`, and `expected_departure_time` are optional. If a category requires additional information, `notes` is required. Without departure time, the visit has no expected departure time; if departure time is provided without a date, the date defaults to `visit_date`. An expected departure date without a time is invalid. The optional `attachment` file (legacy field `photo` is also accepted) may be PDF, JPG, JPEG, or PNG, up to 5 MB. `monitor_employee_ids` is optional and accepts active employees from any branch. For web invitations where the host is another employee, the creator is preselected as a monitor and may be removed; when the creator is the host, the creator cannot be selected as a monitor. Additional employees can be selected in either case. Assigned monitors can see the visit in `GET /api/visitor/monitoring` and the web visitor list. Arrival is on `visit_date`. If departure is on a different date, include `expected_departure_date` in `YYYY-MM-DD` format; otherwise it defaults to `visit_date`. Departure cannot be before `visit_date` and its date-time must be later than arrival. The response is HTTP 201 (`expected`) or HTTP 202 (`pending_confirmation`):

For example, an overnight installation arriving on January 20 at 21:00 and departing January 21 at 03:00 sends `visit_date: "2027-01-20"`, `expected_arrival_time: "21:00"`, `expected_departure_date: "2027-01-21"`, and `expected_departure_time: "03:00"`. The web form may continue sending its separate arrival and departure date fields.

```json
{
  "message": "Visitor invitation created.",
  "data": {
    "id": 42,
    "visit_code": "ABCDE",
    "status": "expected",
    "visit_date": "2027-01-20",
    "expected_arrival_at": "2027-01-20T09:00:00+07:00",
    "expected_departure_at": "2027-01-20T10:00:00+07:00",
    "branch_id": 1,
    "host_employee_id": 10
  }
}
```

Keep `data.id` for the detail and cancellation endpoints. Approval remains available through the existing web flow; this API does not expose an approval endpoint or a QR token.

**Lists:** `GET /api/visitor/invitations` lists visits for the authenticated host. `GET /api/visitor/monitoring` lists visits created by the authenticated user for another host. An invitation created by the user for themselves as host appears only in `invitations`. Both return a Laravel paginated object, with visits in `data` and pagination fields such as `current_page`, `last_page`, `per_page`, and `total`. Query parameters are optional:

- `view=all|today|upcoming|history` (default `all`): `today` returns visits active at the current time in the application's timezone; future arrivals are omitted, visits with a departure at or before now are omitted, and visits without a departure remain active until a later visit for the same host and date starts or the visit date ends. `upcoming` contains future `expected` or `pending_confirmation` visits; `history` contains `completed`, `rejected`, `cancelled`, and `no_show`.
- `status=pending_confirmation|expected|rejected|checked_in|completed|cancelled|no_show`.
- `query` searches visitor name, email, or phone using a partial match. It can be a single name, email address, or phone number.
- `visit_date=YYYY-MM-DD` filters an exact visit date; `from=YYYY-MM-DD` and `to=YYYY-MM-DD` filter an inclusive date range.
- `departure_after` accepts a date-time (ISO 8601 recommended) and applies the same active-visit time-window rules as `view=today` at the supplied time. Combine it with `visit_date` to query an active window on another date. The same behavior applies to `GET /api/visitor/monitoring`.
- `search` is retained as a backward-compatible alias for `query` and also matches an exact visit code.
- `per_page` (1–100; default 20) and `page`.

Filters may be combined. By default, results are ordered by visit date descending, then ID descending; when `departure_after` is supplied, results are ordered by expected arrival ascending, then ID ascending.

**Mobile home summary:** `GET /api/visitor/home` returns at most one currently active visit for the authenticated employee as host and one visit they created for another host or monitor. The response is not paginated; either item is `null` when no visit is active:

```json
{
  "invitation": null,
  "monitoring": null
}
```

Each non-null value uses the same visit object shape as the list and detail endpoints. The endpoint uses Asia/Jakarta time and only returns visits whose `visit_date` is today. An `expected` visit is active from its expected arrival until its expected departure, or until the end of the day when no departure is set. A `checked_in` visit without a check-out stays active for the whole visit date. Other statuses are never returned. When several visits qualify, checked-in visits come first, then the one whose arrival is closest to now.

**Detail:** `GET /api/visitor/invitations/{id}` is accessible to the host and creator and returns `{"data": ...}`. Each list item and detail uses the same shape. `can_cancel` is false for a host who is not also the creator:

```json
{
  "data": {
    "id": 42,
    "visit_code": "ABCDE",
    "registration_method": "employee_invitation",
    "status": "expected",
    "visit_date": "2027-01-20",
    "expected_arrival_at": "2027-01-20T09:00:00+07:00",
    "expected_departure_at": "2027-01-20T10:00:00+07:00",
    "check_in_at": null,
    "check_out_at": null,
    "notes": "Meeting",
    "cancellation_reason": null,
    "can_cancel": true,
    "visitor": {"id": 7, "full_name": "Guest Name", "phone": "08123456789", "email": null, "company": "Example"},
    "host": {"employee_id": 10, "name": "Host Name"},
    "branch": {"id": 1, "name": "School"},
    "category": {"id": 1, "name": "Guest"},
    "purpose": {"id": 1, "name": "Meeting"}
  }
}
```

**Cancel:** `POST /api/visitor/invitations/{id}/cancel` with `{"reason":"Schedule changed"}` returns `{"message":"Visit cancelled.","data":{...}}` with the same detail shape and `status=cancelled`. The reason is required and limited to 2,000 characters. Only the creator can cancel a visit that is `expected` or `pending_confirmation` and whose visit date has not passed. The service rechecks this rule when processing the request; `can_cancel` is only a UI hint.

Missing or invalid session credentials, inactive employees, and unauthorized branches return HTTP 403. Validation failures and visits that can no longer be cancelled return HTTP 422 with Laravel's `message` and `errors` fields.

## Time-off next approval API

`GET /api/time/request/approval/{approvalId}/next` uses the existing `Authorization` session token. Pass the current approval's top-level `id` from `GET /api/time/request/approval`, not `approval_request.id`. No request body or user ID is required.

The endpoint finds the next pending approval assigned to the authenticated user whose earlier steps are no longer pending and whose request is still pending. It uses the same descending time-off date and approval ID order as the approval list, wraps to the beginning, and ignores the list's month, year, status, and other filters. It can be called after the current approval is processed; it will not return another step of the same request.

The response is `{"data": <approval>}`, with the same approval and related request fields as an item in the approval list. If no other eligible request exists, it returns `{"data": null}` with HTTP 200. An approval that is not visible to the current user or does not exist returns HTTP 404; a missing or invalid session token returns HTTP 403.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 1500 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
