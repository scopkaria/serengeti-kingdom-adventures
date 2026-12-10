import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);

// One colour per route on the overview map, chosen to stay distinct on the topo tiles.
const PALETTE = ['#e8590c', '#1c7ed6', '#2b8a3e', '#c2255c', '#087f5b', '#5f3dc4', '#495057', '#a61e4d'];
const ROUTE_COLOUR = '#b8432f';

// Heights in metres and feet, grouped like the rest of the page (5,895 / 5 895 / 5.895).
const separator = { fr: ' ', de: '.', es: '.' }[document.documentElement.lang] ?? ',';
const group = (value) => String(Math.round(value)).replace(/\B(?=(\d{3})+(?!\d))/g, separator);
const metres = (altitude) => (altitude ? `${group(altitude)} m / ${group(altitude * 3.28084)} ft` : '');

// From this zoom, the overview map labels every gate, camp and high point with its height.
const LABEL_ZOOM = 12;

// A name with its height underneath, like the signboards on the mountain.
const heightLabel = (point) => `<span class="mountain-label__name">${escapeHtml(point.name)}</span>${point.altitude ? `<span class="mountain-label__height">${metres(point.altitude)}</span>` : ''}`;

const dotIcon = (point) => L.divIcon({
    className: `mountain-dot mountain-dot--${point.kind}`,
    html: '<span></span>',
    iconSize: [14, 14],
    iconAnchor: [7, 7],
});

const waypointIcon = (point, number) => L.divIcon({
    className: `mountain-pin mountain-pin--${point.kind}`,
    html: point.kind === 'summit' ? '<span>&#9650;</span>' : `<span>${number}</span>`,
    iconSize: [26, 26],
    iconAnchor: [13, 13],
    popupAnchor: [0, -13],
});

function drawLines(lines, style, casing) {
    const group = L.featureGroup();

    (lines ?? []).forEach((line) => {
        if (casing) {
            L.polyline(line, { color: '#fffaf2', weight: style.weight + 3, opacity: 0.9, interactive: false, lineCap: 'round' }).addTo(group);
        }

        L.polyline(line, { lineCap: 'round', lineJoin: 'round', ...style }).addTo(group);
    });

    return group;
}

function addLegend(map, html) {
    const control = L.control({ position: 'bottomleft' });

    control.onAdd = () => {
        const container = L.DomUtil.create('div', 'safari-map-legend mountain-map-legend');
        container.innerHTML = html;
        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);

        return container;
    };

    control.addTo(map);

    return control.getContainer();
}

/**
 * One route: the real trail (ascent solid, descent dashed), every gate, camp and high
 * point numbered in walking order, and the summit. The numbered list beside the map
 * ([data-waypoint] inside the same [data-mountain-map-scope]) flies to each point.
 */
function renderRoute(map, element, route, labels) {
    const bounds = L.latLngBounds([]);
    // The way back goes underneath, so a route that returns the way it came still shows its way up.
    const descent = drawLines(route.track?.descent, { color: '#2a1609', weight: 3, dashArray: '2 8' }, true).addTo(map);
    const ascent = drawLines(route.track?.ascent, { color: ROUTE_COLOUR, weight: 4 }, true).addTo(map);

    [ascent, descent].forEach((group) => group.getLayers().length && bounds.extend(group.getBounds()));

    const markers = (route.waypoints ?? []).map((point, index) => {
        const marker = L.marker([point.lat, point.lng], { icon: waypointIcon(point, index + 1), title: point.name, riseOnHover: true, zIndexOffset: point.kind === 'summit' ? 1000 : 0 })
            .bindPopup(`<p class="safari-map-popup-title">${escapeHtml(point.name)}</p>${point.altitude ? `<p class="safari-map-popup-note">${metres(point.altitude)}</p>` : ''}`, { minWidth: 150 })
            .bindTooltip(`${escapeHtml(point.name)}${point.altitude ? ` · ${metres(point.altitude)}` : ''}`, { className: 'safari-callout safari-callout--small', direction: 'top', offset: [0, -12], opacity: 1 })
            .addTo(map);

        bounds.extend([point.lat, point.lng]);

        return marker;
    });

    if (bounds.isValid()) {
        map.fitBounds(bounds, { padding: [36, 36], maxZoom: 14 });
    }

    const hasDescent = descent.getLayers().length > 0;
    addLegend(map, `<ul>
        ${ascent.getLayers().length ? `<li><span class="safari-map-legend__line" style="border-top:4px solid ${ROUTE_COLOUR}"></span>${escapeHtml(labels.ascent)}</li>` : ''}
        ${hasDescent ? `<li><span class="safari-map-legend__line safari-map-legend__line--flight"></span>${escapeHtml(labels.descent)}</li>` : ''}
        <li><span class="safari-map-legend__stop">1</span>${escapeHtml(labels.camp)}</li>
        <li><span class="safari-map-legend__stop" style="background:#b8432f">&#9650;</span>${escapeHtml(labels.summit)}</li>
    </ul>`);

    const scope = element.closest('[data-mountain-map-scope]') ?? document;

    scope.querySelectorAll('[data-waypoint]').forEach((item) => {
        const marker = markers[Number(item.dataset.waypoint)];

        if (! marker) {
            return;
        }

        item.addEventListener('click', () => {
            element.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 13), { duration: 0.8 });
            marker.openPopup();
        });
    });
}

/**
 * Every route on the mountain in its own colour. Pressing a line or its name in the
 * legend highlights that route and offers a link to its guide.
 */
function renderOverview(map, routes, labels) {
    const bounds = L.latLngBounds([]);
    const layers = [];
    const summits = new Map();

    const points = new Map();

    routes.forEach((route, index) => {
        const colour = route.colour ?? PALETTE[index % PALETTE.length];

        // Camps shared by several routes are the same place: one pin each.
        (route.waypoints ?? [])
            .filter((point) => point.kind !== 'summit')
            .forEach((point) => points.set(`${point.name}|${point.lat.toFixed(4)},${point.lng.toFixed(4)}`, point));
        const group = drawLines(route.track?.ascent, { color: colour, weight: 3.5, opacity: 0.95 }, true);

        if (group.getLayers().length === 0) {
            (route.waypoints ?? []).forEach((point) => bounds.extend([point.lat, point.lng]));
        } else {
            group.bindPopup(`<p class="safari-map-popup-title">${escapeHtml(route.name)}</p>${route.note ? `<p class="safari-map-popup-note">${escapeHtml(route.note)}</p>` : ''}<a class="safari-map-popup-link" href="${escapeHtml(route.url)}">${escapeHtml(labels.view)} &rarr;</a>`, { minWidth: 190 }).addTo(map);
            bounds.extend(group.getBounds());
        }

        (route.waypoints ?? []).filter((point) => point.kind === 'summit').forEach((point) => summits.set(`${point.lat},${point.lng}`, point));
        layers.push({ route, colour, group });
    });

    summits.forEach((point) => {
        L.marker([point.lat, point.lng], { icon: waypointIcon(point, ''), title: point.name, zIndexOffset: 1000 })
            .bindTooltip(heightLabel(point), { className: 'safari-callout mountain-label mountain-label--summit', direction: 'top', offset: [0, -14], opacity: 1, permanent: true })
            .addTo(map);
        bounds.extend([point.lat, point.lng]);
    });

    // Every gate, camp and high point: its height on hover or tap, and always shown once zoomed in.
    const pins = [...points.values()].map((point) => {
        bounds.extend([point.lat, point.lng]);

        return { point, marker: L.marker([point.lat, point.lng], { icon: dotIcon(point), title: point.name, riseOnHover: true, zIndexOffset: 500 }).addTo(map) };
    });
    let labelled = null;

    const showHeights = () => {
        const permanent = map.getZoom() >= LABEL_ZOOM;

        if (permanent === labelled) {
            return;
        }

        labelled = permanent;
        pins.forEach(({ point, marker }) => {
            marker.unbindTooltip().bindTooltip(heightLabel(point), { className: 'safari-callout mountain-label', direction: 'top', offset: [0, -8], opacity: 1, permanent });
        });
    };

    if (bounds.isValid()) {
        map.fitBounds(bounds, { padding: [36, 36], maxZoom: 13 });
    }

    showHeights();
    map.on('zoomend', showHeights);

    if (layers.length < 2) {
        return;
    }

    const legend = addLegend(map, `<p class="mountain-map-legend__title">${escapeHtml(labels.routes)}</p><ul>${layers.map(({ route, colour }, index) => `<li><button type="button" data-route="${index}" aria-pressed="false"><span class="safari-map-legend__line" style="border-top:4px solid ${colour}"></span>${escapeHtml(route.name)}</button></li>`).join('')}</ul>${pins.length ? `<p class="mountain-map-legend__hint"><span class="mountain-dot mountain-dot--camp"><span></span></span>${escapeHtml(labels.heights ?? '')}</p>` : ''}`);
    let active = null;

    const highlight = (index) => {
        active = active === index ? null : index;

        layers.forEach(({ group }, layerIndex) => {
            const dimmed = active !== null && layerIndex !== active;

            group.eachLayer((layer) => layer.setStyle({ opacity: dimmed ? 0.18 : (layer.options.color === '#fffaf2' ? 0.9 : 0.95) }));

            if (layerIndex === active) {
                group.bringToFront();
            }
        });

        legend.querySelectorAll('button').forEach((button) => button.setAttribute('aria-pressed', String(Number(button.dataset.route) === active)));
    };

    legend.querySelectorAll('button').forEach((button) => button.addEventListener('click', () => highlight(Number(button.dataset.route))));
}

/**
 * Renders a mountain map from the JSON in the element's data-mountain-map attribute:
 * { mode: 'route' | 'overview', routes: [{ name, url, note?, track: { ascent, descent }, waypoints }], labels }.
 * Trail lines are from OpenStreetMap, on free OpenTopoMap contour tiles.
 */
export function renderMountainMap(element) {
    const { mode, routes, labels } = JSON.parse(element.dataset.mountainMap);

    if (! routes?.length) {
        return;
    }

    const map = L.map(element, { scrollWheelZoom: false, zoomSnap: 0.25 });

    L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
        maxZoom: 16,
        subdomains: 'abc',
        attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, SRTM | Style &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)',
    }).addTo(map);

    L.control.scale({ position: 'bottomright' }).addTo(map);
    map.once('focus click', () => map.scrollWheelZoom.enable());

    mode === 'overview' ? renderOverview(map, routes, labels) : renderRoute(map, element, routes[0], labels);
}
