'use strict';
// Reference data comes from the advertised clock and fixed offsets in minutes.
// Pick the next year with these transition weekends once the first show expires.
let year = 2027;
while (Date.UTC(year, 2, 12) <= Date.now() || new Date(Date.UTC(year, 2, 14)).getUTCDay() !== 0) year++;

const site = 345; // The upgraded installation uses the manual +05:45 setting.
const ny = 'America/New_York', london = 'Europe/London', vienna = 'Europe/Vienna';
const source = [
    ['03-13', '20:00:17', ny, -300, -240],
    ['03-27', '19:45:00', vienna, 60, 120],
    ['07-15', '20:00:00', vienna, 120],
    ['07-15', '20:00:00', london, 60],
    ['07-15', '20:00:00', ny, -240],
    ['07-16', '00:00:00', ny, -240],
    ['07-19', '', '', site],
    ['07-21', '20:00:00', 'Asia/Kathmandu', site],
    ['07-22', '20:00:00', 'UTC', 0],
    ['07-23', '20:00:00', '', site],
    ['10-30', '20:00:00', london, 60, 0],
    ['11-06', '20:00:00', ny, -240, -300]
];
const stages = ['baseline', 'upgrade', 'defaults', 'zoned', 'transfer', 'edit', 'editUndo', 'move', 'moveUndo', 'cancel', 'cancelUndo'];
const moves = [0, 5, 6];
const marker = 'Meridian international performances';

function day(date, delta) {
    return new Date(Date.parse(date + 'T00:00:00Z') + delta * 86400000).toISOString().slice(0, 10);
}

function utc(date, clock, offset) {
    const ms = Date.parse(date + 'T' + clock + 'Z') - offset * 60000;
    return new Date(ms).toISOString().slice(0, 19).replaceAll(/[-:]/g, '') + 'Z';
}

function expected(stage, tourYear = year) {
    if (!stages.includes(stage)) throw new Error('Unknown tour stage');
    const zoned = stages.indexOf(stage) >= stages.indexOf('zoned');
    return source.map(([month, clock, zone, first, final = first], index) => {
        if (!zoned) [zone, first, final] = ['', site, site];
        if (stage === 'edit' && index === 3) [zone, first, final] = [ny, -240, -240];
        const move = stage === 'move' && moves.includes(index);
        if (move && index === 0) first = final; // Two days later the spring change is already over.
        const date = day(tourYear + '-' + month, move ? 2 : 0), last = day(date, 1);
        const status = stage === 'cancel' && index === 4 ? 'cancelled' : 'active';
        return {
            date, last, clock: clock || '00:00:01', zone, status,
            room: 'Room ' + String(index + 1).padStart(2, '0'), title: 'Meridian 12', notes: marker,
            start: clock ? utc(date, clock, first) : date.replaceAll('-', ''),
            end: clock ? utc(last, clock, final) : day(last, 1).replaceAll('-', '')
        };
    });
}

module.exports = { year, expected, moves, marker, stages };
