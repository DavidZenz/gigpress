'use strict';
// A summer itinerary with explicit times. The expected UTC instants never depend on the WordPress site zone.
const artist = 'Transit Quartet';
const tour = 'Summer Circuit';
const stops = [
    ['Vienna', 'AT', 'Europe/Vienna', '+02:00'],
    ['London', 'UK', 'Europe/London', '+01:00'],
    ['New York', 'US', 'America/New_York', '-04:00']
];
const day = n => new Date(Date.UTC(2027, 6, 12 + n)).toISOString().slice(0, 10);
const stamp = iso => new Date(iso).toISOString().replaceAll(/[-:]/g, '').replace('.000', '');
function performance(i, { changed = false, moved = false, cancelled = false, ticketMove = false } = {}) {
    const [city, country, zone, offset] = stops[i < 0 ? 0 : i % 3];
    const room = i < 0 ? 'Opening Hall' : changed && i === 3 ? 'Replacement Hall' : 'Tour Room ' + String(i + 1).padStart(2, '0');
    const start = i < 0 ? -1 : i * 2 + Number((moved && i === 5) || (ticketMove && i === 9));
    const date = day(start), expire = day(start + 1);
    const iso = date + 'T20:00:00' + offset;
    const end = expire + 'T20:00:00' + offset;
    const status = i === 7 && cancelled ? 'cancelled' : i === 17 ? 'soldout' : 'active';
    return { artist, room, city, country, zone, date, expire, status, iso, endIso: end, start: stamp(iso), end: stamp(end) };
}

const dates = Array.from({length: 30}, (_, i) => performance(i));
module.exports = { artist, tour, dates, performance };
