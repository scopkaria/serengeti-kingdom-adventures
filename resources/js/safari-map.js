import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);

const ICONS = {
    flight: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>',
    drive: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.5 16c-.83 0-1.5-.67-1.5-1.5S5.67 13 6.5 13s1.5.67 1.5 1.5S7.33 16 6.5 16zm11 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zM5 11l1.5-4.5h11L19 11H5z"/></svg>',
    start: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 21V4h9l.4 2H20v10h-7l-.4-2H7v7z"/></svg>',
    compass: '<svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="34" r="20" fill="#fffaf2" stroke="#a5522a" stroke-width="1.5"/><path d="M32 16l5 18-5 18-5-18z" fill="#2a1609"/><path d="M32 16l5 18h-10z" fill="#b8432f"/><path d="M14 34l18-4 18 4-18 4z" fill="#a5522a" opacity=".55"/><text x="32" y="11" text-anchor="middle" font-size="11" font-weight="700" fill="#2a1609" font-family="Georgia,serif">N</text></svg>',
};

const HALO = { radius: 46, stroke: false, fillColor: '#6f8f3a', fillOpacity: 0.24, interactive: false };

// Curves are built in flat (Web Mercator) space so they look the same at every zoom.
const CURVE_ZOOM = 8;
const toPoint = (latLng) => L.CRS.EPSG3857.latLngToPoint(L.latLng(latLng), CURVE_ZOOM);
const toLatLng = (point) => L.CRS.EPSG3857.pointToLatLng(point, CURVE_ZOOM);

/**
 * A gently curved line between two places: its points, its midpoint and its direction.
 */
function arc(from, to, bend) {
    const a = toPoint(from);
    const b = toPoint(to);
    const dx = b.x - a.x;
    const dy = b.y - a.y;
    const control = L.point((a.x + b.x) / 2 - dy * bend, (a.y + b.y) / 2 + dx * bend);
    const at = (t) => L.point(
        (1 - t) ** 2 * a.x + 2 * (1 - t) * t * control.x + t ** 2 * b.x,
        (1 - t) ** 2 * a.y + 2 * (1 - t) * t * control.y + t ** 2 * b.y,
    );

    return {
        points: Array.from({ length: 33 }, (_, index) => toLatLng(at(index / 32))),
        middle: toLatLng(at(0.5)),
        angle: Math.atan2(dy, dx) * 180 / Math.PI,
    };
}

const pin = (point, badge, className, size) => L.divIcon({
    html: `<span class="safari-pin__photo"${point.image ? ` style="background-image:url('${encodeURI(point.image)}')"` : ''}></span>${badge ? `<span class="safari-pin__badge">${badge}</span>` : ''}`,
    className: `safari-pin ${className}${point.image ? '' : ' safari-pin--plain'}`,
    iconSize: [size, size],
    iconAnchor: [size / 2, size / 2],
    popupAnchor: [0, -size / 2],
});

const popup = (point, labels, note) => `
    ${point.image ? `<img class="safari-map-popup-image" src="${escapeHtml(point.image)}" alt="">` : ''}
    <p class="safari-map-popup-title">${escapeHtml(point.name)}</p>
    ${note ? `<p class="safari-map-popup-note">${escapeHtml(note)}</p>` : ''}
    ${point.current ? '' : `<a class="safari-map-popup-link" href="${escapeHtml(point.url)}">${escapeHtml(labels.explore)} &rarr;</a>`}
`;

const box = (centre, width, height) => ({ x: centre.x - width / 2, y: centre.y - height / 2, width, height });
const overlaps = (a, b) => a.x < b.x + b.width && a.x + a.width > b.x && a.y < b.y + b.height && a.y + a.height > b.y;

const callout = (name, note) => `<span class="safari-callout__name">${escapeHtml(name)}</span>${note ? `<span class="safari-callout__note">${escapeHtml(note)}</span>` : ''}`;

function addControl(map, position, className, html) {
    const control = L.control({ position });

    control.onAdd = () => {
        const container = L.DomUtil.create('div', className);
        container.innerHTML = html;
        L.DomEvent.disableClickPropagation(container);

        return container;
    };

    control.addTo(map);
}

function baseMap(element) {
    const map = L.map(element, { scrollWheelZoom: false, attributionControl: true, zoomSnap: 0.25 });

    // Free OpenStreetMap tiles, toned into a warm parchment by CSS (.safari-map__tiles).
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 13,
        className: 'safari-map__tiles',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    L.control.scale({ position: 'bottomright' }).addTo(map);
    addControl(map, 'topright', 'safari-map-compass', ICONS.compass);

    // Let visitors zoom with the wheel once they have clicked into the map, without hijacking page scrolling.
    map.once('focus click', () => map.scrollWheelZoom.enable());

    return map;
}

function renderRoute(map, element, points, labels) {
    const showCallouts = element.clientWidth >= 560;
    const stops = points.filter((point) => ! point.end);
    const transports = new Set();
    const bounds = L.latLngBounds([]);
    const legIcons = [];
    const pins = [];
    let stopNumber = 0;

    // Soft green "park" halos under each stop.
    stops.filter((point) => ! point.start).forEach((point) => {
        L.circleMarker([point.lat, point.lng], HALO).addTo(map);
    });

    // Legs: each point says how you arrive at it ("flight" or "drive").
    points.slice(1).forEach((point, index) => {
        const from = points[index];
        const transport = point.transport === 'flight' ? 'flight' : 'drive';
        const curve = arc([from.lat, from.lng], [point.lat, point.lng], transport === 'flight' ? 0.2 : 0.09);

        transports.add(transport);
        L.polyline(curve.points, { color: '#fffaf2', weight: transport === 'flight' ? 6 : 8, opacity: 0.85, interactive: false, lineCap: 'round' }).addTo(map);
        L.polyline(curve.points, transport === 'flight'
            ? { color: '#2a1609', weight: 2.5, dashArray: '2 9', lineCap: 'round', interactive: false }
            : { color: '#a5522a', weight: 4, lineCap: 'round', interactive: false }).addTo(map);
        curve.points.forEach((latLng) => bounds.extend(latLng));

        legIcons.push({
            from,
            to: point,
            marker: L.marker(curve.middle, {
                interactive: false,
                keyboard: false,
                zIndexOffset: -100,
                icon: L.divIcon({
                    className: `safari-leg safari-leg--${transport}`,
                    html: `<span style="transform:rotate(${transport === 'flight' ? curve.angle + 90 : 0}deg)">${ICONS[transport]}</span>`,
                    iconSize: [26, 26],
                    iconAnchor: [13, 13],
                }),
            }),
        });
    });

    stops.forEach((point) => {
        const badge = point.start ? ICONS.start : ++stopNumber;
        const returns = points.some((other) => other.end);
        const note = point.start
            ? (returns ? labels.startFinish : labels.start)
            : (point.transport === 'flight' ? labels.byFlight : labels.byRoad);
        const size = point.start ? 44 : 52;
        const marker = L.marker([point.lat, point.lng], {
            icon: pin(point, badge, point.start ? 'safari-pin--start' : 'safari-pin--stop', size),
            title: point.name,
            riseOnHover: true,
            zIndexOffset: point.start ? 0 : 500,
        })
            .bindPopup(popup(point, labels, note), { maxWidth: 220, minWidth: 180 })
            .addTo(map);

        // The card replaces the label while it is open.
        marker.on('popupopen', () => marker.getTooltip()?.setOpacity(0));
        marker.on('popupclose', () => marker.getTooltip()?.setOpacity(1));
        pins.push({ point, marker, note, size });
        bounds.extend([point.lat, point.lng]);
    });

    if (stops.length === 1) {
        map.setView([stops[0].lat, stops[0].lng], 8);
    } else {
        map.fitBounds(bounds, { padding: [showCallouts ? 120 : 40, 60], maxZoom: 10 });
    }

    // Name labels go on whichever side of the pin is free, so they never cover each
    // other or another pin. On phones they appear on tap or hover instead.
    const placeLabels = () => {
        const taken = pins.map(({ point, size }) => box(map.latLngToContainerPoint([point.lat, point.lng]), size, size));
        const mapSize = map.getSize();

        pins.forEach(({ point, marker, note, size }, index) => {
            const anchor = map.latLngToContainerPoint([point.lat, point.lng]);
            const width = Math.max(point.name.length * 8.6, note.length * 7) + 30;
            const height = 48;
            const gap = size / 2 + 8;
            const sides = {
                right: { x: anchor.x + gap, y: anchor.y - height / 2, offset: [gap - 6, 0] },
                left: { x: anchor.x - gap - width, y: anchor.y - height / 2, offset: [6 - gap, 0] },
                bottom: { x: anchor.x - width / 2, y: anchor.y + gap, offset: [0, gap - 6] },
                top: { x: anchor.x - width / 2, y: anchor.y - gap - height, offset: [0, 6 - gap] },
            };
            const fits = ({ x, y }) => x >= 4 && y >= 4 && x + width <= mapSize.x - 4 && y + height <= mapSize.y - 4
                && taken.every((other, otherIndex) => otherIndex === index || ! overlaps({ x, y, width, height }, other));
            const direction = Object.keys(sides).find((side) => fits(sides[side])) ?? 'right';

            taken.push({ ...sides[direction], width, height });
            marker.unbindTooltip();
            marker.bindTooltip(callout(point.name, note), { className: 'safari-callout', direction, offset: sides[direction].offset, permanent: showCallouts, opacity: marker.isPopupOpen() ? 0 : 1 });
        });
    };

    placeLabels();
    map.on('zoomend', placeLabels);

    // Plane and car symbols only where the leg is long enough on screen to hold them.
    const placeLegIcons = () => legIcons.forEach(({ from, to, marker }) => {
        const roomy = map.latLngToContainerPoint([from.lat, from.lng]).distanceTo(map.latLngToContainerPoint([to.lat, to.lng])) > 110;

        roomy ? marker.addTo(map) : marker.remove();
    });

    placeLegIcons();
    map.on('zoomend', placeLegIcons);

    const legend = [
        transports.has('flight') ? `<li><span class="safari-map-legend__line safari-map-legend__line--flight"></span>${escapeHtml(labels.flight)}</li>` : '',
        transports.has('drive') ? `<li><span class="safari-map-legend__line safari-map-legend__line--drive"></span>${escapeHtml(labels.drive)}</li>` : '',
        `<li><span class="safari-map-legend__stop">1</span>${escapeHtml(labels.stop)}</li>`,
        `<li><span class="safari-map-legend__park"></span>${escapeHtml(labels.park)}</li>`,
    ].join('');

    addControl(map, 'bottomleft', 'safari-map-legend', `<ul>${legend}</ul>`);
}

function renderPlace(map, points, labels) {
    const current = points.find((point) => point.current) ?? points[0];

    L.circleMarker([current.lat, current.lng], HALO).addTo(map);

    points.forEach((point) => {
        const marker = L.marker([point.lat, point.lng], {
            icon: point.current ? pin(point, null, 'safari-pin--stop', 56) : pin({}, null, 'safari-pin--other', 16),
            title: point.name,
            riseOnHover: true,
            zIndexOffset: point.current ? 1000 : 0,
        })
            .bindPopup(popup(point, labels, null), { maxWidth: 220, minWidth: 180 })
            .addTo(map);

        point.current
            ? marker.bindTooltip(callout(point.name, null), { className: 'safari-callout', direction: 'auto', offset: [32, 0], permanent: true, opacity: 1 })
            : marker.bindTooltip(escapeHtml(point.name), { className: 'safari-callout safari-callout--small', direction: 'top', offset: [0, -8], opacity: 1 });
    });

    map.setView([current.lat, current.lng], 7);
}

/**
 * Renders a map from the JSON in the element's data-safari-map attribute:
 * { mode: 'route' | 'place', points: [{ lat, lng, name, url, image?, transport?, start?, end?, current? }], labels }.
 * Route maps draw the tour in visiting order: photo pins numbered by stop, curved legs
 * (dashed with a plane for flights, solid with a car for drives), a legend, scale and
 * compass. Place maps highlight the current destination among the others. Every pin
 * opens a card linking to that destination.
 */
export function renderSafariMap(element) {
    const { mode, points, labels } = JSON.parse(element.dataset.safariMap);

    if (! points?.length) {
        return;
    }

    const map = baseMap(element);

    mode === 'route' ? renderRoute(map, element, points, labels) : renderPlace(map, points, labels);
}
