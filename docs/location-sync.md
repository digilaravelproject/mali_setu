# Location directory

The default sync uses the bundled 8 December 2026 [LGD directory snapshot](https://github.com/ramSeraph/opendata/releases/tag/lgd-latest) derived from the [Government of India Local Government Directory](https://lgdirectory.gov.in/). The previous public JSON endpoint returned zero villages. An explicitly configured alternative LOCATION_API_BASE_URL still uses the legacy JSON integration for urban bodies only.

## Deployment

Include database/lgd/*.csv.gz in the deployment. Run the migrations before importing. Distinct villages in one taluka can have the same name, so the migration retains the external code as the unique identifier and makes the name index non-unique. Reverting that index requires resolving duplicate names first.

```bash
php artisan migrate --force
php artisan locations:sync
```

The Cities / Villages admin button runs the same full sync. Prefer the command for the first import because HTTP timeouts may interrupt long requests. Rerunning updates matching codes in batches of 500 and preserves old records. No locations are deleted. State, district and taluka buttons refresh through the selected level.

The snapshot includes 36 states and union territories, 790 districts, 7,112 subdistricts, 5,050 urban bodies and 677,843 villages. Urban bodies covering multiple talukas appear under each mapped taluka. Missing urban coverage falls back to state-level Urban areas. The main city retains the numeric code, additional mappings use ULB-{code}-{taluka}, and villages use V-{code} to avoid collisions.

## Refresh the bundled files

Extract matching dated CSV archives from the linked release for states, districts, subdistricts, urban_local_bodies, statewise_ulbs_coverage and villages into one directory. Run the Python 3 builder with the directory and date from the filenames, deploy the generated files and repeat the sync.

```bash
python scripts/build_lgd.py /path/to/extracted 08Dec2026
```

## Latur example

```text
GET /api/location/states
GET /api/location/districts?state_key=27
GET /api/location/talukas?state_key=27&district_key=481
GET /api/location/cities?state_key=27&district_key=481&taluka_key=4226
GET /api/location/cities?state_key=27&district_key=481&taluka_key=4226&type=village
```

The cities endpoint returns both types by default. Use type=city or type=village to narrow results. The city_key field is a string for either type.
