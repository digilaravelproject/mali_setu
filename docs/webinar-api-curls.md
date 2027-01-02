# Webinar and registration API cURL collection

Create these Postman collection/environment variables first:

```text
base_url = http://localhost/mali_setu/public
token = PASTE_SANCTUM_TOKEN_HERE
webinar_id = 1
```

## Register a business or matrimony user

Newly registered users are automatically approved; registration no longer accepts or requires a caste certificate.

```bash
curl --request POST "{{base_url}}/api/auth/register" \
  --header "Accept: application/json" \
  --form "name=Test Matrimony User" \
  --form "email=matrimony.user@example.com" \
  --form "phone=9876543210" \
  --form "password=Password@123" \
  --form "password_confirmation=Password@123" \
  --form "user_type=matrimony" \
  --form "term_condition=1"
```

The same endpoint also accepts JSON:

```bash
curl --request POST "{{base_url}}/api/auth/register" \
  --header "Accept: application/json" \
  --header "Content-Type: application/json" \
  --data-raw '{
    "name": "Test Business User",
    "email": "business.user@example.com",
    "phone": "9876543211",
    "password": "Password@123",
    "password_confirmation": "Password@123",
    "user_type": "business",
    "term_condition": true
  }'
```

## Login and obtain a token

```bash
curl --request POST "{{base_url}}/api/auth/login" \
  --header "Accept: application/json" \
  --header "Content-Type: application/json" \
  --data-raw '{
    "email": "approved.user@example.com",
    "password": "Password@123"
  }'
```

Copy `data.token` from the response into the Postman `token` variable. The register response also returns a token immediately.

## Banner with the next three webinars

```bash
curl --request GET "{{base_url}}/api/banner/" \
  --header "Accept: application/json"
```

The response contains the existing `data` banner array and an `upcoming_webinars` array (maximum three records).

## All webinars

```bash
curl --request GET "{{base_url}}/api/webinars?per_page=12&page=1" \
  --header "Accept: application/json"
```

## Search webinars

```bash
curl --request GET "{{base_url}}/api/webinars?search=business&per_page=12&page=1" \
  --header "Accept: application/json"
```

Optional status filters include `upcoming`, `live` and `completed`.

```bash
curl --request GET "{{base_url}}/api/webinars?status=upcoming&search=growth" \
  --header "Accept: application/json"
```

## All webinar participants

~~~bash
curl --request GET "https://malisetu.com/api/webinars/28/participants" --header "Accept: application/json" --header "Authorization: Bearer YOUR_TOKEN" --header "X-API-KEY: YOUR_API_KEY"
~~~

Replace 28 with the webinar ID. Use a signed-in member's Sanctum token. Members must have webinar access and must be registered when registration or payment is required. Webinar administrators can also view the roster. Include the API key if your deployment uses it.

The response contains the host under data.host and the complete deduplicated list of other members under data.members. The top-level total includes one host. The members_count excludes the host. Each member has an ID, name, photo, role, is_registered, registered_at, first_seen_at and is_live. Contact information and credentials are omitted.

The registered list is combined with users observed in the room by the Agora or Daily host page. first_seen_at is the earliest recorded observation. An empty value means attendance was not observed, including for older webinars. The live snapshot expires after 45 seconds. Check live_roster_available before interpreting joined_count or is_live. The host defaults to the webinar creator until a host session reports a roster.

## Webinar information

~~~bash
curl --request GET "https://malisetu.com/api/webinars?per_page=12&page=1" --header "Accept: application/json" --header "Authorization: Bearer YOUR_TOKEN" --header "X-API-KEY: YOUR_API_KEY"
~~~

The four admin fields are host_name, host_details, speaker_name and agenda. The presentation_defaults array identifies values supplied for missing information. The host name falls back to the creator, then the speaker or Mali Setu. A missing speaker defaults to the displayed host, and a missing agenda uses the description. An absent host bio is an empty string. Edit the webinar to supply the actual values.

## Upcoming webinars

Schedule for Later publishes an upcoming listing immediately. Joining stays disabled until the scheduled time. This endpoint returns all upcoming sessions in chronological order. The banner continues to show only the next three.

Webinar objects include a scheduled_for_later flag. The status field indicates publication and webinar_status indicates upcoming, live or completed.

```bash
curl --request GET "{{base_url}}/api/webinars/upcoming" \
  --header "Accept: application/json"
```

## Get webinar by ID

```bash
curl --request GET "{{base_url}}/api/webinars/{{webinar_id}}" \
  --header "Accept: application/json"
```

## Register for a webinar

```bash
curl --request POST "{{base_url}}/api/webinars/{{webinar_id}}/register" \
  --header "Accept: application/json" \
  --header "Authorization: Bearer {{token}}"
```

Registration is idempotent. The registered user receives webinar details and the stored Agora join link by email.

## Get webinar comments with owner details

```bash
curl --request GET "{{base_url}}/api/webinars/{{webinar_id}}/comments?page=1" \
  --header "Accept: application/json"
```

Each comment includes its owner’s `id`, `name`, and `photo`.

## Post a webinar comment

```bash
curl --request POST "{{base_url}}/api/webinars/{{webinar_id}}/comments" \
  --header "Accept: application/json" \
  --header "Authorization: Bearer {{token}}" \
  --header "Content-Type: application/json" \
  --data-raw '{"comment":"Can you share the presentation after the webinar?"}'
```

## My webinar registrations

```bash
curl --request GET "{{base_url}}/api/my-webinar-registrations?page=1" \
  --header "Accept: application/json" \
  --header "Authorization: Bearer {{token}}"
```

## Agora configuration

Add the Agora credentials to `.env`, then clear Laravel's configuration cache:

```dotenv
AGORA_APP_ID=your_agora_app_id
AGORA_APP_CERTIFICATE=your_agora_app_certificate
AGORA_TOKEN_EXPIRATION=3600
```

```bash
php artisan config:clear
```

The Laravel server generates a short-lived AccessToken2 for the authenticated user and webinar channel. Never expose `AGORA_APP_CERTIFICATE` in browser or mobile code.

## Join token for the live webinar

Available to an authorized, registered attendee from the scheduled start time until the webinar ends:

```bash
curl --request GET "{{base_url}}/api/webinars/{{webinar_id}}/join-token" \
  --header "Accept: application/json" \
  --header "Authorization: Bearer {{token}}"
```

Use the returned `app_id`, `channel`, `uid`, and `token` with the Agora SDK in `live` mode. Joined members use the `host` SDK role so they can publish their own microphone, camera, and screen; application moderation remains restricted to the administrator. The web client renews this token automatically before expiry.
