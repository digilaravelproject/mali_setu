# Help videos and referral rewards

Run the two 2026-12-31 migrations before enabling the updated application. For uploads, make sure the public storage link exists and the PHP upload and POST limits accommodate the intended files.

## Video API

Both GET endpoints are public. Only active videos are visible. Add a video in **Admin → Settings → Videos** and use its returned ID in the detail request. In Windows PowerShell, use curl.exe in place of curl.

### All videos

~~~sh
curl --request GET "https://malisetu.com/api/videos" --header "Accept: application/json"
~~~

The list returns success, total, categories and data. The total is the number of matching videos. Categories include all active categories so the app can keep every filter visible. Display All locally and omit the category parameter when it is selected.

### Filter by category

~~~sh
curl --get "https://malisetu.com/api/videos" --data-urlencode "category=Getting Started" --header "Accept: application/json"
~~~

### Video details

~~~sh
curl --request GET "https://malisetu.com/api/videos/1" --header "Accept: application/json"
~~~

Replace 1 with an active ID. A successful response contains success and a single data object. Missing and inactive videos return HTTP 404.

Both endpoints use the same video fields.

| Field | Meaning |
| --- | --- |
| id | Numeric video ID |
| title, category, description | Display text |
| duration | Admin-entered MM:SS or HH:MM:SS |
| video_url | Absolute HTTPS link or public file URL |
| youtube_id | Use a YouTube player when present and a native MP4/WebM player otherwise |
| thumbnail_url | Optional image URL with automatic fallback for YouTube |

Deactivating a video hides its listing and details. Public media URLs may still work directly.

## Referral rewards

Active commission points count toward each multiple of 500. Existing earnings set the initial baseline. Each new threshold is claimed once and sent through the existing notification service after registration commits. The global push setting, the referral milestone action and a valid user device token must be enabled or available.

Handle Firebase data with action_key = referral_milestone and screen = points_summary on foreground taps, background opens and cold starts. Map the action_url /dashboard/referrals to the signed-in member’s points summary. Use the reward icon for icon = reward. The title also includes 🎁. The payload includes milestone, total_earned_points and referral_code. Refresh the summary from the authenticated GET /api/referrals/{code}/earnings endpoint.
