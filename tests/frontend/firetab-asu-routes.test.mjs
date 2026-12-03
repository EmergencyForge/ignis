import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

// Das Tablet baut die Adressen aus cfg.api und dem Pfad an post()/fetch().
// Jede davon muss es in den Routen des Plugins geben, sonst antwortet der
// Server mit 404.
const script = readFileSync(new URL('../../assets/js/firetab-asu.js', import.meta.url), 'utf8');
const routes = readFileSync(new URL('../../plugins/firetab/routes.api.php', import.meta.url), 'utf8');

const prefix = '/' + script.match(/api: \(root\.dataset\.base \|\| '\/'\) \+ '([^']+)'/)[1];
const registered = new Set(
    [...routes.matchAll(/\$router->(get|post)\('([^']+)'/g)].map(([, method, path]) => method.toUpperCase() + ' ' + path),
);

const used = [
    ...[...script.matchAll(/\bpost\('([^']+)'/g)].map(([, path]) => 'POST ' + prefix + path),
    ...[...script.matchAll(/cfg\.api \+ '([a-z/]+)\?/g)].map(([, path]) => 'GET ' + prefix + path),
];

test('the tablet calls at least the state, team and event endpoints', () => {
    assert.ok(used.length >= 5, used.join(', '));
});

for (const call of new Set(used)) {
    test(`${call} is a registered route`, () => {
        assert.ok(registered.has(call), `${call} fehlt in plugins/firetab/routes.api.php`);
    });
}
