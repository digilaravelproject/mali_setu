"""Build the bundled LGD snapshot from one date's extracted CSV files."""
import csv
import gzip
import sys
from collections import defaultdict
from pathlib import Path

directory, date = sys.argv[1:]
target = Path(__file__).resolve().parents[1] / 'database' / 'lgd'
target.mkdir(exist_ok=True)

def rows(table):
    with open(Path(directory) / f'{table}.{date}.csv', encoding='utf-8-sig', newline='') as source:
        reader = csv.reader(source)
        next(reader)
        yield from reader

def save(table, records):
    count = 0
    with gzip.open(target / (table + '.csv.gz'), 'wt', encoding='utf8', newline='') as output:
        writer = csv.writer(output)
        for code, name, parent in records:
            if not code or not name.strip() or not parent:
                raise ValueError((table, code, name, parent))
            writer.writerow([code, name.strip(), parent])
            count += 1
    print(table, count)

save('states', ((r[1], r[3], '-') for r in rows('states')))
districts = {r[3]: (r[4], r[1]) for r in rows('districts')}
talukas = {r[5]: (r[7], r[3]) for r in rows('subdistricts')}
coverage = defaultdict(set)
for r in rows('statewise_ulbs_coverage'):
    if r[7] in talukas:
        coverage[r[2]].add(r[7])

cities = []
for r in rows('urban_local_bodies'):
    code, name = r[3], r[5]
    parents = sorted(coverage[code])
    if not parents:
        district = 'URBAN-STATE-' + r[1]
        districts[district] = ('State-level urban areas', r[1])
        parents = ['URBAN-' + district]
        talukas[parents[0]] = ('Urban areas', district)
    for i, parent in enumerate(parents):
        cities.append((code if not i else f'ULB-{code}-{parent}', name, parent))
save('districts', ((k, *v) for k, v in districts.items()))
save('talukas', ((k, *v) for k, v in talukas.items()))
save('cities', cities)
save('villages', (('V-' + r[5], r[7], r[3]) for r in rows('villages')))
