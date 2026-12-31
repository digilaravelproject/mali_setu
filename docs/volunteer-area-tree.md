# Volunteer area tree

The public directory and tree use the user ID returned by GET /api/volunteers. The assigned area comes from the volunteer referral profile. A home address or referral link does not establish an assignment.

## Request

~~~sh
curl --request GET "https://malisetu.com/api/volunteers/123/tree" --header "Accept: application/json"
~~~

Replace 123 with a volunteer's user ID. No token is needed. The example domain requires deployment of this route.

## Response

- success indicates a successful request.
- total counts all active volunteers at lower levels, excluding the root and peers at its level.
- data.root contains id, name, role, photo and location. data.level is the most specific assignment.
- data.children groups the next areas. Each branch has level, area, total, members and children. Members belong directly to that area. The branch total includes its descendants.
- An unassigned or city/village volunteer returns zero and an empty children array. An unknown, inactive or non-volunteer ID returns HTTP 404.
- Geography groups remain visible when only lower levels have assigned people.

The signed-in web directory is at /dashboard/volunteers/directory. The admin tree at /admin/users/{id}/tree also includes assigned ordinary members and inactive accounts. It requires user or volunteer listing permission.

Use the existing volunteer referral migrations, including the state_id migration dated 2026-12-09. No new tree table is required.
