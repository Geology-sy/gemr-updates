#!/usr/bin/env python3
"""
Builds the map data files used by GEMR Core from ArcGIS shapefiles.

  python3 build-geo.py <folder-with-shapefiles> <output-folder>

Needs: pyshp, pyproj, shapely  (pip install pyshp pyproj shapely)

Inputs (shp + dbf + shx + prj each):
  MOHAFAZAT_UTM      governorate polygons
  Mediterranean_Sea  sea polygon
  euphrate-vally     Euphrates valley polygons
  al-forart          Euphrates and tributaries (lines)
  cities             governorate centres (points, Arabic name in the last column)
  miniral1           ore sites (points; the Arabic "type" column is the ore)

Outputs:
  geo.json         shapes as SVG path data, one projection for everything
  ore-points.json  ore sites with x/y in the same projection, lon/lat and governorate

Re-run after the shapefiles change. Ore names are mapped to ore keys in ORE_KEYS below.
"""
import json
import os
import sys

import shapefile
from pyproj import CRS, Transformer
from shapely.geometry import Point, Polygon, shape
from shapely.ops import unary_union

WIDTH = 1000.0  # width of the SVG viewBox
GOV_SLUGS = {
    'دمشق': 'damascus', 'ريف دمشق': 'rif-dimashq', 'حلب': 'aleppo', 'حمص': 'homs',
    'حماة': 'hama', 'اللاذقية': 'latakia', 'طرطوس': 'tartus', 'ادلب': 'idlib',
    'إدلب': 'idlib', 'دير الزور': 'deir-ez-zor', 'الرقة': 'raqqa', 'الحسكة': 'hasakah',
    'درعا': 'daraa', 'القنيظرة': 'quneitra', 'السويداء': 'sweida', 'القنيطرة': 'quneitra',
}
# Arabic value in the points file -> ore key (the slug of the ore page).
ORE_KEYS = {
    'رمال كوارتزية': 'quartz-sand', 'ملح': 'salt', 'الاسمنت': 'cement', 'دولوميت': 'dolomite',
    'غضار': 'clay', 'سجيل زيتي': 'oil-shale', 'الجص': 'gypsum', 'سكوريا': 'scoria',
    'حديد': 'iron', 'رخام': 'marble', 'حجر جيري': 'limestone', 'زيوليت': 'zeolite',
    'فوسفات': 'phosphate', 'اسفلت': 'asphalt', 'بنتونيت': 'bentonite', 'تراكيت': 'trachyte',
    'بازلت': 'basalt', 'سيانيت نيفيليني': 'nepheline-syenite', 'تريبولي': 'tripoli', 'تورب': 'peat',
    'بوتاس': 'potash',
}
# Cities that are not Syrian governorate centres in the file (kept out of the map).
SKIP_CITIES = {'اسكندرون'}


def main(src, out):
    to_utm = Transformer.from_crs(4326, 32637, always_xy=True)
    from_utm = Transformer.from_crs(32637, 4326, always_xy=True)

    def read(name, enc='cp1256'):
        r = shapefile.Reader(os.path.join(src, name), encoding=enc)
        prj = open(os.path.join(src, name + '.prj'), encoding='utf-8').read()
        geographic = 'PROJCS' not in prj
        return r, geographic

    def xy(p, geographic):
        return to_utm.transform(p[0], p[1]) if geographic else (p[0], p[1])

    gov_r, g = read('MOHAFAZAT_UTM')
    govs = []
    for s, rec in zip(gov_r.shapes(), gov_r.records()):
        parts = list(s.parts) + [len(s.points)]
        rings = [[xy(p, g) for p in s.points[a:b]] for a, b in zip(parts, parts[1:])]
        polys = [Polygon(r) for r in rings if len(r) > 3]
        geom = unary_union([p.buffer(0) for p in polys])
        govs.append((GOV_SLUGS[rec[1].strip()], rec[1].strip(), geom))
    all_gov = unary_union([x[2] for x in govs])
    minx, miny, maxx, maxy = all_gov.bounds
    pad = 20000.0
    minx, miny, maxx, maxy = minx - pad, miny - pad, maxx + pad, maxy + pad
    scale = WIDTH / (maxx - minx)
    height = (maxy - miny) * scale

    def px(p):
        return ((p[0] - minx) * scale, (maxy - p[1]) * scale)

    def ring_path(coords):
        pts = [px(c) for c in coords]
        return 'M' + 'L'.join('%.1f %.1f' % p for p in pts) + 'Z'

    def poly_path(geom, tol):
        geom = geom.simplify(tol / scale, preserve_topology=True)
        polys = list(geom.geoms) if geom.geom_type == 'MultiPolygon' else [geom]
        d = ''
        for p in polys:
            if p.is_empty or p.area * scale * scale < 3:
                continue
            d += ring_path(list(p.exterior.coords))
            for hole in p.interiors:
                d += ring_path(list(hole.coords))
        return d

    def line_path(coords, tol):
        from shapely.geometry import LineString
        ls = LineString(coords).simplify(tol / scale)
        pts = [px(c) for c in ls.coords]
        return 'M' + 'L'.join('%.1f %.1f' % p for p in pts)

    geo = {'w': round(WIDTH), 'h': round(height), 'gov': [], 'sea': '', 'valley': '', 'rivers': [], 'cities': []}
    # Lets the site place a site entered as latitude/longitude in the dashboard (UTM zone 37N -> viewBox).
    geo['proj'] = {'zone': 37, 'minx': round(minx, 1), 'maxy': round(maxy, 1), 'scale': scale}
    for slug, name, geom in govs:
        c = geom.representative_point()
        cx, cy = px((c.x, c.y))
        geo['gov'].append({'slug': slug, 'name': name, 'd': poly_path(geom, 0.45), 'cx': round(cx, 1), 'cy': round(cy, 1)})

    sea_r, g = read('Mediterranean_Sea')
    sea = unary_union([Polygon([xy(p, g) for p in s.points]).buffer(0) for s in sea_r.shapes()])
    geo['sea'] = poly_path(sea, 0.45)

    val_r, g = read('euphrate-vally')
    vals = []
    for s in val_r.shapes():
        parts = list(s.parts) + [len(s.points)]
        for a, b in zip(parts, parts[1:]):
            ring = [xy(p, g) for p in s.points[a:b]]
            if len(ring) > 3:
                vals.append(Polygon(ring).buffer(0))
    geo['valley'] = poly_path(unary_union(vals), 0.5)

    riv_r, g = read('al-forart')
    for s in riv_r.shapes():
        if not s.points:
            continue
        parts = list(s.parts) + [len(s.points)]
        for a, b in zip(parts, parts[1:]):
            seg = [xy(p, g) for p in s.points[a:b]]
            if len(seg) > 1:
                geo['rivers'].append(line_path(seg, 0.5))

    cit_r, g = read('cities')
    ar_field = [f[0] for f in cit_r.fields[1:]][-1]
    for s, rec in zip(cit_r.shapes(), cit_r.records()):
        name = str(rec[-1]).strip()
        if not s.points or not name or name in SKIP_CITIES:
            continue
        x, y = px(xy(s.points[0], g))
        geo['cities'].append({'slug': GOV_SLUGS.get(name, ''), 'name': name, 'x': round(x, 1), 'y': round(y, 1)})

    # Ore sites.
    pts_r, g = read('miniral1', enc='utf-8')
    points, skipped, unknown = [], 0, set()
    for s, rec in zip(pts_r.shapes(), pts_r.records()):
        raw = str(rec[1]).strip()
        key = ORE_KEYS.get(raw)
        if key is None:
            unknown.add(raw)
            continue
        if not s.points or not (-180 < s.points[0][0] < 180):
            skipped += 1
            continue
        lon, lat = s.points[0]
        p = Point(xy((lon, lat), g))
        gov = ''
        best = None
        for slug, _n, geom in govs:
            if geom.contains(p):
                gov = slug
                break
            d = geom.distance(p)
            if best is None or d < best[0]:
                best = (d, slug)
        if not gov and best and best[0] < 5000:  # coastal point a few km off the polygon
            gov = best[1]
        x, y = px((p.x, p.y))
        points.append({'ore': key, 'x': round(x, 1), 'y': round(y, 1), 'lon': round(lon, 5), 'lat': round(lat, 5), 'gov': gov})
    json.dump(geo, open(os.path.join(out, 'geo.json'), 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
    json.dump(points, open(os.path.join(out, 'ore-points.json'), 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
    print('points', len(points), 'skipped (no coordinates)', skipped, 'unknown types', unknown or '-')
    print('no governorate:', sum(1 for p in points if not p['gov']))


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    os.makedirs(sys.argv[2], exist_ok=True)
    main(sys.argv[1], sys.argv[2])
