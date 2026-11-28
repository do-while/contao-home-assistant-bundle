/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-home-assistant-bundle
 *
 */

// Aktualisiert die mit ::live eingefügten Werte, solange die Seite sichtbar ist
(function () {
    if (window.contaoHomeAssistantLive) {
        return;
    }

    window.contaoHomeAssistantLive = true;

    var INTERVAL = 30000;
    var CHUNK = 40;

    // Contao kann in einem Unterverzeichnis liegen
    var base = document.currentScript.src.replace(/\/bundles\/contaohomeassistant\/live\.js.*$/, '');

    function update() {
        if (document.hidden) {
            return;
        }

        // Je Sprache die gesuchten Werte mit ihren Elementen sammeln
        var languages = {};

        document.querySelectorAll('[data-ha-live]').forEach(function (element) {
            var language = element.getAttribute('data-ha-lang');
            var key = [
                element.getAttribute('data-entity'),
                element.getAttribute('data-ha-part'),
                element.getAttribute('data-ha-live')
            ].join(',');

            var items = languages[language] || (languages[language] = new Map());

            if (!items.has(key)) {
                items.set(key, []);
            }

            items.get(key).push(element);
        });

        Object.keys(languages).forEach(function (language) {
            var items = languages[language];
            var keys = Array.from(items.keys());

            for (var start = 0; start < keys.length; start += CHUNK) {
                request(language, keys.slice(start, start + CHUNK), items);
            }
        });
    }

    function request(language, keys, items) {
        var query = keys.map(function (key) {
            return 'i[]=' + encodeURIComponent(key);
        }).join('&');

        fetch(base + '/_homeassistant/live/' + encodeURIComponent(language) + '?' + query, { credentials: 'omit' })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (data) {
                if (!data) {
                    return;
                }

                keys.forEach(function (key) {
                    var item = data.items[key];

                    if (!item) {
                        return;
                    }

                    items.get(key).forEach(function (element) {
                        element.className = item['class'];
                        // Der Server maskiert die Texte beim Speichern
                        element.innerHTML = item.html;
                    });
                });
            })
            .catch(function () {
                // Beim nächsten Mal erneut versuchen, der alte Wert bleibt stehen
            });
    }

    // Die Seite kann aus dem Cache stammen, deshalb gleich nach dem Laden nachsehen
    if (document.readyState === 'complete') {
        update();
    } else {
        document.addEventListener('DOMContentLoaded', update);
    }

    document.addEventListener('visibilitychange', update);
    window.setInterval(update, INTERVAL);
}());
